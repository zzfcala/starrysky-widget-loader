# StarrySky Widget Loader

WordPress plugin to embed HTML widgets stored in `/widgets/` using the `[starrysky]` shortcode, with support for sizing, alignment, opening in a new tab, fullscreen mode, and transient caching.

- **Author:** Francesco Calabrese
- **Version:** 1.4.0
- **Repository:** https://github.com/zzfcala/starrysky-widget-loader

## Requirements

- An active WordPress installation with access to the site root.
- A `/widgets/` directory in the WordPress root (`ABSPATH . 'widgets'`) containing `.html` files (e.g., `file_name.html`).

## Installation

1. Download `starrysky-loader.php` (or the plugin ZIP archive) from the repository.
2. Upload the plugin folder to `/wp-content/plugins/` or install it via **Plugins → Add New → Upload Plugin**.
3. Activate **StarrySky Widget Loader** from the WordPress dashboard.
4. Check **Info funzionamento** on the **Plugins** screen to confirm that `/widgets/` is detected.

## Usage

Add the shortcode to a post or page using the file name without the `.html` extension:

```text
[starrysky file="file_name"]
