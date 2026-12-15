<?php
/**
 * Plugin Name:       Modus Notice Bar
 * Plugin URI:        https://github.com/janeblonde/modus-notice-bar
 * Description:       A notice banner for the top of the site: scrolling ticker, rotating or sliding messages, or a plain banner. Messages can be scheduled, linked and dismissed. Use the [modus_notice_bar] shortcode to place it by hand.
 * Version:           1.2.1
 * Requires at least: 5.3
 * Requires PHP:      7.0
 * Author:            Modus
 * Author URI:        https://www.modus.ie/
 * License:           GPL-2.0-or-later
 * Text Domain:       modus-notice-bar
 * Update URI:        https://github.com/janeblonde/modus-notice-bar/
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MODUS_NOTICE_BAR_VERSION', '1.2.1');
define('MODUS_NOTICE_BAR_FILE', __FILE__);
define('MODUS_NOTICE_BAR_DIR', plugin_dir_path(__FILE__));
define('MODUS_NOTICE_BAR_URL', plugin_dir_url(__FILE__));
define('MODUS_NOTICE_BAR_SLUG', 'modus-notice-bar');
define('MODUS_NOTICE_BAR_OPTION', 'modus_notice_bar');

require_once MODUS_NOTICE_BAR_DIR . 'inc/update-checker.php';
require_once MODUS_NOTICE_BAR_DIR . 'inc/settings.php';
require_once MODUS_NOTICE_BAR_DIR . 'inc/render.php';

if (is_admin()) {
    require_once MODUS_NOTICE_BAR_DIR . 'inc/admin.php';
}
