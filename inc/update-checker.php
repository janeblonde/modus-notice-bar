<?php
/**
 * Automatic updates from the plugin's public GitHub repository.
 *
 * Each site sees new versions on its normal Plugins screen. A version is
 * released by publishing a GitHub release whose tag is the version number
 * (see README.md). No per-site setup is needed.
 *
 * Optional: a site can define MODUS_NOTICE_BAR_GITHUB_TOKEN in wp-config.php
 * to authenticate its requests, which only matters if the repository is made
 * private or a host hits GitHub's anonymous rate limit.
 */

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

if (!defined('ABSPATH')) {
    exit;
}

require_once MODUS_NOTICE_BAR_DIR . 'plugin-update-checker/plugin-update-checker.php';

$modus_notice_bar_update_checker = PucFactory::buildUpdateChecker(
    'https://github.com/janeblonde/modus-notice-bar/',
    MODUS_NOTICE_BAR_FILE,
    MODUS_NOTICE_BAR_SLUG
);
$modus_notice_bar_update_checker->setBranch('main');

if (defined('MODUS_NOTICE_BAR_GITHUB_TOKEN') && MODUS_NOTICE_BAR_GITHUB_TOKEN) {
    $modus_notice_bar_update_checker->setAuthentication(MODUS_NOTICE_BAR_GITHUB_TOKEN);
}
