=== QuillBridge Companion ===
Contributors: trakin
Tags: editor, macos, gutenberg, desktop-client, writing
Requires at least: 5.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds Edit in QuillPress admin shortcuts and 1-click sign-in support for the native QuillPress macOS writing studio.

== Description ==

**QuillBridge Companion** connects your WordPress site directly to [QuillPress](https://github.com/arunpd/quillpress), a fast 3.7 MB native Swift macOS writing studio built by Arun Prabhudesai (WPOid) for bloggers and editorial teams.

QuillPress works out of the box with any WordPress 5.6+ site via the standard REST API, and installing QuillBridge Companion makes daily publishing even faster:

* **Edit in QuillPress Admin Bar Shortcut:** Jump straight from any singular post, page, or WordPress editor screen into the native macOS studio, or start a new story from anywhere in wp-admin.
* **Posts & Pages Row Actions:** One-click "Edit in QuillPress" hover links inside your Posts and Pages list tables.
* **1-Click Browser Connect (Settings -> QuillBridge):** Launch WordPress's built-in Application Passwords approval flow (`authorize-application.php`) and return automatically via `quillpress://wp-callback`.
* **Optional Scoped Direct Sign-In (`quillpress/v1/login`):** HTTPS-only, rate-limited REST endpoint that verifies `edit_posts` and `create_app_password` permissions before issuing a scoped Application Password without storing your main password inside the desktop app.

No external tracking, telemetry, or third-party cloud service is used by this plugin. Credentials remain strictly between your WordPress site and your local macOS Keychain.

== Installation ==

1. Upload the `quillbridge-companion` folder to `/wp-content/plugins/` or install directly from Plugins -> Add New.
2. Activate **QuillBridge Companion** through the Plugins menu in WordPress.
3. Open **Settings -> QuillBridge** to verify HTTPS / Application Passwords status and connect your blog in 1 click.
4. Download the free MIT open-source macOS app from [GitHub](https://github.com/arunpd/quillpress) or install via Homebrew: `brew install --cask arunpd/tap/quillpress`.

== Frequently Asked Questions ==

= Is QuillPress free? =

Yes. QuillPress Core is free and MIT open-source on [GitHub](https://github.com/arunpd/quillpress), including the distraction-free WYSIWYG editor, 14+ Gutenberg editorial blocks, WordPress Media Library picker, 13-point SEO/AEO/GEO pre-flight checklist, 60-word summary toggle, and BYOK/local Ollama AI support. An optional one-time commercial Pro build is available at [wpoid.com/quillpress-pro](https://wpoid.com/quillpress-pro/).

= Does this plugin send any data to external servers? =

No. QuillBridge Companion communicates strictly between your WordPress admin browser session and the QuillPress app installed on your Mac.

= Can I disable the direct login REST endpoint or Admin Bar shortcuts? =

Yes. Administrators can toggle Admin Bar shortcuts, Post/Page row actions, and direct `/wp-json/quillpress/v1/login` access individually under **Settings -> QuillBridge**.

== Changelog ==

= 1.0.1 =
* Renamed plugin and slug to QuillBridge Companion (`quillbridge-companion`).
* Added explicit `create_app_password` user capability check on `/wp-json/quillpress/v1/login`.
* Updated contributor metadata to match WordPress.org account `trakin`.

= 1.0.0 =
* Initial release.
* Added "Edit in QuillPress" and "New Story in QuillPress" WordPress Admin Bar shortcuts.
* Added "Edit in QuillPress" row actions on Posts and Pages screens.
* Added Settings connection diagnostics, 1-click Application Password authorization button, and options page.
* Added `quillpress/v1/status` and HTTPS-only, rate-limited `quillpress/v1/login` REST endpoints.
