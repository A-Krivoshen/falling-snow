=== Krivoshein Falling Snow ===
Contributors: alekseyweb
Tags: snow, christmas, winter, holiday, gutenberg
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Canvas snow with depth, wind, and a holiday schedule. One block can snow inside a single section.

== Description ==

Krivoshein Falling Snow draws snow on the site with canvas. Dots and six-point flakes can mix. Far flakes are smaller and slower. Near flakes are larger and softer. Wind can gust, flakes can sway and spin, and the whole layer stays out of the way of clicks.

A date window defaults to 1 December through 15 January and follows the site timezone. A range that starts in December and ends in January is valid. The browser checks the date again, so a page cache does not leave snow running in July.

Where it shows is up to you: the whole site, the front page, a list of pages, every page except a few, or selected post types. Phones can use a smaller amount. If the frame rate drops, the script draws fewer flakes.

Optional extras stay off until you turn them on: a snowdrift along the bottom, flakes that move away from the pointer, and a row of lights on the top edge.

By default, visitors who ask the system for less motion do not see the snow. You can change that on the Visitors tab. You can also give them a small button that remembers the choice in that browser.

The settings page has a live preview. Presets fill the effect fields. Nothing is saved until you press Save changes.

The plugin does not call other servers, load remote fonts, or add notices across the admin.

= Block and shortcode =

Put snow inside one section with the Snow in a block block, or wrap content in the shortcode:

`[krivoshein_snow]...[/krivoshein_snow]`

`density` accepts `low`, `normal`, or `high`.

= Hooks =

`krivoshein_snow_should_display` (bool `$display`, string `$context`). Context is `screen` or `block`. Return false to stop that surface.

`krivoshein_snow_config` (array `$config`, array `$settings`). Change the object sent to the browser.

`krivoshein_snow_migrated` (array `$settings`). Fires after settings are copied from version 1.3.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install the zip from the Plugins screen.
2. Activate Krivoshein Falling Snow.
3. Open Settings, Falling Snow.
4. Pick a preset or edit the fields, then save.

On a first run after version 1.3, the old on/off switch, color, and amount are copied over. You do not need to deactivate the plugin for that copy to happen.

== Frequently Asked Questions ==

= Will this slow the site down? =

The script loads only on views where snow is allowed. It uses one canvas and pauses while the tab is hidden. A block pauses when it is off screen. On a phone, the default amount is lower. If frames start to drop, the script removes flakes until the rate recovers.

= What happens when a visitor prefers reduced motion? =

By default, visitors who ask the system for less motion do not see the snow. You can change that on the Visitors tab.

= I use a caching plugin. Will snow ignore the end date? =

No. The saved page still includes the script, and the script checks the site timezone and the date window in the browser. After 15 January the canvas is not started.

= How does a visitor turn the snow off? =

Turn on the visitor button under Visitors. It sits in a corner you choose. The choice is stored in that browser only.

= Can I show snow in one section instead of the whole page? =

Yes. Add the Snow in a block block, or use the shortcode around that section.

= Does the plugin phone home? =

No. There is no tracking, no remote font, and no request to another site.

== Screenshots ==

1. Snow on a light page.
2. Snow on a dark page.
3. Settings with the live preview.
4. Presets on the Effect tab.
5. The snow block in the editor.
6. The visitor button on a narrow screen.

== Changelog ==

= 2.0.1 =
* Shortcode and block content is escaped on every return path, including when snow is off.
* Locale .po and .mo files are not in the package. WordPress loads translations.
* The description and the FAQ match the code: visitors who prefer reduced motion do not see snow by default, and the Visitors tab can change that.
* Front assets register on init, so the browser still receives the snow config when a block theme renders the page first.
* Tested up to WordPress 7.2.

= 2.0.0 =
* Rewrite. Settings moved to Settings, Falling Snow.
* Canvas dots and six-point flakes, with depth, wind, gusts, sway, and spin.
* Holiday dates, including a range that crosses 1 January, checked again in the browser.
* Optional snowdrift, pointer push, and lights. All three stay off until you enable them.
* Presets, a live preview, JSON export and import, a visitor switch, and reduced motion.
* Shortcode `[krivoshein_snow]` and the Snow in a block block.
* On the first load, the 1.3 on/off switch, color, and amount are copied into the new settings.

= 1.3 =
* Added a color setting. Snow assets load only when the effect is turned on.

= 1.2 =
* Added a README and adjusted flake timing.

= 1.1 =
* Moved the flake markup to the footer.

== Upgrade Notice ==

= 2.0.0 =
Settings move to Settings, Falling Snow. The old on/off switch, color, and amount are copied on the first load.
