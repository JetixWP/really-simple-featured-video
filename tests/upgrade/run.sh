#!/usr/bin/env bash
#
# Upgrade test: the released version from WordPress.org and this branch must
# print the same front end for the same content and settings.
#
#   npm run env:start && npm run test:upgrade
#
# 1. Installs the released zip as "rsfv-old" next to this branch's copy.
# 2. Fresh RSFV settings, old version active, seeds content (tests/e2e/seed.php).
# 3. Saves the HTML of products, shop, posts, archive, block and shortcode pages for each theme.
# 4. Switches to this branch, runs the admin upgrade routine, saves the same pages again.
# 5. Diffs the two sets after removing asset versions, nonces and the plugin folder name.
#
# Env: RSFV_UPGRADE_FROM (default 1.5.0), RSFV_UPGRADE_THEMES, WP_BASE_URL.
#
# @package RSFV

set -euo pipefail

cd "$(dirname "$0")/../.."

FROM="${RSFV_UPGRADE_FROM:-1.5.0}"
BASE="${WP_BASE_URL:-http://localhost:8888}"
THEMES="${RSFV_UPGRADE_THEMES:-twentytwentyfive,storefront,astra,kadence,blocksy,oceanwp}"
CACHE="tests/upgrade/.cache"
IN_ENV="wp-content/plugins/really-simple-featured-video"
OUT="artifacts/upgrade"
PAGES="product/rsfv-self-hosted-product product/rsfv-youtube-product product/rsfv-plain-product shop rsfv-video-post rsfv-vimeo-post home rsfv-block-page rsfv-shortcode-page"

wp() {
	local log
	log="$(mktemp)"
	if ! npx wp-env run cli wp "$@" 2>"$log"; then
		grep -v '^ℹ\|^✔\|^✖\|^Command failed' "$log" >&2 || true
		rm -f "$log"
		return 1
	fi
	rm -f "$log"
}

restore() {
	npx wp-env run cli bash -c 'rm -f wp-content/mu-plugins/rsfv-upgrade-stable-output.php' >/dev/null 2>&1 || true
	wp plugin deactivate rsfv-old >/dev/null || true
	wp plugin delete rsfv-old >/dev/null || true
	wp plugin activate really-simple-featured-video >/dev/null || true
}
trap restore EXIT

echo "› Fetching RSFV $FROM from WordPress.org"
mkdir -p "$CACHE"
if [ ! -f "$CACHE/rsfv-$FROM.zip" ]; then
	curl -fsSL -o "$CACHE/rsfv-$FROM.zip" "https://downloads.wordpress.org/plugin/really-simple-featured-video.$FROM.zip"
fi
rm -rf "$CACHE/pack" "$CACHE/rsfv-old.zip"
mkdir -p "$CACHE/pack"
unzip -q "$CACHE/rsfv-$FROM.zip" -d "$CACHE/pack"
mv "$CACHE/pack/really-simple-featured-video" "$CACHE/pack/rsfv-old"
( cd "$CACHE/pack" && zip -qr ../rsfv-old.zip rsfv-old )

echo "› Installing $FROM with fresh settings"
npx wp-env run cli bash -c "mkdir -p wp-content/mu-plugins && cp $IN_ENV/tests/upgrade/mu-stable-output.php wp-content/mu-plugins/rsfv-upgrade-stable-output.php" >/dev/null 2>&1
wp plugin deactivate really-simple-featured-video >/dev/null || true
wp option delete rsfv_options >/dev/null || true
wp option delete rsfv_db_version >/dev/null || true
wp plugin install "$IN_ENV/$CACHE/rsfv-old.zip" --force --activate >/dev/null
wp plugin activate woocommerce >/dev/null
wp eval '\RSFV\Plugin::get_instance()->self_updater->init();' >/dev/null
wp eval-file "$IN_ENV/tests/e2e/seed.php" >/dev/null
wp rewrite flush >/dev/null

echo "› Making every theme's image sizes up front"
for theme in ${THEMES//,/ }; do
	wp theme activate "$theme" >/dev/null
	wp media regenerate --only-missing --yes >/dev/null
done

capture() {
	local label="$1"
	local theme page file
	for theme in ${THEMES//,/ }; do
		wp theme activate "$theme" >/dev/null
		mkdir -p "$OUT/$label/$theme"
		for page in $PAGES; do
			file="$OUT/$label/$theme/${page//\//-}.html"
			if [ "home" = "$page" ]; then
				curl -fsS "$BASE/" -o "$file"
			else
				curl -fsS "$BASE/$page/" -o "$file"
			fi
			normalize "$file"
		done
	done
}

normalize() {
	# Same content, different install: folder name, asset versions, nonces.
	perl -0pi -e '
		s#/plugins/rsfv-old/#/plugins/really-simple-featured-video/#g;
		s#((?:\?|&|&\#038;|&amp;)ver=)[^"\x27&\s]+#${1}X#g;
		s#("[A-Za-z_]*nonce[A-Za-z_]*"\s*:\s*")[0-9a-f]{10}"#${1}X"#gi;
		s#((?:_wpnonce|nonce)=)[0-9a-f]{10}#${1}X#g;
		s#(name="[A-Za-z_-]*nonce[A-Za-z_-]*"\s+value=")[0-9a-f]{10}"#${1}X"#g;
		s#(id="[A-Za-z_-]*nonce[A-Za-z_-]*"[^>]*value=")[0-9a-f]{10}"#${1}X"#g;
		s#quantity_[0-9a-f]{13}#quantity_X#g;
		s#(ct-search-(?:results|status)-)[0-9a-f]+#${1}X#g;
	' "$1"
}

rm -rf "$OUT"
echo "› Capturing $FROM (twice, to spot parts of pages that change on every load)"
capture before
capture before-again

echo "› Switching to this branch"
wp plugin deactivate rsfv-old >/dev/null
wp plugin activate really-simple-featured-video >/dev/null
wp eval '\RSFV\Plugin::get_instance()->self_updater->init();' >/dev/null

echo "› Capturing this branch"
capture after

echo "› Comparing"
same=0
loose=0
failed=0
: > "$OUT/diff.txt"
while IFS= read -r file; do
	rel="${file#$OUT/before/}"
	if cmp -s "$file" "$OUT/after/$rel"; then
		same=$((same + 1))
	elif ! cmp -s "$file" "$OUT/before-again/$rel"; then
		# The theme prints something random here (related items, search IDs).
		# Then every line RSFV touches must still match, in any order.
		if diff <(grep -i 'rsfv' "$file" | sort) <(grep -i 'rsfv' "$OUT/after/$rel" | sort) >> "$OUT/diff.txt"; then
			loose=$((loose + 1))
		else
			echo "✘ $rel (RSFV markup changed)"
			failed=$((failed + 1))
		fi
	else
		echo "✘ $rel"
		diff -u "$file" "$OUT/after/$rel" >> "$OUT/diff.txt" || true
		failed=$((failed + 1))
	fi
done < <(find "$OUT/before" -name '*.html' | sort)

echo "  identical: $same, random theme parts but same RSFV markup: $loose, changed: $failed"

if [ "$failed" -gt 0 ]; then
	echo "✘ Front-end output changed ($FROM → this branch). See $OUT/diff.txt"
	head -n 80 "$OUT/diff.txt"
	exit 1
fi

echo "✔ Same front-end output on $((same + loose)) pages ($FROM → this branch). HTML in $OUT."
