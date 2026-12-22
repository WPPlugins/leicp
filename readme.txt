=== LeICP ===

Contributors: laobuluo
Donate link: https://www.laojiang.me/donate/
Tags: icp, china, filing, homepage, seo
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.3.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

China ICP filing helper: overlay the homepage for visitors while keeping original HTML and title for search engines.

== Description ==

LeICP is a China ICP filing helper for WordPress. It is built for the filing review period, not as a generic Coming Soon or site-wide Maintenance Mode plugin.

During ICP filing in China, site owners often need to show a filing notice on the public homepage, while still keeping the site online for admins, inner pages, and search engines. LeICP solves that specific workflow.

What makes LeICP different:

* ICP filing workflow, not Coming Soon: focused on homepage-only filing presentation rather than launching a new site or taking the whole site offline.
* Homepage only: inner pages, wp-admin, APIs, and other URLs stay available.
* SEO-safe source HTML: the original homepage HTML and `<title>` remain in the page source so crawlers can still read the real content. Visitors see a full-screen overlay; the browser tab title can be changed with `document.title` only.
* Honest visitor notice: show a clear filing notice such as "ICP filing in progress". The plugin does not fake a browser connection error or claim the site is offline.
* Admin-friendly: administrators bypass the overlay by default so you can keep working; optionally enable overlay preview for admins.

Key options:

* Enable or disable the homepage ICP overlay
* Custom notice title, content, and background color
* Show overlay to administrators (preview)
* Custom browser tab title via `document.title` (source `<title>` unchanged)

This plugin is intended for WordPress sites that need a practical ICP filing notice on the homepage. If you need a full Coming Soon funnel, countdown landing page, or whole-site maintenance lock, use a dedicated plugin for those use cases instead.

Plugin homepage: https://www.laojiang.me/leicp.html

== Installation ==

1. Upload the `leicp` folder to the `/wp-content/plugins/` directory.
2. Activate LeICP through the **Plugins** menu in WordPress.
3. Go to **Settings -> LeICP** to configure ICP filing overlay options.

== Frequently Asked Questions ==

= Is this another Coming Soon or Maintenance Mode plugin? =

No. LeICP targets the China ICP filing workflow: overlay the homepage for visitors during filing, keep other pages available, and preserve original homepage HTML and `<title>` for search engines.

= Why can't administrators see the overlay? =

By default, logged-in users with the `manage_options` capability bypass the overlay so you can maintain the site. Enable "Show overlay to administrators" to preview the filing view.

= Does the overlay block search engine crawling? =

No. The plugin does not replace the server response or add `noindex`. Original homepage HTML and `<title>` stay in the source. Visitors see the filing notice overlay, and the browser tab title can be updated with `document.title`.

= Does it close the whole website? =

No. The site stays online. Only the front page is visually overlaid with a filing notice. Other pages remain accessible.

== Changelog ==

= 1.3.1 =
* Removed the simulated "This site can't be reached" homepage view so visitors are not shown a false browser error. The homepage overlay now always shows an honest ICP filing notice.

= 1.3.0 =
* Clarified China ICP filing positioning (not Coming Soon / Maintenance Mode).
* Moved overlay CSS and JavaScript to external files and loaded them with `wp_enqueue_style` / `wp_enqueue_script`.
* Kept original homepage HTML source and `<title>` intact; updated browser tab title via `document.title`.
* Removed inline `onclick` handlers and improved Plugin Check compliance.

= 1.2.0 =
* Added option to show the overlay to administrators for previewing.

= 1.1.0 =
* Fixed checkbox saving when disabling the overlay.
* Added option sanitization callback and accessibility attributes.
* Added extension filters and actions.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.3.1 =
Removed the simulated browser error page. The homepage overlay now shows an honest ICP filing notice.
