# Live Preview demo store

Demo content for the wp.org Live Preview (WordPress Playground). Not part of the plugin zip (`/demo` is in `.distignore`).

## What it creates

"Brew & Clay", a small WooCommerce store on the default theme:

| Entry | Featured video | URL |
|---|---|---|
| Product: Pour-Over Brewing Kit (landing page) | Self-hosted MP4 + poster | `/product/pour-over-brewing-kit/` |
| Product: Handmade Stoneware Mug | YouTube | `/product/handmade-stoneware-mug/` |
| Product: Ceramic Pour-Over Dripper | Vimeo | `/product/ceramic-pour-over-dripper/` |
| Product: Latte Cup & Saucer (variable: Glaze Teal / Rose / Sage, each variation has its own image) | YouTube | `/product/latte-cup-and-saucer/` |
| Product: Wheel-Thrown Clay Pitcher | Self-hosted vertical 9:16 MP4 + poster | `/product/wheel-thrown-clay-pitcher/` |
| Post: How a stoneware mug is made | YouTube | `/how-a-stoneware-mug-is-made/` |
| Post: Pour-over at home in five steps | Self-hosted MP4 (same file) | `/pour-over-at-home-in-five-steps/` |

Each product has a product image and gallery images (the latte cup has 1 gallery image plus 3 variation images, so picking a glaze swaps the main image, which is the case the variation fix in 2.0.0 covers). It also sets the site title, `/%postname%/` permalinks, a Shop / Journal / Cart menu, opens the store (no "coming soon"), and removes "Hello world!" and "Sample Page".
Video meta uses the same 1.5.0 keys as the Featured Video box (`rsfv_source`, `rsfv_featured_video`, `rsfv_featured_embed_video`, `rsfv_featured_poster`). No new keys.

Media: 22 files, about 4.2 MB. Licences and authors are in [CREDITS.md](CREDITS.md).

## Files

- `import.php`: creates everything. Runs once (`rsfv_demo_content` option). For a fresh Playground site only.
- `media/`: photos (CC0) and the MP4 (CC BY-SA 4.0).
- `blueprint.local.json`: local test variant (mounted plugin and demo folder, no downloads).
- `../.wordpress-org/blueprints/blueprint.json`: the wp.org blueprint. It installs WooCommerce and RSFV from wp.org, downloads `demo/` from `raw.githubusercontent.com/JetixWP/really-simple-featured-video/develop/demo/`, runs `import.php`, deletes the copied files and logs in. **These URLs only work once `demo/` is on the `develop` branch on GitHub.**

If you add or rename a media file, add a matching `writeFile` step to the wp.org blueprint.

## Run it locally

Against this working tree (branch code, no network for demo files):

```sh
npx @wp-playground/cli@latest server --port=9401 \
  --mount="$PWD:/wordpress/wp-content/plugins/really-simple-featured-video" \
  --mount="$PWD/demo:/wordpress/wp-content/rsfv-demo" \
  --blueprint=demo/blueprint.local.json
```

Run from the plugin root, then open http://127.0.0.1:9401/product/pour-over-brewing-kit/.
Do not add an `rmdir` step to the local variant: the demo folder is mounted, so it would delete these files.

The wp.org blueprint before the files are on GitHub: serve the repo (`python3 -m http.server 9411`), copy the blueprint, replace the raw.githubusercontent.com base with `http://127.0.0.1:9411/demo/`, and pass the copy to `--blueprint`.
