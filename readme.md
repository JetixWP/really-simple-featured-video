
![](https://img.shields.io/wordpress/plugin/wp-version/really-simple-featured-video)
[![WordPress](https://img.shields.io/wordpress/v/really-simple-featured-video.svg?style=flat)]()
[![WordPress plugin](https://img.shields.io/wordpress/plugin/v/really-simple-featured-video.svg?style=flat)](https://wordpress.org/plugins/really-simple-featured-video/)
[![WordPress plugin](https://img.shields.io/wordpress/plugin/dt/really-simple-featured-video.svg?style=flat)](https://wordpress.org/plugins/really-simple-featured-video/) [![Installs](https://img.shields.io/wordpress/plugin/installs/really-simple-featured-video.svg)](https://wordpress.org/plugins/really-simple-featured-video/) [![License](https://img.shields.io/badge/license-GPL--2.0%2B-red.svg)](https://github.com/lushkant/really-simple-featured-video/blob/master/license.txt)

# Featured Video & Product Video for WooCommerce, Posts & Pages (RSFV)

Add featured video & product video to WooCommerce product gallery, posts & pages. Embed videos to WooCommerce product video gallery, posts & pages.

## Description
Show a video where your product image or featured image goes. Really Simple Featured Video adds a video to the WooCommerce product gallery and shop pages, and a featured video to posts, pages and custom post types. It is free, works with most themes, and needs no outside service.

Add a video from your Media Library (MP4 and other files your site accepts), or paste a link from YouTube (including Shorts), Vimeo (including unlisted links), Dailymotion, PeerTube, Bunny Stream, Wistia or Loom. No video yet? **Video Studio** makes one from your product or post, right in your browser.

[Take a better look at Really Simple Featured Video](https://jetixwp.com/plugins/really-simple-featured-video/?utm_source=wporg&utm_medium=referral&utm_campaign=readme)

### How to add a video as the main product image in WooCommerce
1. Install and activate the plugin. Products are turned on by default when WooCommerce is active.
2. Edit a product. In the sidebar, below the Product image and Product gallery boxes, you'll find a **Featured Video** box.
3. Upload or pick a video from your Media Library, or paste a video link. You can also set a poster image for self-hosted videos.
4. Update the product.

The video now shows as the first slide of the product gallery, and your product image and gallery images stay after it. RSFV PRO can show it second or last instead; see the next section. On the Shop and category pages, the video shows in place of the product image. To keep images there, turn off **Show videos at Shop/Category pages** under JetixWP > Featured Video > WooCommerce.

To add videos to many products at once, open JetixWP > Video Tools and use **Bulk upload**: add rows by hand, or import a CSV or TXT file.

### Video as the second gallery image
In the free plugin the video is the first slide of the product gallery, and your product images follow it. To show your main product image first and the video second or last, use the **Featured Video Order** setting in RSFV PRO, under JetixWP > Featured Video > WooCommerce.

### Featured video instead of featured image
Posts are turned on by default. To use featured videos on pages or custom post types, turn them on under JetixWP > Featured Video > General > Enable Post Types Support. Any post type that supports featured images can be turned on.

Then edit a post, set a video in the **Featured Video** box, and update. The video shows where your theme shows the featured image: on the single post, and on blog, category and tag archives. You can turn each of these on or off under JetixWP > Featured Video > Global.

Want the video somewhere else? Use the **Featured Video block** in the block editor or the Site Editor, including inside templates and Query Loops, or the `[rsfv]` shortcode.

### Vertical, square or widescreen video
Pick the shape of your featured videos and product videos under JetixWP > Featured Video > Global > **Video Aspect Ratio**: 16:9 widescreen, 9:16 vertical for YouTube Shorts, Reels and phone videos, 1:1 square, 4:3 or 3:2. It applies sitewide. **Natural** lets self-hosted videos keep their own shape on product pages and posts; embedded videos and Shop cards stay 16:9. On sites that update, the setting starts at **Default (16:9)**, the box RSFV has always used, so nothing changes until you pick something else. New sites from 2.1.0 start at **Natural**. A custom ratio, such as 21/9, is part of RSFV PRO.

### Fast, privacy-friendly video embeds

YouTube, Vimeo and other video players are heavy. With **click-to-load**, RSFV shows the video's poster and a play button, and loads the player only when someone clicks. The space for the video is kept, so the page doesn't jump. It's on for new sites. On existing sites, turn it on under JetixWP > Featured Video > Global > **Click to load embedded videos**.

If you use a consent plugin that supports the WP Consent API, embedded videos wait for marketing consent. Visitors see a **Load video** button; clicking it loads that one video. Self-hosted videos play as usual. It's on for new sites. On existing sites, turn it on under JetixWP > Featured Video > Global > **Wait for cookie consent**.

### Video schema for Google

RSFV adds VideoObject structured data for the featured video on single posts, pages and products: title, description, thumbnail, upload date and the video or embed address, plus the length when the video site provides it. If Yoast Video SEO or Rank Math PRO already outputs video schema, RSFV leaves it to them. You can turn it off under JetixWP > Featured Video > Global.

To set the title and description yourself, use **Video details for search** in the Featured Video box. Leave them empty to use the video's own title and the short description or excerpt. On WordPress 7.0 or newer, with an AI provider connected under Settings > Connectors, **Write video details** drafts both for you to check and keep.

Structured data helps search engines understand the video. It doesn't guarantee a video result: Google may not show product-page videos when the video isn't the main content of the page.

### Moving from Featured Video Plus?

Featured Video Plus was closed on WordPress.org. RSFV can import its videos: open JetixWP > Video Tools > **Import from Featured Video Plus**, check the list of what will be imported, then import. Posts that already have an RSFV video are skipped, and imported videos are marked so the import can be undone. Featured Video Plus's own data is left as it is.

### Works with my theme?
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

### Features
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

### Video Studio
Video Studio auto generates short featured videos from templates, without any outside service. Open it from the Featured Video box on any post, page or product, or from the Video Studio page (under Video Tools): pick the post type and the entry, then make its video.

* 7 templates: Text reveal, Image slideshow, Product card, Quote, News headline, Testimonial and Kinetic type
* Fills itself from the post or WooCommerce product: title, price, sale price, photos and category
* Live preview, then Make video. The video is made in your browser and saved as the post's featured video with a poster image
* 16:9 in 720p or 1080p, or 1:1 square. The file is kept under your site's upload limit
* The box tells you when the post changed after the video was made, so you can make it again
* In Video Tools > Manage Featured Videos, entries without a video get an Auto Generate Video button: pick a template and it makes the video in one step

Making a video needs Chrome, Edge or Firefox on a secure (HTTPS) connection. Safari can preview templates but can't make the video yet. Keep the tab open while the video is being made.

### How to use the Featured Video block
Add the **Featured Video** block from the Media category in the block editor or the Site Editor. It is never added for you: nothing on your site changes until you place the block yourself.

* **This entry** shows the featured video of the post, page or product the block is placed in. Place it in a single template, a Query Loop, or the content of a post, and it follows the entry it is in.
* **Another post** shows the featured video of any post, page or product you pick. Search for a post that has a featured video and choose it.
* **Player** settings follow your global settings, and each one can be turned on or off for that block: controls, autoplay, loop, mute, picture in picture and download.
* **Autoplay on hover** follows the global setting and can be turned on or off per block.
* **When there is no video** the block can show nothing, or the featured image.
* Alignment, margin, border radius and shadow are available under the block's style settings.

The video of a draft, private or password protected post is only shown to people who can see that post. Featured video has to be turned on for the post type in the plugin settings.

### How to use shortcodes
`[rsfv]` shows the featured video of the current post anywhere in that post.

`[rsfv_by_postid]` shows the featured video of any post. Pass a valid post ID, e.g. `[rsfv_by_postid post_id="281"]`.

Both accept these optional attributes to change the player for that shortcode only: controls, autoplay, loop, mute, pip, download (1 or 0) and hover (on or off). e.g. `[rsfv autoplay="1" mute="1" hover="off"]`

Send feedback or a feature request at [github.com/JetixWP/really-simple-featured-video](https://github.com/JetixWP/really-simple-featured-video) or in the support forum here.

### RSFV PRO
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

## Meet Delta, from the JetixWP team
[Delta](https://deltatheme.com/?utm_medium=wp.org&utm_source=wordpressorg&utm_campaign=readme&utm_content=description) is our latest product: an agent-first WordPress theme with built-in MCP. Describe the site you want and your AI agent builds and maintains it in clean HTML and CSS, with no page builder involved.

* Works with Claude, ChatGPT, Cursor and any MCP client
* Clean HTML and CSS output, no builder markup
* Templates for every part of your site
* Keep writing posts in the block editor
* Bring your own AI, no AI fee from Delta

Delta is in early development and available with a Founder’s Lifetime License: one payment, lifetime updates and support, and a 30-day refund guarantee. Every Founder’s License helps us build Delta, the next big thing for AI in WordPress.

Delta replaces your current theme, so it is best for a new site or a planned rebuild. It is a separate product and is not required to use Really Simple Featured Video.

## Frequently Asked Questions
### I installed it and nothing happened. What do I check?
The plugin doesn't add videos by itself. Go through these in order:

If you're logged in, open a post or product that has a video and look at the admin bar. A **Featured video not shown** note there names the theme engine in use and links to these steps.

1. **Set a video.** Edit a product or post and find the **Featured Video** box in the sidebar. If you can't see it, open the editor's Preferences (block editor) or Screen Options (classic editor) and turn the panel on.
2. **Turn on the post type.** Posts are on by default, and Products too when WooCommerce is active. For pages and custom post types, go to JetixWP > Featured Video > General > Enable Post Types Support.
3. **Check where it should show.** Blog, category and tag archives and single posts are toggled under JetixWP > Featured Video > Global. Shop and category pages for products are toggled under the WooCommerce tab.
4. **Check the theme engine.** Under JetixWP > Featured Video > General > Theme Compatibility Engine, try **Auto** or pick your theme from the list. A PRO engine selected in the free plugin falls back to the Default engine.
5. **Clear caches.** Empty your page cache, CDN cache, and any optimization plugin that delays scripts or lazy-loads iframes, then reload the page.
6. **Place it yourself.** Add the Featured Video block or the `[rsfv]` shortcode where you want the video.

Still nothing? Open a thread in the support forum with your theme and version, any page builder, the WordPress, WooCommerce and plugin versions, and a link to a public page that should show a video. Please don't post passwords or login details.

### My theme doesn't show the video. What can I do?
First set the Theme Compatibility Engine to your theme or to Auto (JetixWP > Featured Video > General). If your theme isn't listed, the Default engine follows standard WordPress and WooCommerce rules, and some themes build their image areas differently.

You can still show the video:
* **Block themes and the Site Editor:** add the **Featured Video** block to your single or archive template, or inside a Query Loop.
* **Any theme:** put `[rsfv]` in the post or product content, or `[rsfv_by_postid post_id="123"]` anywhere.
* **Elementor and Bricks:** use the plugin's Featured Video widget or element.

Then tell us your theme in the support forum, so we can look at adding an engine for it.

### What is "Featured video not shown" in my admin bar?
RSFV checks, in your browser after the page loads, whether the featured video of the post you're viewing is on the page. If it isn't, you see this note. Only users who can edit that post see it; visitors don't, and nothing is sent anywhere. The note shows your theme and the theme engine in use, and links to the steps that fix it: try another engine, check the post type and display settings, clear caches, or place the video with the Featured Video block or `[rsfv]`.

One other note can show in the same place: **Featured video off for** a post type means the post has a video, but that post type is off under JetixWP > Featured Video > General > Enable Post Types Support.

### Which themes and page builders are supported?
Free engines: Twenty Twenty to Twenty Twenty-Five, Storefront, Astra, Kadence, GeneratePress, Neve, Hestia, Go, Ollie, Flatsome, Divi, The7, Savoy, Electro and Woostify.

Builders and plugins: the Featured Video block, Elementor and Elementor Pro, Bricks, Astra Pro WooCommerce module, Salient's WPBakery Post Loop Builder, Product Gallery Slider by Codeixer, and Product Image Flipper by TP Plugins.

RSFV PRO adds Avada, OceanWP, Jupiter X, Uncode, Divi Builder, Konte, Lay, Bravada, Lodestar, Wellco and Avanam. Other themes use the Default engine, which works with themes that show featured images the standard WordPress way.

### Why doesn't my video autoplay on iPhone or iPad?
Safari on iPhone and iPad only autoplays videos that are muted. To autoplay there, open JetixWP > Featured Video > Controls and turn on both **Autoplay** and **Mute sound**, for self-hosted videos, embeds, or both. The plugin already tells the browser to play the video inline on the page, not full screen.

Also note:
* Low Power Mode on an iPhone can stop autoplay. That is an iOS setting, not the plugin.
* Autoplay on hover needs a mouse, so on phones the video waits for a tap.
* Some video sites decide autoplay themselves. Loom always shows its own controls.

### Can I use a vertical (9:16) or square video?
Yes. Under JetixWP > Featured Video > Global > Video Aspect Ratio, pick 9:16 for vertical videos such as YouTube Shorts or phone videos, or 1:1 for square. The setting applies to all featured videos and product videos. If your self-hosted videos come in different shapes, pick Natural and each one keeps its own. A custom ratio is part of RSFV PRO.

### What happens when a shopper picks a variation?
The gallery shows that variation's image, and the video stays in its own slide, so shoppers can still play it.

### Can I show the video second in the product gallery, after the main image?
In the free plugin the video is the first slide and your product images follow it. The Featured Video Order setting in RSFV PRO puts it first, second or last.

### Does the video replace my product images?
No. On the single product page the video is added as the first slide, and your product image and gallery images stay after it. On Shop and category pages the video shows in place of the product image. You can turn that off under JetixWP > Featured Video > WooCommerce.

### Will a video slow down my shop?
Self-hosted videos load only their size, duration and first frame until someone plays them, unless autoplay is on. Embedded videos load the player of the video site (YouTube, Vimeo and others), unless click-to-load is on: then only a poster loads until someone clicks. On busy archive pages, you can turn off videos for Shop/Category pages or blog archives in the settings.

### Why does my video show a play button before it loads?
That's click-to-load: the video site's player loads only when someone clicks, which keeps your pages fast. To load players right away, turn it off under JetixWP > Featured Video > Global > Click to load embedded videos. Videos set to autoplay or autoplay on hover still load right away.

### Does RSFV work with cookie consent plugins?
Yes, with consent plugins that support the WP Consent API. On sites that update from an earlier version, turn it on under Global > Wait for cookie consent. Embedded videos wait for marketing consent, and visitors can load a single video with the Load video button. Self-hosted videos don't need consent because they're served from your own site. Without a consent plugin that asks for consent, videos load as usual.

### Will my product videos show in Google?
RSFV adds the video schema Google reads. Whether Google shows a video result is up to Google, and it often skips videos on product pages.

### Does updating change how videos look on my site?
Updates keep your existing videos and settings. Version 2.0.0 makes the aspect ratio presets free, but doesn't change them: your videos keep their current shape until you pick something else. If you use RSFV PRO, your video order and aspect ratio settings carry over as they are. Version 2.1.0 adds click-to-load and consent mode, which stay off on sites that update until you turn them on. If something looks different after an update, you can go back to an earlier version under JetixWP > Featured Video > Rollbacks and tell us in the forum.

### Which video sites can I embed from?
YouTube (including Shorts), Vimeo (including unlisted links), Dailymotion, PeerTube (any instance), Bunny Stream, Wistia and Loom. Paste the link you copy from the video page or its share button. Autoplay, loop, mute and controls follow your settings where the site supports them. Loom always shows its own controls. Autoplay on hover works with self hosted videos and YouTube, Vimeo and Dailymotion embeds.

### Can I upload many videos at once?
Yes. Open Video Tools and use the Bulk upload tab. You can add files or embed links by hand, or import a CSV or TXT file. Each row needs a post. A row without a post is discarded, and its file is not uploaded.

### Can AI agents manage featured videos?
Yes, on WordPress 6.9 or newer. RSFV adds five abilities to the WordPress Abilities API, so AI tools connected to your site can:

* get the featured video of a post or product
* list posts and products that have no featured video, from the post types you turned on
* set a video: one from your Media Library, or an https link from YouTube, Vimeo, Dailymotion, Bunny Stream, PeerTube, Loom or Wistia
* remove a video (the file stays in your Media Library)
* check why a video doesn't show

Getting and setting a video also covers the Title and Description under Video details for search.

AI tools reach them through the WordPress MCP Adapter plugin, which you install separately, or through WordPress's REST API and AI client. RSFV doesn't include an MCP server. Each call runs as the WordPress user the tool signs in as, with the same rights as editing that post by hand, so a subscriber or another author's account is refused. The abilities can't change RSFV's settings. A link is saved as given and nothing is downloaded. On WordPress older than 6.9 nothing is added. To hide the abilities from AI tools and the REST API, return false from the `rsfv_abilities_public` filter.

### Does RSFV use AI?
Only when you ask it to. With an AI provider connected under Settings > Connectors (WordPress 7.0 or newer), the Write video details button drafts the video title and description for search. RSFV has no AI service of its own, stores no keys and adds no cost; any cost comes from the provider you connected. Without a provider, the button doesn't show and everything else works the same.

### Is the Featured Video block added to my site automatically?
No. Updating the plugin does not change any post or template. Add the block yourself where you want it, or keep using the featured image spot, shortcodes or your builder as before.

### Do I need the block to show featured videos?
No. Featured videos still show where your theme shows the featured image. The block is for when you want to place a video somewhere else, such as a Site Editor template, a Query Loop or inside a post, or show the video of a different post.

### Can I show the featured video of another post?
Yes. Add the block, choose "Another post" and pick a post, page or product that has a featured video. The shortcode [rsfv_by_postid post_id="281"] does the same. The video is only shown to people who are allowed to see that post.

### Does Video Studio send my content to another service?
No. Templates are played and recorded into a video file by your own browser, then uploaded to your own Media Library. Nothing is sent anywhere else.

### Why can't I make a video in Safari?
Safari doesn't let a web page read back the picture Video Studio draws, so it can't record the video. You can still pick a template and preview it. Use Chrome, Edge or Firefox to make the video.

### What does Video Analytics count?
A view is a player actually on screen. A play is someone starting the video. Hover preview does not count. Counts stay in your own database. See the Privacy section.

### Is there a PRO version?
Yes, RSFV PRO is sold on our site. See the RSFV PRO section above for what it adds.

### Where can I get help?
For the free plugin, post in the support forum here. We answer in public, so the next person with the same question finds the answer too. Please never post passwords or login details.

RSFV PRO users can open a ticket from the [account page](https://jetixwp.com/account) on our site. The WordPress.org forums don't allow support for paid products.

## Privacy
Analytics stores anonymous view and play totals in your own database. It does not set a cookie, does not store IP addresses or user ids, and does not send counts to JetixWP. Free keeps 14 days of those totals. A browser tab may remember, in sessionStorage, which video was already counted during that visit.

The abilities send nothing on their own. When an AI tool you connected calls one, it gets the answer, for example a post's title and its video link or Media Library ID, the same way any app signed in to your site's REST API would. What that tool does with it is up to the tool and its terms.

Video Studio runs entirely in your browser and your site. Templates, fonts and scripts are bundled with the plugin and nothing is loaded from or sent to outside servers.

When you dismiss the PRO card in the settings, WordPress remembers it for your user account in its own screen settings (the wp-settings cookie and the user-settings user option), where it also keeps choices such as a folded admin menu. RSFV adds no option or table for it.

When click-to-load, consent mode or video schema is on and you save a post with an embedded video, RSFV asks the video site for the video's title, length and thumbnail through its public oEmbed address (YouTube, Vimeo, Dailymotion, Loom, Wistia, or the PeerTube instance; Bunny Stream has none). Your server makes this request in the background with WP-Cron, after the save or, for videos added before 2.1.0, after the first page view; visitors' browsers are not involved. The thumbnail is saved as a file in wp-content/uploads/rsfv-posters and the facts in the post's `_rsfv_meta_cache` field. Visitors' browsers load only that local copy, and nothing loads from the video site until someone plays the video.

Write video details runs only when you click it. It sends the post or product title, the product's short description or the post's excerpt, and the video's title to the AI provider connected under Settings > Connectors, through WordPress's AI client. The request also says whether it's a post or a product, gives your site's language so the draft comes back in it, and includes RSFV's fixed writing instructions. Nothing else is sent: not the main text of the post or product, and no links, user details or visitor data. That provider's terms and privacy policy apply. RSFV stores no AI keys and sends nothing to JetixWP. You see the draft first; it goes into the Title and Description fields only when you click Keep, and it's saved with the post. Nothing is sent when you open or save a post.

RSFV also stores the version it was first installed with (`rsfv_install_version`), and the Featured Video Plus import marks the posts it changed (`_rsfv_imported_from`) so it can be undone. Uninstalling RSFV deletes these, the posters folder and the cached facts. The Title and Description under Video details for search are saved in the post's `_rsfv_video_name` and `_rsfv_video_description` fields. They're text you wrote, so uninstalling keeps them.

## Credits
Video Studio uses these libraries and fonts:

* [Anime.js](https://animejs.com/) (MIT) for template animations
* [Mediabunny](https://mediabunny.dev/) (MPL-2.0) to write MP4 and WebM files
* Manrope, Ysabeau Office, Roboto Slab and Vollkorn fonts (SIL Open Font License 1.1), see assets/studio/fonts/LICENSE.txt

## Changelog

See [readme.txt](readme.txt).

## Contribution
If you have a patch, or you've stumbled upon an issue with Really Simple Featured Video plugin, you can contribute this back to the code. You can do so by creating a fork and adding a PR against it.
It is also a plus to follow Git Flow branches.

## Report bugs
If you find a 🐞 or an issue, please [create an issue](https://github.com/JetixWP/really-simple-featured-video/issues/new).
