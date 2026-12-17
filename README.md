# QuillBridge Companion

Official WordPress plugin companion for [QuillPress](https://github.com/arunpd/quillpress), the 3.7 MB native Swift macOS WordPress writing studio.

## What It Does

- Adds **Edit in QuillPress** and **New Story in QuillPress** shortcuts to the WordPress Admin Bar (`quillpress://open` / `quillpress://new`)
- Adds **Edit in QuillPress** hover links to Posts and Pages list tables
- Adds **Settings -> QuillBridge** diagnostics (HTTPS check, REST API endpoint, Application Passwords availability) and a 1-click browser connect button
- Exposes `GET /wp-json/quillpress/v1/status` and an HTTPS-only, transient-rate-limited `POST /wp-json/quillpress/v1/login` endpoint (enforcing `edit_posts` and `create_app_password` capabilities) that mints scoped WordPress Application Passwords

## Install

Download `quillbridge-companion.zip` from [Releases](https://github.com/arunpd/quillpress-companion/releases) and upload via **WordPress Admin -> Plugins -> Add New -> Upload Plugin**.

## License

GPLv2 or later.
