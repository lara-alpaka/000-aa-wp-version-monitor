<?php

/**
 * Plugin Name: WP Version Monitor
 * Description: Provides a token-protected endpoint with the WordPress and PHP version.
 * Version: 1.0.0
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: wp-version-monitor
 *
 * @package WPVersionMonitor
 */

defined('ABSPATH') || exit;

const WP_VERSION_MONITOR_OPTION = 'wp_version_monitor_token';

/**
 * Registers the read-only monitoring endpoint.
 */
function wp_version_monitor_register_routes()
{
    register_rest_route(
        'wp-version-monitor/v1',
        '/versions',
        array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => 'wp_version_monitor_get_versions',
            'permission_callback' => 'wp_version_monitor_authorize_request',
        )
    );
}
add_action('rest_api_init', 'wp_version_monitor_register_routes');

/**
 * Verifies the monitoring token supplied in the request header.
 *
 * A wp-config.php constant is preferred for deployment-managed sites. The
 * settings page is available when editing wp-config.php is not practical.
 *
 * @param WP_REST_Request $request REST request.
 * @return true|WP_Error
 */
function wp_version_monitor_authorize_request(WP_REST_Request $request)
{
    $expected_token = wp_version_monitor_get_token();
    $provided_token = $request->get_header('x-monitor-token');

    if ('' === $expected_token || '' === $provided_token || ! hash_equals($expected_token, $provided_token)) {
        return new WP_Error(
            'wp_version_monitor_forbidden',
            __('Invalid monitoring token.', 'wp-version-monitor'),
            array('status' => 403)
        );
    }

    return true;
}

/**
 * Returns only the requested version values.
 *
 * @return WP_REST_Response
 */
function wp_version_monitor_get_versions()
{
    return new WP_REST_Response(
        array(
            'wordpress'  => get_bloginfo('version'),
            'php'        => PHP_VERSION,
            'checked_at' => gmdate('c'),
        ),
        200
    );
}

/**
 * Reads the configuration constant first, then falls back to the site option.
 *
 * @return string
 */
function wp_version_monitor_get_token()
{
    $environment_token = getenv('WP_VERSION_MONITOR_TOKEN');

    if (false !== $environment_token && '' !== $environment_token) {
        return (string) $environment_token;
    }

    if (defined('WP_VERSION_MONITOR_TOKEN')) {
        return (string) WP_VERSION_MONITOR_TOKEN;
    }

    return (string) get_option(WP_VERSION_MONITOR_OPTION, '');
}

/**
 * Adds the configuration page for sites without wp-config.php access.
 */
function wp_version_monitor_add_settings_page()
{
    add_options_page(
        __('WP Version Monitor', 'wp-version-monitor'),
        __('WP Version Monitor', 'wp-version-monitor'),
        'manage_options',
        'wp-version-monitor',
        'wp_version_monitor_render_settings_page'
    );
}
add_action('admin_menu', 'wp_version_monitor_add_settings_page');

/**
 * Registers the token setting.
 */
function wp_version_monitor_register_settings()
{
    register_setting(
        'wp_version_monitor',
        WP_VERSION_MONITOR_OPTION,
        array(
            'sanitize_callback' => 'wp_version_monitor_sanitize_token',
        )
    );
}
add_action('admin_init', 'wp_version_monitor_register_settings');

/**
 * Keeps the current token when the admin leaves the password field empty.
 *
 * @param string $token Submitted token.
 * @return string
 */
function wp_version_monitor_sanitize_token($token)
{
    $token = sanitize_text_field($token);

    if ('' === $token) {
        return (string) get_option(WP_VERSION_MONITOR_OPTION, '');
    }

    return $token;
}

/**
 * Renders the configuration page.
 */
function wp_version_monitor_render_settings_page()
{
    if (! current_user_can('manage_options')) {
        return;
    }

    $configured_in_wp_config = defined('WP_VERSION_MONITOR_TOKEN');
?>
    <div class="wrap">
        <h1><?php esc_html_e('WP Version Monitor', 'wp-version-monitor'); ?></h1>
        <p><code>/wp-json/wp-version-monitor/v1/versions</code></p>
        <?php if ($configured_in_wp_config) : ?>
            <p><?php esc_html_e('The token is configured in wp-config.php.', 'wp-version-monitor'); ?></p>
        <?php else : ?>
            <form action="options.php" method="post">
                <?php settings_fields('wp_version_monitor'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="wp_version_monitor_token"><?php esc_html_e('Monitoring token', 'wp-version-monitor'); ?></label></th>
                        <td>
                            <input class="regular-text" id="wp_version_monitor_token" name="<?php echo esc_attr(WP_VERSION_MONITOR_OPTION); ?>" type="password" value="" autocomplete="new-password" />
                            <p class="description"><?php esc_html_e('Use a unique, long random value. Leave blank to retain the existing token.', 'wp-version-monitor'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        <?php endif; ?>
    </div>
<?php
}
