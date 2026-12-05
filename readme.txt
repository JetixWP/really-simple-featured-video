=== Featured Video & Product Video for WooCommerce, Posts & Pages (RSFV) ===
Contributors: jetixwp, lushkant
Requires at least: 6.3
Requires PHP: 8.0
Tested up to: 7.1
Stable tag: 2.1.0
Tags: product video, woocommerce, featured video, video gallery, video
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add featured video & product video to WooCommerce product gallery, posts & pages. Embed videos to WooCommerce product video gallery, posts & pages.

== Description ==

Show a video where your product image or featured image goes. Really Simple Featured Video adds a video to the WooCommerce product gallery and shop pages, and a featured video to posts, pages and custom post types. It is free, works with most themes, and needs no outside service.

Add a video from your Media Library (MP4 and other files your site accepts), or paste a link from YouTube (including Shorts), Vimeo (including unlisted links), Dailymotion, PeerTube, Bunny Stream, Wistia or Loom. No video yet? **Video Studio** makes one from your product or post, right in your browser.

[Take a better look at Really Simple Featured Video](https://jetixwp.com/plugins/really-simple-featured-video/?utm_source=wporg&utm_medium=referral&utm_campaign=readme)

= How to add a video as the main product image in WooCommerce =

1. Install and activate the plugin. Products are turned on by default when WooCommerce is active.
2. Edit a product. In the sidebar, below the Product image and Product gallery boxes, you'll find a **Featured Video** box.
3. Upload or pick a video from your Media Library, or paste a video link. You can also set a poster image for self-hosted videos.
4. Update the product.

The video now shows as the first slide of the product gallery, and your product image and gallery images stay after it. RSFV PRO can show it second or last instead; see the next section. On the Shop and category pages, the video shows in place of the product image. To keep images there, turn off **Show videos at Shop/Category pages** under JetixWP > Featured Video > WooCommerce.

To add videos to many products at once, open JetixWP > Video Tools and use **Bulk upload**: add rows by hand, or import a CSV or TXT file.

= Video as the second gallery image =

In the free plugin the video is the first slide of the product gallery, and your product images follow it. To show your main product image first and the video second or last, use the **Featured Video Order** setting in RSFV PRO, under JetixWP > Featured Video > WooCommerce.

= Featured video instead of featured image =

Posts are turned on by default. To use featured videos on pages or custom post types, turn them on under JetixWP > Featured Video > General > Enable Post Types Support. Any post type that supports featured images can be turned on.

Then edit a post, set a video in the **Featured Video** box, and update. The video shows where your theme shows the featured image: on the single post, and on blog, category and tag archives. You can turn each of these on or off under JetixWP > Featured Video > Global.

Want the video somewhere else? Use the **Featured Video block** in the block editor or the Site Editor, including inside templates and Query Loops, or the `[rsfv]` shortcode.

= Vertical, square or widescreen video =

Pick the shape of your featured videos and product videos under JetixWP > Featured Video > Global > **Video Aspect Ratio**: 16:9 widescreen, 9:16 vertical for YouTube Shorts, Reels and phone videos, 1:1 square, 4:3 or 3:2. It applies sitewide. **Natural** lets self-hosted videos keep their own shape on product pages and posts; embedded videos and Shop cards stay 16:9. On sites that update, the setting starts at **Default (16:9)**, the box RSFV has always used, so nothing changes until you pick something else. New sites from 2.1.0 start at **Natural**. A custom ratio, such as 21/9, is part of RSFV PRO.

= Fast, privacy-friendly video embeds =

YouTube, Vimeo and other video players are heavy. With **click-to-load**, RSFV shows the video's poster and a play button, and loads the player only when someone clicks. The space for the video is kept, so the page doesn't jump. It's on for new sites. On existing sites, turn it on under JetixWP > Featured Video > Global > **Click to load embedded videos**.

If you use a consent plugin that supports the WP Consent API, embedded videos wait for marketing consent. Visitors see a **Load video** button; clicking it loads that one video. Self-hosted videos play as usual. It's on for new sites. On existing sites, turn it on under JetixWP > Featured Video > Global > **Wait for cookie consent**.

= Video schema for Google =

RSFV adds VideoObject structured data for the featured video on single posts, pages and products: title, description, thumbnail, upload date and the video or embed address, plus the length when the video site provides it. If Yoast Video SEO or Rank Math PRO already outputs video schema, RSFV leaves it to them. You can turn it off under JetixWP > Featured Video > Global.

To set the title and description yourself, use **Video details for search** in the Featured Video box. Leave them empty to use the video's own title and the short description or excerpt. On WordPress 7.0 or newer, with an AI provider connected under Settings > Connectors, **Write video details** drafts both for you to check and keep.

Structured data helps search engines understand the video. It doesn't guarantee a video result: Google may not show product-page videos when the video isn't the main content of the page.

= Moving from Featured Video Plus? =

Featured Video Plus was closed on WordPress.org. RSFV can import its videos: open JetixWP > Video Tools > **Import from Featured Video Plus**, check the list of what will be imported, then import. Posts that already have an RSFV video are skipped, and imported videos are marked so the import can be undone. Featured Video Plus's own data is left as it is.

= Works with my theme? =

Most likely. RSFV has a **Theme Compatibility Engine** that adapts the video to your theme. It is set to **Auto** by default and picks the engine for your active theme (child themes use their parent's engine). You can change it under JetixWP > Featured Video > General.

Free engines are included for:

* Twenty Twenty, Twenty Twenty-One, Twenty Twenty-Two, Twenty Twenty-Three, Twenty Twenty-Four and Twenty Twenty-Five
* Storefront, Astra, Kadence, GeneratePress, Neve, Hestia, Go, Ollie
* Flatsome, Divi, The7, Savoy, Electro, Woostify

Builders and plugins:

* Featured Video block for the block editor and Site Editor
* Elementor widget, plus Elementor Pro Posts/Archive and WooCommerce Product widgets
* Bricks builder elements
* Astra Pro WooCommerce module (vertical and horizontal product galleries)
* Salient theme's WPBakery Post Loop Builder
* Product Gallery Slider by Codeixer, and Product Image Flipper by TP Plugins

Themes without their own engine use the **Default** engine, which follows standard WordPress and WooCommerce rules. If your theme still doesn't show the video, add the Featured Video block or the `[rsfv]` shortcode where you want it, and tell us your theme in the support forum.

When you're logged in and a post or product has a featured video that your theme doesn't show, RSFV tells you: you'll see **Featured video not shown** in the admin bar, with the engine in use and what to try next. Visitors never see it.

RSFV PRO adds engines for more premium themes: Avada, OceanWP, Jupiter X, Uncode, Divi Builder, Konte, Lay, Bravada, Lodestar, Wellco and Avanam.

= Features =

* **WooCommerce product video** - The video goes into the product gallery on single product pages and in place of the product image on Shop and category pages.
* **Aspect ratio presets** - 16:9, 9:16 vertical, 1:1 square, 4:3 and 3:2 sitewide, or Natural to let self-hosted videos keep their own shape.
* **Variation images** - Picking a variation shows its image, and the video stays in the gallery.
* **"Not shown" check for editors** - If your theme doesn't show a featured video, logged-in editors get a note in the admin bar with what to try. Visitors see nothing.
* **Featured video for posts, pages and custom post types** - A Featured Video box on the edit screen, with an interface like the one you know from featured images.
* **Embeds from YouTube, Vimeo, Dailymotion, PeerTube, Bunny Stream, Wistia and Loom** - Paste the link from the video page or its share button. YouTube Shorts and unlisted Vimeo links work too.
* **Self-hosted videos** - Upload to your Media Library, with an optional poster image. Videos load only their size, duration and first frame until they play (autoplay videos load as before).
* **Video Studio** - Auto generate featured videos from 7 templates, filled from the post or WooCommerce product. Made in your browser and saved to your Media Library.
* **Featured Video block** - For the block editor and Site Editor. Works in templates and Query Loops, with player settings per block.
* **Shortcodes** - `[rsfv]` and `[rsfv_by_postid]`, with optional player settings.
* **Video controls** - Controls, autoplay, loop, mute, picture in picture and download, set sitewide or per block and shortcode.
* **Autoplay on hover** - For self-hosted videos and YouTube, Vimeo and Dailymotion embeds.
* **Sticky Video** - A play button at the bottom-left of your pages that opens a popup player, with display conditions and several videos.
* **Video Tools** - Manage every featured video from one table, upload many at once from a CSV or TXT file, and see views and plays.
* **Video Analytics** - Views and plays for the last 14 days. Counts stay on your site and no cookie is set.
* **Page builders** - Elementor and Elementor Pro, Bricks, Astra Pro WooCommerce module, and Salient's WPBakery Post Loop Builder.
* **Rollbacks** - Go back to an earlier version of the plugin from JetixWP > Featured Video > Rollbacks.
* **Works with AI agents** - On WordPress 6.9 or newer, AI tools connected to your site (for example through the WordPress MCP Adapter plugin) can find posts with no video, add or remove one, and check why a video doesn't show, with the same rights as the user they sign in as.

= Video Studio =

Video Studio auto generates short featured videos from templates, without any outside service. Open it from the Featured Video box on any post, page or product, or from the Video Studio page (under Video Tools): pick the post type and the entry, then make its video.

* 7 templates: Text reveal, Image slideshow, Product card, Quote, News headline, Testimonial and Kinetic type
* Fills itself from the post or WooCommerce product: title, price, sale price, photos and category
* Live preview, then Make video. The video is made in your browser and saved as the post's featured video with a poster image
* 16:9 in 720p or 1080p, or 1:1 square. The file is kept under your site's upload limit
* The box tells you when the post changed after the video was made, so you can make it again
* In Video Tools > Manage Featured Videos, entries without a video get an Auto Generate Video button: pick a template and it makes the video in one step

Making a video needs Chrome, Edge or Firefox on a secure (HTTPS) connection. Safari can preview templates but can't make the video yet. Keep the tab open while the video is being made.

= How to use the Featured Video block =

Add the **Featured Video** block from the Media category in the block editor or the Site Editor. It is never added for you: nothing on your site changes until you place the block yourself.

* **This entry** shows the featured video of the post, page or product the block is placed in. Place it in a single template, a Query Loop, or the content of a post, and it follows the entry it is in.
* **Another post** shows the featured video of any post, page or product you pick. Search for a post that has a featured video and choose it.
* **Player** settings follow your global settings, and each one can be turned on or off for that block: controls, autoplay, loop, mute, picture in picture and download.
* **Autoplay on hover** follows the global setting and can be turned on or off per block.
* **When there is no video** the block can show nothing, or the featured image.
* Alignment, margin, border radius and shadow are available under the block's style settings.

The video of a draft, private or password protected post is only shown to people who can see that post. Featured video has to be turned on for the post type in the plugin settings.

= How to use shortcodes =

`[rsfv]` shows the featured video of the current post anywhere in that post.

`[rsfv_by_postid]` shows the featured video of any post. Pass a valid post ID, e.g. `[rsfv_by_postid post_id="281"]`.

Both accept these optional attributes to change the player for that shortcode only: controls, autoplay, loop, mute, pip, download (1 or 0) and hover (on or off). e.g. `[rsfv autoplay="1" mute="1" hover="off"]`

Send feedback or a feature request at [github.com/JetixWP/really-simple-featured-video](https://github.com/JetixWP/really-simple-featured-video) or in the support forum here.

= RSFV PRO =

RSFV PRO adds these features on top of the free plugin:

* **Featured Video Order** - Put the video first, second or last in the WooCommerce product gallery.
* **Video Studio PRO** - 20 more templates for shops, blogs, food, real estate, courses, events, local businesses and portfolios, vertical and 4K sizes, music, a brand kit, every Google Font, big uploads past your host's limit, and videos for many entries at once.
* **Extended Video Analytics** - Longer history, watch time, completion and CSV export.
* **Custom aspect ratio** - Any ratio you need, such as 21/9 or 4/5, on top of the free presets.
* **Gallery video thumbnail** - Use your own image for the video's thumbnail in the product gallery.
* **Extended Autoplay on Hover** - More control over how hover autoplay works, including screen sizes.
* **Extended Sticky Videos** - Story layout for the Sticky Video popup, with tab bars to switch between videos.
* **More premium theme engines** - Avada, OceanWP, Jupiter X, Uncode, Divi Builder and more, plus requests for new theme compatibility.
* **Priority support** - From our own support desk.

[See RSFV PRO and its lifetime deal](https://jetixwp.com/plugins/really-simple-featured-video/?utm_source=wporg&utm_medium=referral&utm_campaign=readme)

== Meet Delta, from the JetixWP team ==

[Delta](https://deltatheme.com/?utm_medium=wp.org&utm_source=wordpressorg&utm_campaign=readme&utm_content=description) is our latest product: an agent-first WordPress theme with built-in MCP. Describe the site you want and your AI agent builds and maintains it in clean HTML and CSS, with no page builder involved.

* Works with Claude, ChatGPT, Cursor and any MCP client
* Clean HTML and CSS output, no builder markup
* Templates for every part of your site
* Keep writing posts in the block editor
* Bring your own AI, no AI fee from Delta

Delta is in early development and available with a Founder’s Lifetime License: one payment, lifetime updates and support, and a 30-day refund guarantee. Every Founder’s License helps us build Delta, the next big thing for AI in WordPress.

Delta replaces your current theme, so it is best for a new site or a planned rebuild. It is a separate product and is not required to use Really Simple Featured Video.

== Screenshots ==

1. WooCommerce product page with a product video as the first gallery slide, followed by the product images.
2. Shop page showing product videos in place of product images.
3. Blog post with a featured video instead of a featured image.
4. The Featured Video box on the edit screen: upload a video, paste a link, or open Video Studio.
5. Video Tools: manage every featured video from one table, bulk upload, and views and plays.
6. Video Studio: make a featured video from your product or post data, in your browser.
7. Settings: Theme Compatibility Engine and post types.

== Upgrade Notice ==

= 2.1.0 =
Faster embeds (click-to-load), consent mode, video schema and a Featured Video Plus importer. Click-to-load and consent mode stay off on your site until you turn them on under Global. Video schema is on; turn it off if another plugin already adds it.

= 2.0.0 =
Aspect ratio presets are now free, including 9:16 vertical and Natural, and picking a variation now shows its image. Your videos and settings stay as they are. Using RSFV PRO? Update it to 1.42.0 too. Video position stays in RSFV PRO.

== Frequently Asked Questions ==

= I installed it and nothing happened. What do I check? =
The plugin doesn't add videos by itself. Go through these in order:

If you're logged in, open a post or product that has a video and look at the admin bar. A **Featured video not shown** note there names the theme engine in use and links to these steps.

1. **Set a video.** Edit a product or post and find the **Featured Video** box in the sidebar. If you can't see it, open the editor's Preferences (block editor) or Screen Options (classic editor) and turn the panel on.
2. **Turn on the post type.** Posts are on by default, and Products too when WooCommerce is active. For pages and custom post types, go to JetixWP > Featured Video > General > Enable Post Types Support.
3. **Check where it should show.** Blog, category and tag archives and single posts are toggled under JetixWP > Featured Video > Global. Shop and category pages for products are toggled under the WooCommerce tab.
4. **Check the theme engine.** Under JetixWP > Featured Video > General > Theme Compatibility Engine, try **Auto** or pick your theme from the list. A PRO engine selected in the free plugin falls back to the Default engine.
5. **Clear caches.** Empty your page cache, CDN cache, and any optimization plugin that delays scripts or lazy-loads iframes, then reload the page.
6. **Place it yourself.** Add the Featured Video block or the `[rsfv]` shortcode where you want the video.

Still nothing? Open a thread in the support forum with your theme and version, any page builder, the WordPress, WooCommerce and plugin versions, and a link to a public page that should show a video. Please don't post passwords or login details.

= My theme doesn't show the video. What can I do? =
First set the Theme Compatibility Engine to your theme or to Auto (JetixWP > Featured Video > General). If your theme isn't listed, the Default engine follows standard WordPress and WooCommerce rules, and some themes build their image areas differently.

You can still show the video:
* **Block themes and the Site Editor:** add the **Featured Video** block to your single or archive template, or inside a Query Loop.
* **Any theme:** put `[rsfv]` in the post or product content, or `[rsfv_by_postid post_id="123"]` anywhere.
* **Elementor and Bricks:** use the plugin's Featured Video widget or element.

Then tell us your theme in the support forum, so we can look at adding an engine for it.

= What is "Featured video not shown" in my admin bar? =
RSFV checks, in your browser after the page loads, whether the featured video of the post you're viewing is on the page. If it isn't, you see this note. Only users who can edit that post see it; visitors don't, and nothing is sent anywhere. The note shows your theme and the theme engine in use, and links to the steps that fix it: try another engine, check the post type and display settings, clear caches, or place the video with the Featured Video block or `[rsfv]`.

One other note can show in the same place: **Featured video off for** a post type means the post has a video, but that post type is off under JetixWP > Featured Video > General > Enable Post Types Support.

= Which themes and page builders are supported? =
Free engines: Twenty Twenty to Twenty Twenty-Five, Storefront, Astra, Kadence, GeneratePress, Neve, Hestia, Go, Ollie, Flatsome, Divi, The7, Savoy, Electro and Woostify.

Builders and plugins: the Featured Video block, Elementor and Elementor Pro, Bricks, Astra Pro WooCommerce module, Salient's WPBakery Post Loop Builder, Product Gallery Slider by Codeixer, and Product Image Flipper by TP Plugins.

RSFV PRO adds Avada, OceanWP, Jupiter X, Uncode, Divi Builder, Konte, Lay, Bravada, Lodestar, Wellco and Avanam. Other themes use the Default engine, which works with themes that show featured images the standard WordPress way.

= Why doesn't my video autoplay on iPhone or iPad? =
Safari on iPhone and iPad only autoplays videos that are muted. To autoplay there, open JetixWP > Featured Video > Controls and turn on both **Autoplay** and **Mute sound**, for self-hosted videos, embeds, or both. The plugin already tells the browser to play the video inline on the page, not full screen.

Also note:
* Low Power Mode on an iPhone can stop autoplay. That is an iOS setting, not the plugin.
* Autoplay on hover needs a mouse, so on phones the video waits for a tap.
* Some video sites decide autoplay themselves. Loom always shows its own controls.

= Can I use a vertical (9:16) or square video? =
Yes. Under JetixWP > Featured Video > Global > Video Aspect Ratio, pick 9:16 for vertical videos such as YouTube Shorts or phone videos, or 1:1 for square. The setting applies to all featured videos and product videos. If your self-hosted videos come in different shapes, pick Natural and each one keeps its own. A custom ratio is part of RSFV PRO.

= What happens when a shopper picks a variation? =
The gallery shows that variation's image, and the video stays in its own slide, so shoppers can still play it.

= Can I show the video second in the product gallery, after the main image? =
In the free plugin the video is the first slide and your product images follow it. The Featured Video Order setting in RSFV PRO puts it first, second or last.

= Does the video replace my product images? =
No. On the single product page the video is added as the first slide, and your product image and gallery images stay after it. On Shop and category pages the video shows in place of the product image. You can turn that off under JetixWP > Featured Video > WooCommerce.

= Will a video slow down my shop? =
Self-hosted videos load only their size, duration and first frame until someone plays them, unless autoplay is on. Embedded videos load the player of the video site (YouTube, Vimeo and others), unless click-to-load is on: then only a poster loads until someone clicks. On busy archive pages, you can turn off videos for Shop/Category pages or blog archives in the settings.

= Why does my video show a play button before it loads? =
That's click-to-load: the video site's player loads only when someone clicks, which keeps your pages fast. To load players right away, turn it off under JetixWP > Featured Video > Global > Click to load embedded videos. Videos set to autoplay or autoplay on hover still load right away.

= Does RSFV work with cookie consent plugins? =
Yes, with consent plugins that support the WP Consent API. On sites that update from an earlier version, turn it on under Global > Wait for cookie consent. Embedded videos wait for marketing consent, and visitors can load a single video with the Load video button. Self-hosted videos don't need consent because they're served from your own site. Without a consent plugin that asks for consent, videos load as usual.

= Will my product videos show in Google? =
RSFV adds the video schema Google reads. Whether Google shows a video result is up to Google, and it often skips videos on product pages.

= Does updating change how videos look on my site? =
Updates keep your existing videos and settings. Version 2.0.0 makes the aspect ratio presets free, but doesn't change them: your videos keep their current shape until you pick something else. If you use RSFV PRO, your video order and aspect ratio settings carry over as they are. Version 2.1.0 adds click-to-load and consent mode, which stay off on sites that update until you turn them on. If something looks different after an update, you can go back to an earlier version under JetixWP > Featured Video > Rollbacks and tell us in the forum.

= Which video sites can I embed from? =
YouTube (including Shorts), Vimeo (including unlisted links), Dailymotion, PeerTube (any instance), Bunny Stream, Wistia and Loom. Paste the link you copy from the video page or its share button. Autoplay, loop, mute and controls follow your settings where the site supports them. Loom always shows its own controls. Autoplay on hover works with self hosted videos and YouTube, Vimeo and Dailymotion embeds.

= Can I upload many videos at once? =
Yes. Open Video Tools and use the Bulk upload tab. You can add files or embed links by hand, or import a CSV or TXT file. Each row needs a post. A row without a post is discarded, and its file is not uploaded.

= Can AI agents manage featured videos? =
Yes, on WordPress 6.9 or newer. RSFV adds five abilities to the WordPress Abilities API, so AI tools connected to your site can:

* get the featured video of a post or product
* list posts and products that have no featured video, from the post types you turned on
* set a video: one from your Media Library, or an https link from YouTube, Vimeo, Dailymotion, Bunny Stream, PeerTube, Loom or Wistia
* remove a video (the file stays in your Media Library)
* check why a video doesn't show

Getting and setting a video also covers the Title and Description under Video details for search.

AI tools reach them through the WordPress MCP Adapter plugin, which you install separately, or through WordPress's REST API and AI client. RSFV doesn't include an MCP server. Each call runs as the WordPress user the tool signs in as, with the same rights as editing that post by hand, so a subscriber or another author's account is refused. The abilities can't change RSFV's settings. A link is saved as given and nothing is downloaded. On WordPress older than 6.9 nothing is added. To hide the abilities from AI tools and the REST API, return false from the `rsfv_abilities_public` filter.

= Does RSFV use AI? =
Only when you ask it to. With an AI provider connected under Settings > Connectors (WordPress 7.0 or newer), the Write video details button drafts the video title and description for search. RSFV has no AI service of its own, stores no keys and adds no cost; any cost comes from the provider you connected. Without a provider, the button doesn't show and everything else works the same.

= Is the Featured Video block added to my site automatically? =
No. Updating the plugin does not change any post or template. Add the block yourself where you want it, or keep using the featured image spot, shortcodes or your builder as before.

= Do I need the block to show featured videos? =
No. Featured videos still show where your theme shows the featured image. The block is for when you want to place a video somewhere else, such as a Site Editor template, a Query Loop or inside a post, or show the video of a different post.

= Can I show the featured video of another post? =
Yes. Add the block, choose "Another post" and pick a post, page or product that has a featured video. The shortcode [rsfv_by_postid post_id="281"] does the same. The video is only shown to people who are allowed to see that post.

= Does Video Studio send my content to another service? =
No. Templates are played and recorded into a video file by your own browser, then uploaded to your own Media Library. Nothing is sent anywhere else.

= Why can't I make a video in Safari? =
Safari doesn't let a web page read back the picture Video Studio draws, so it can't record the video. You can still pick a template and preview it. Use Chrome, Edge or Firefox to make the video.

= What does Video Analytics count? =
A view is a player actually on screen. A play is someone starting the video. Hover preview does not count. Counts stay in your own database. See the Privacy section.

= Is there a PRO version? =
Yes, RSFV PRO is sold on our site. See the RSFV PRO section above for what it adds.

= Where can I get help? =
For the free plugin, post in the support forum here. We answer in public, so the next person with the same question finds the answer too. Please never post passwords or login details.

RSFV PRO users can open a ticket from the [account page](https://jetixwp.com/account) on our site. The WordPress.org forums don't allow support for paid products.

== Privacy ==

Analytics stores anonymous view and play totals in your own database. It does not set a cookie, does not store IP addresses or user ids, and does not send counts to JetixWP. Free keeps 14 days of those totals. A browser tab may remember, in sessionStorage, which video was already counted during that visit.

The abilities send nothing on their own. When an AI tool you connected calls one, it gets the answer, for example a post's title and its video link or Media Library ID, the same way any app signed in to your site's REST API would. What that tool does with it is up to the tool and its terms.

Video Studio runs entirely in your browser and your site. Templates, fonts and scripts are bundled with the plugin and nothing is loaded from or sent to outside servers.

When you dismiss the PRO card in the settings, WordPress remembers it for your user account in its own screen settings (the wp-settings cookie and the user-settings user option), where it also keeps choices such as a folded admin menu. RSFV adds no option or table for it.

When click-to-load, consent mode or video schema is on and you save a post with an embedded video, RSFV asks the video site for the video's title, length and thumbnail through its public oEmbed address (YouTube, Vimeo, Dailymotion, Loom, Wistia, or the PeerTube instance; Bunny Stream has none). Your server makes this request in the background with WP-Cron, after the save or, for videos added before 2.1.0, after the first page view; visitors' browsers are not involved. The thumbnail is saved as a file in wp-content/uploads/rsfv-posters and the facts in the post's `_rsfv_meta_cache` field. Visitors' browsers load only that local copy, and nothing loads from the video site until someone plays the video.

Write video details runs only when you click it. It sends the post or product title, the product's short description or the post's excerpt, and the video's title to the AI provider connected under Settings > Connectors, through WordPress's AI client. The request also says whether it's a post or a product, gives your site's language so the draft comes back in it, and includes RSFV's fixed writing instructions. Nothing else is sent: not the main text of the post or product, and no links, user details or visitor data. That provider's terms and privacy policy apply. RSFV stores no AI keys and sends nothing to JetixWP. You see the draft first; it goes into the Title and Description fields only when you click Keep, and it's saved with the post. Nothing is sent when you open or save a post.

RSFV also stores the version it was first installed with (`rsfv_install_version`), and the Featured Video Plus import marks the posts it changed (`_rsfv_imported_from`) so it can be undone. Uninstalling RSFV deletes these, the posters folder and the cached facts. The Title and Description under Video details for search are saved in the post's `_rsfv_video_name` and `_rsfv_video_description` fields. They're text you wrote, so uninstalling keeps them.

== Credits ==

Video Studio uses these libraries and fonts:

* [Anime.js](https://animejs.com/) (MIT) for template animations
* [Mediabunny](https://mediabunny.dev/) (MPL-2.0) to write MP4 and WebM files
* Manrope, Ysabeau Office, Roboto Slab and Vollkorn fonts (SIL Open Font License 1.1), see assets/studio/fonts/LICENSE.txt

== Changelog ==

= 2.1.0 =
* New: Click-to-load for YouTube, Vimeo, Dailymotion, Loom, Wistia, Bunny Stream and PeerTube. A poster and play button show first, and the player loads on click, in the same space, so the page doesn't jump. On for new sites. Existing sites can turn it on under Global, or from the card in the settings
* New: Consent mode. With a consent plugin that supports the WP Consent API, embedded videos wait for marketing consent, with a Load video button for one video. On for new sites. Existing sites can turn it on under Global > Wait for cookie consent
* New: VideoObject structured data for featured videos on single posts, pages and products. Skipped when Yoast Video SEO or Rank Math PRO already adds video schema
* New: Video details for search. Title and Description fields in the Featured Video box set the video's name and description in the video schema. Leave them empty and the schema stays as before
* New: Write video details. With an AI provider connected under Settings > Connectors (WordPress 7.0 or newer), a button drafts the Title and Description from the title, the short description or excerpt, and the video title. Nothing changes until you click Keep, and the fields are saved when you save the post. RSFV stores no AI keys and sends nothing to JetixWP
* Improvement: The rsfv/get-featured-video ability returns the video Title and Description, and rsfv/set-featured-video can set them
* New: Import featured videos from Featured Video Plus in Video Tools, with a check first and an undo that keeps posts you changed since
* Improvement: New sites start with the Natural aspect ratio, so self-hosted videos keep their own shape. Existing sites keep their setting
* Improvement: Posters for embedded videos are saved on your site, so visitors' browsers don't contact the video site before they play
* Change: Until January 31, 2027, administrators without RSFV PRO see the RSFV PRO offer from 1.5.0 again, with prices, in the Settings and Video Studio sidebars, on the Upgrade tab and on the Video Studio templates card. It can't be dismissed and hides itself after that date, sites can hide it sooner with the `rsfv_show_offer_box` filter, and nothing is sent anywhere unless you click its links
* Fix: Product titles under embedded videos on Shop pages now line up with the others
* Fix: Product thumbnails that RSFV outputs keep WordPress's decoding="async" attribute
* Dev: Tests for click-to-load, consent, schema, the importer, video details and Write video details

= 2.0.0 =
* New: Aspect ratio presets 16:9, 9:16, 1:1, 4:3 and 3:2 under Global > Video Aspect Ratio. This was a PRO feature and is now free. The setting starts at Default (16:9), the box RSFV has always used, so nothing changes until you pick a ratio
* New: Natural aspect ratio. Self-hosted videos keep their own shape on product pages and posts. Embedded videos and Shop cards stay 16:9
* New: When a post or product has a featured video that your theme doesn't show, users who can edit it see "Featured video not shown" in the admin bar, with the theme engine in use and what to try. Visitors see nothing, and nothing is sent anywhere
* New: Abilities for AI agents, on WordPress 6.9 or newer. AI tools connected to your site, for example through the WordPress MCP Adapter plugin, can get, set and remove a post's featured video, list posts with no video and check why a video doesn't show. Each call runs as the signed-in user, with the same rights as editing the post by hand. No settings can be changed this way. On older WordPress versions nothing is added
* Fix: Picking a variation now shows the variation's image in the gallery. Before, it replaced the video's thumbnail and the main image didn't change
* Fix: Bulk upload status text and discarded rows are easier to read
* Improvement: The plugin name now matches the plugin page: Featured Video & Product Video for WooCommerce, Posts & Pages (RSFV)
* Improvement: The Upgrade tab and PRO card no longer list the aspect presets as PRO
* Compatibility: With RSFV PRO 1.41.0 or older, PRO keeps handling aspect ratio exactly as before. With RSFV PRO 1.42.0, the free plugin handles the preset ratios, using the same setting. Video order stays in RSFV PRO and works as before. No setting is moved or lost in either order of updates
* Dev: Tests for aspect presets, the free and PRO version check, the variation image, the admin-bar check and the abilities

= 1.6.0 =
* Improvement: New plugin name and readme, written around the questions people ask about product video for WooCommerce
* Improvement: The PRO upgrade box is now one small card in the Settings and Video Tools sidebars, with no prices, deadlines or checkout links. Dismiss it and it stays hidden for your user account. It no longer shows on the Video Studio page
* Improvement: Removed the Black Friday deal text and prices from the Upgrade tab and the Video Studio PRO templates card
* Fix: Compatibility engines check that WooCommerce, the theme or the builder they work with is loaded, and that there is a product, before using them. A missing class, function or product no longer stops the site. Covers WooCommerce, Astra Pro, Elementor, Bricks, Divi, TP Product Image Flipper, Electro, The7, Hestia, Flatsome and Woostify
* Fix: A missing or broken compatibility engine, including one added by another plugin, falls back to the Default engine
* Fix: PHP warning with the Hestia theme when videos on Shop/Category pages are turned off
* Improvement: Declares compatibility with WooCommerce order storage (HPOS) and the Cart and Checkout blocks. RSFV does not touch orders, carts or checkouts
* Dev: Automated tests: PHPUnit, end-to-end tests on six themes, and an upgrade test that checks the front end prints the same as 1.5.0
* Tested with WordPress 7.1 and WooCommerce 11.3


= 1.5.0 =
* New: Embed videos from PeerTube, Bunny Stream, Wistia and Loom. Paste the video link like any other embed
* Security: PeerTube videos can come from any domain, so their player runs in a sandbox that cannot submit forms or send visitors to another page
* Improvement: Self hosted videos now ask the browser to load only their size, duration and first frame until they play. Chrome and Firefox already did this, Safari loaded the whole file. Autoplay videos load as before. Use the rsfv_video_preload filter to change this
* Improvement: Redesigned the PRO upgrade box in the Settings and Video Studio sidebars, with links straight to checkout
* Improvement: Removed the Delta card from the Settings and Video Studio sidebars
* Fix: Loop now works for YouTube videos
* Fix: Unlisted Vimeo videos no longer show "Sorry, this video does not exist"

= 1.2.0 =
* Improvement: Removed the review card from the sidebar
* Security: Updated the Freemius SDK to 2.13.5
* Security: Users without the unfiltered_html capability can no longer save iframes in post content. Sites where those users already have iframes in posts keep them on save, without the style and allow attributes. Use the rsfv_allow_iframes_on_content_save filter to change this
* Security: Featured videos of password protected posts stay hidden until the password is entered. Use the rsfv_show_video_on_protected_post filter to show them
* Security: Users can only attach videos and posters from the Media Library that they are allowed to use
* Security: Video Studio and Bulk Import respect multisite upload limits
* Security: Bulk Import no longer saves remote files past the upload limit
* Security: Escaped output in the Flatsome and CIX gallery templates. CIX gallery lightbox captions no longer keep inline HTML
* Security: Featured Video block preview no longer shows titles of private post types to users who cannot edit them
* Security: Stronger analytics rate limit. Sites behind a proxy or CDN can pass the visitor address with the rsfv_analytics_client_ip filter
* Fix: On pages with several products, a product could show the video of an external product listed before it
* Fix: The Skip logged-in editors analytics setting now works. Your own visits no longer add to the counts
* Fix: Deleting the plugin on multisite now removes analytics data from every site
* Fix: Deleting a site on multisite now also removes its analytics tables
* Fix: Possible fatal errors from invalid analytics report dates, and from malformed Elementor and sticky video settings
* Fix: Possible fatal errors in the Astra Pro and Flatsome gallery templates when there is no product, or when the Astra Pro gallery loads more than once on a page
* Fix: Settings pages no longer run off the side of the screen on phones, tablets and small laptops. The sidebar now sits below the settings on these screens

= 1.1.0 =
* New: Featured Video block for the block editor and Site Editor. Shows the featured video of the entry it is in, including inside Query Loops and templates, or of any other post you pick
* New: Per block player settings: controls, autoplay, loop, mute, picture in picture, download and autoplay on hover, plus a featured image fallback and alignment, margin, border radius and shadow
* New: [rsfv] and [rsfv_by_postid] accept controls, autoplay, loop, mute, pip, download and hover attributes
* New: Analytics count block views and plays as Block
* Improvement: Requires WordPress 6.3 or newer
* Fix: [rsfv_by_postid] no longer shows the video of draft, private or password protected posts to people who cannot see them
* Fix: Featured video of one post no longer shows in the featured image of a different post that a theme or plugin lists on the same page

= 1.0.0 =
* New: Video Studio. Auto generate featured videos from templates inside WordPress. It fills itself from the post or WooCommerce product, is made in your browser and is saved to your Media Library with a poster image
* New: 7 templates: Text reveal, Image slideshow, Product card, Quote, News headline, Testimonial and Kinetic type, with live thumbnails of your entry in each
* New: 16:9 in 720p or 1080p, and 1:1 square. Videos are kept under your site's upload limit
* New: Video Studio page under Video Tools. Pick an entry and Auto Generate Video in one step or Make in Studio, or show only entries without a video
* New: Auto Generate Video and Edit in Video Studio in Video Tools > Manage Featured Videos
* New: The Featured Video box tells you when a post changed after its video was made
* Improvement: License is now GPLv2 or later
* Fix: Saving an edit screen that was opened earlier no longer puts back an old video after the video was changed in Video Studio, Video Tools or another tab
* Fix: Video Tools now shows videos saved before a video source was stored, as the site already plays them
* Improvement: 9:16 listed in the aspect ratio setting
* Improvement: The Sticky Video link field lists the supported video sites
* Improvement: Video Studio turns itself off on WordPress older than 6.2 instead of loading blank screens
* Fix: A fatal error with the Codeixer product gallery when no product was loaded, and a PHP warning with Woostify

= 0.90.0 =
* New: Bulk upload tab in Video Tools for video files, embed links, and CSV or TXT import
* New: Analytics report in Video Tools, with views and plays for the last 14 days
* New: Analytics settings tab. Longer retention is a Pro option
* Improvement: Existing videos, settings, and player URLs are left unchanged on update
* Improvement: Admin labels now say Sticky Video instead of Floating Video
* Improvement: Settings Version Control tab renamed to Rollbacks
* Improvement: Help tab and PRO upgrade copy in admin
* Improvement: Refresh WordPress.org banners and icons
* Improvement: Uninstall removes analytics tables and scheduled cleanup

= 0.85.0 =
* Fix: Rollback version GET parameter sanitization
* Fix: Escaping and sanitization in video metabox and settings admin views
* Fix: Embed URL validation and restrict to Youtube, Vimeo and Dailymotion across metabox, shortcode, WooCommerce, and floating video
* Fix: Permission checks at settings save, theme compatibility AJAX, and Tools REST API
* Fix: Tools page Important Note card button layout and spacing
* Improvement: Remove Jetix Store Toolkit sidebar promo card
* Improvement: Update Freemius SDK
* Improvement: Other minor changes

= 0.84.0 =
* Improvement: Add Lodestar theme engine promo
* Improvement: Update Freemius SDK
* Improvement: Other minor changes

= 0.83.0 =
* New: Added Woostify Theme Compatibility engine
* Improvement: Update languages file
* Improvement: Other minor changes

= 0.82.0 =
* New: Added Divi (Free) Theme compatibility engine
* Fix: Divi Compatibility settings missing in some cases
* Improvement: Show PROMO theme engines conditionally
* Improvement: Other minor changes

= 0.81.0 =
* Fix: Autoplay on hover issue with embedded videos and url params
* Improvement: Make autoplay on hover css selectors extensible
* Improvement: Make floating video layouts extensible
* Improvement: Update languages file
* Improvement: Other minor changes

= 0.80.0 =
* New: Floating Video Elements - Display floating videos conditionally on any page or sitewide
* New: Elementor widget for Really Simple Featured Video
* Improvement: Other minor changes

= 0.72.0 =
* Fix: Video Status now correctly reflects selected source type
* Improvement: Post Type and Per Page filters now persist across sessions
* Improvement: Add Featured Video Management panel links throughout the Plugin
* Improvement: Other minor changes

= 0.70.0 =
* New: Added Tools page with Manage Featured Videos feature
* New: Video preview, poster, and thumbnail management from one place
* New: Search functionality with instant search for posts
* New: Deep linking support for Tools page tabs via URL hash
* New: Extensibility system with filters and actions for developers
* Improvement: Hide admin notices on Tools page for cleaner UI
* Improvement: Update translation files
* Improvement: Other minor changes

= 0.58.0 =
* Fix: Flatsome theme support for when no Woo gallery images
* Improvement: Update translation files
* Improvement: Other minor changes

= 0.57.5 =
* New: Adds Flatsome Theme's Product Vertical Layout support
* Improvement: Update translation files
* Improvement: Other minor changes

= 0.57.0 =
* New: Adds Youtube Shorts Video support
* Improvement: Update translation files
* Improvement: Other minor changes

= 0.56.2 =
* New: Added New settings PROMO page
* Improvement: Update settings components and styles
* Improvement: Update translation files
* Improvement: Other minor changes

= 0.56.0 =
* New: Re-written Rollback feature
* Fix: Early translation calls throwing warnings
* Improvement: Hide submit button at version control tab
* Improvement: Removed old plugin settings menu for good
* Improvement: Hide all notices and other things at plugin settings page
* Improvement: Remove dormant/unused code
* Improvement: Other minor changes

= 0.55.0 =
* New: Added Download control toggle for Self-hosted videos
* Fix: Self-hosted videos Picture-in-Picture control toggle not working as expected
* Improvement: Theme compatibility engine status auto-refresh at settings
* Improvement: Use one self-hosted video controls getter for the whole plugin
* Improvement: Rename option labels for better discovery at settings
* Improvement: Autoplay on hover out of beta
* Improvement: Updated promo form at settings sidebar
* Improvement: Removed Get Pro tab from settings
* Improvement: Other minor changes

= 0.54.0 =
- New: Brand update
- Fix: Keep old Freemius files to avoid fatal errors on update
- Improvement: Update Freemius SDK
- Improvement: Load Freemius SDK via Composer
- Improvement: Other minor changes

= 0.53.0 =
- New: Added Electro theme support engine
- Improvement: Update translation files
- Improvement: Other minor changes

= 0.52.0 =
- New: Add external video url support for External products
- New: Add external video url support for External products toggle at settings
- Improvement: Update translation files
- Improvement: Other minor changes

= 0.51.0 =
- Fix: Autoplay on Hover not working for Youtube Embeds on Multisite Subdirectory
- Fix: Autoplay on Hover script not taking in Video type toggles
- Improvement: Logo size at settings
- Improvement: Update translation files
- Improvement: Other minor changes

= 0.50.0 =
- New: Video Autoplay on Hover feature
- New: Add New Menu structure and redirect for old menu
- New: Add Plugin Rollbacks feature
- New: Add Version Control settings tab for Rollbacks
- New: Add Video poster support for self-hosted video
- Improvement: Update old logo at settings
- Improvement: Hide submenus under settings page sidebar menu
- Improvement: Update Freemius SDK
- Improvement: Updated translation files
- Improvement: Other minor changes

= 0.32.0 =
- Improvement: Minor bug fixes

= 0.31.0 =
- Fix: Hotfix remove unused function call

= 0.30.0 =
- New: Added support for Bricks builder
- Improvement: Updated translation files
- Improvement: Other minor changes

= 0.29.0 =
- New: Registers a WP Script localize handler class
- Improvement: Update CIX Woo Product Gallery slider overrides
- Improvement: Other minor changes

= 0.28.0 =
- Hotfix: Last release didn't bump the primary plugin version

= 0.27.0 =
- New: Added support for Ollie and respective theme compatibility engine
- Improvement: Updated translation files
- Improvement: Other minor changes

= 0.26.0 =
- New: Added support for Savoy and respective theme compatibility engine
- Fix: In The7 theme getting Video flipped with alt image on hover at Woo Shop
- Improvement: Updated translation files
- Improvement: Other minor changes

= 0.25.0 =
- New: Added support for The7 and respective theme compatibility engine
- Fix: Flatsome theme compatibility issues at Woo Single Product Gallery
- Improvement: Updated translation files
- Improvement: Other minor changes

= 0.24.0 =
- Fix: Incorrect Controls toggle output at WooCommerce videos
- Improvement: Updated translation files

= 0.23.0 =
- New: Flatsome theme compatibility engine
- Improvement: Child themes causing Parent themes to get ignored via Theme Compatibility engine selector
- Improvement: Improved Twenty-Twenty Five theme compatibility
- Improvement: Other minor changes

= 0.22.0 =
- New: Setting to toggle videos at Blog single posts
- Fix: Setting to toggle videos at Blog archives
- Improvement: Other minor changes

= 0.21.0 =
- Improvement: Update Freemius to latest version
- Improvement: Other minor changes

= 0.20.0 =
- New: Add support for Twenty-Twenty Five theme
- Improvement: Other minor changes
- Improvement: Updated translation files

= 0.17.0 =
- New: Add support for Lay theme
- Improvement: Update Freemius SDK to v2.9.0
- Improvement: Other minor changes

= 0.16.0 =
- New: Add support for Hestia, Neve, Go, Kadence, Astra, GeneratePress and Storefront themes
- New: Add select2 and use at Theme compatibility engine selector
- Fix: TPProductImageFlipper products loop not working right with Video toggles
- Fix: Incorrect theme slug variable at Theme Provider
- Improvement: Add video shortcode wrapper class
- Improvement: Other minor changes
- Improvement: Updated translation files

= 0.15.0 =
- New: Add Support for Product Image Flipper by TP Plugins
- New: Add support for Product Gallery Slider plugin by Codeixer
- New: Help Tab at Settings page
- New: Shows Theme Engines from Pro plugin for Promo
- Fix: Filter for wp_kses overriding existing allowed_html tags
- Improvement: Improve plugin provider for function based loading
- Improvement: Improved settings page
- Improvement: Redirect to settings page on first install
- Improvement: Other minor changes
- Improvement: Updated translation files

= 0.14.0 =
- New: Divi compatibility settings tab
- New: Plugin Banner and logo
- Fix: FSE Blocks at WooCommerce Shop and Archive pages not working right
- Improvement: Renamed WooCommerce default gallery video thumbnail filter
- Improvement: Update Freemius SDK to v2.7.4
- Improvement: Other minor changes
- Improvement: Updated translation files

= 0.12.0 =
- New: Elementor compatibility settings tab
- New: WooCommerce Product CPT support enabled by default
- Improvement: New and improved Settings Page UI
- Improvement: Other minor changes
- Improvement: Updated translation files

= 0.11.0 =
- Fix: Elementor template header logo getting replaced in some cases
- Improvement: Other minor changes
- Improvement: Update Freemius SDK to v2.7.2
- Improvement: Updated translation files

= 0.10.0 =
- New: Global settings tab for options that apply sitewide
- New: Add `rsfv_allowed_html` filter at allowed html array for easy mods
- Improvement: Restructure plugin and theme providers
- Improvement: Other minor changes
- Improvement: Compatibility with WordPress v6.5.x
- Improvement: Update Freemius SDK to v2.7.0
- Improvement: Updated translation files

= 0.9.0 =
- New: WooCommerce settings now migrated to its own tab
- New: Promo settings for supporting active development
- Improvement: Updated translation files
- Improvement: Other minor changes

= 0.8.6 =
- New: Support for Elementor and Elementor Pro Posts/archive widgets
- New: Override wp_kses_post allowed html array for videos
- Fix: Shortcode output markup for spacing between attributes
- Improvement: Updated translation files

= 0.8.5 =
- New: Support for Salient Theme WPBakery Builder with Post Loop Builder element
- New: Hide all plugin notices from Settings page
- Fix: Hide WooCommerce product page placeholder thumbnail when with featured video only
- Improvement: Default featured video markup getters
- Improvement: Updated translation files

= 0.8.4 =
- New: Support for Astra Pro WooCommerce module with Vertical and Horizontal product galleries
- New: Featured video checkers and getters
- Improvement: Featured video display checks
- Improvement: Major code changes

= 0.8.2 - January 21, 2023 =
- New: RSFV Pro announcement at sidebar
- Improvement: Minor code changes

= 0.8.1 - December 16, 2023 =
- New: Support for Pro add on
- Fix: Warning at reading $product
- Fix: Warning at reading post_type
- Fix: Empty $url variable warnings
- Improvement: Improve supported CPT options
- Improvements: Improved markup handlers
- Improvement: Minor code changes

= 0.8.0 - December 14, 2023 =
- New: Add TwentyTwenty Four Theme support
- New: Support for PHP 8.1
- New: Bumped min required WordPress version to v6.0
- Fix: Settings checkbox not being respected when saved
- Fix: Duplicate thumbnails being shown at Woo product single pages
- Fix: Embed URLs not being shown when directly copy/pasted
- Fix: Core themes support
- Improvement: Update Freemius SDK to v2.6.1
- Improvement: Minor code changes
- Improvement: Compatibility with WordPress v6.4.x

= 0.7.2 - August 01, 2023 =
- Improvement: Update Freemius SDK to v2.5.10

= 0.7.1 - June 20, 2023 =
- Fix: Default self hosted video controls
- Fix: WooCommerce placeholder images appearing below featured video
- Improvements: Other minor code improvements

= 0.7.0 - May 22, 2023 =
- New: Custom post types support (Available via settings)
- Fix: Default video playback controls
- Fix: Default Theme Compatibility engine throwing error at frontend
- Improvement: Update Freemius SDK to v2.5.8
- Improvements: Code improvements

= 0.6.0 - April 23, 2023 =
- New: Theme Compatibility Engine and controls at settings
- New: Integrations and controls at settings
- New: WooCommerce shop archives now supported
- New: Directly copy and paste Youtube, Vimeo and Dailymotion video urls at embeds
- Fix: Video autoplay in iOS devices
- Fix: Settings page throwing error in some cases
- Fix: Other minor fixes
- Fix: Missing textdomain in strings
- Improvement: Update Freemius SDK to v2.5.6
- Improvement: Remove settings sidebar
- Improvement: Core FSE themes support and fallback for classic themes
- Improvement: Compatibility with WordPress v6.2.x

= 0.5.5 - July 15, 2022 =
- Compatibility up to WordPress 6.0.1
- Minor code improvements
- Update settings sidebar

= 0.5.4 - June 18, 2022 =
- Fix styling issue at edit screen
- Update translation .pot file

= 0.5.3 - June 18, 2022 =
- Fix shortcode issues
- Improve security issues as per WPCS standards
- other code improvements

= 0.5.2 - June 16, 2022 =
- Update Freemius version to v2.5.0rc-2 for security issue
- Improve code as per WordPress Coding Standards
- Fix metabox not showing as per Enabled CPT types at settings
- Other code improvements

= 0.5.1 - June 13, 2021 =
- Fix missing updater file

= 0.5.0 - June 12, 2021 =
- Adds Youtube, Dailymotion & Vimeo support
- Update settings page
- Other code improvements

= 0.0.3 - January 11, 2021 =
- Add option for Video controls, loop, mute & picture-in-picture at Settings
- Added Freemius for better customer feedback & support
- Other minor improvements

= 0.0.2 - September 15, 2020 =
- Fix array_keys throwing error when post_types option empty
- Add Settings action link at plugins page

= 0.0.1 - September 13, 2020 =
- Initial release