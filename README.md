# WP Version Monitor

Minimal WordPress plugin exposing the installed WordPress and PHP versions through a token-protected REST endpoint.

## Install as a Must-Use Plugin submodule

From the WordPress project, add this repository below `wp-content/mu-plugins/`:

```bash
git submodule add https://github.com/alpha-alpaka-ux-GmbH/000-aa-wp-version-monitor.git wp-content/mu-plugins/wp-version-monitor
git submodule update --init --recursive
```

WordPress loads PHP files placed directly in `wp-content/mu-plugins/`, but it does not load files from its subdirectories automatically. Create and commit the following loader file in the **WordPress project** (not in this submodule) as `wp-content/mu-plugins/load-wp-version-monitor.php`:

```php
<?php
/**
 * Plugin Name: WP Version Monitor Loader
 */

require_once WPMU_PLUGIN_DIR . '/wp-version-monitor/wp-version-monitor.php';
```

Must-Use Plugins are loaded automatically. Do not activate this plugin in the normal WordPress Plugins screen.

## Configure a website token

Generate a unique token for each website:

```sh
openssl rand -hex 32
```

Preferred for deployment-managed sites: make the generated value available to the PHP/WordPress process as an environment variable:

```env
WP_VERSION_MONITOR_TOKEN=your-generated-token
```

The plugin also supports a `WP_VERSION_MONITOR_TOKEN` constant in `wp-config.php`:

```php
define( 'WP_VERSION_MONITOR_TOKEN', 'your-generated-token' );
```

Alternatively, set it in **Settings → WP Version Monitor**. Do not commit any token to Git.

## Endpoint

```text
GET /wp-json/wp-version-monitor/v1/versions
X-Monitor-Token: your-site-token
```

Example:

```bash
curl -H "X-Monitor-Token: YOUR_SITE_TOKEN" \
  "https://example.com/wp-json/wp-version-monitor/v1/versions"
```

Successful response:

```json
{
  "wordpress": "7.1",
  "php": "8.3.15",
  "checked_at": "2026-11-23T10:30:00+00:00"
}
```

The endpoint intentionally exposes no other site-health, plugin, theme, server, or user information.
