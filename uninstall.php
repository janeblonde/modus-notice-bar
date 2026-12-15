<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: remove its settings.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('modus_notice_bar');
