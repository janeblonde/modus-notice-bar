<?php
/**
 * Settings: defaults, reading and sanitising. Everything is stored in one option.
 */

if (!defined('ABSPATH')) {
    exit;
}

function modus_notice_bar_defaults() {
    return array(
        'enabled'      => false,
        'style'        => 'ticker',   // ticker | rotate | vertical | static
        'scope'        => 'home',     // home | all | shortcode
        'label'        => '',
        'messages'     => array(),
        'speed'        => 60,         // ticker: pixels per second
        'interval'     => 6,          // rotate and vertical: seconds per message
        'bg'           => '#1d2327',
        'fg'           => '#ffffff',
        'label_bg'     => '#ffb900',
        'label_fg'     => '#1d2327',
        'dismissible'  => false,
        'dismiss_days' => 7,          // 0 = until the browser is closed
        'class'        => '',
        'max_width'    => 1400,       // content width in pixels, 0 = full width
    );
}

/** What a message does when clicked. */
function modus_notice_bar_link_types() {
    return array(
        ''      => __('No link', 'modus-notice-bar'),
        'url'   => __('Link to a page', 'modus-notice-bar'),
        'image' => __('Image in a pop-up', 'modus-notice-bar'),
    );
}

/** A stored message with every key present. Messages saved by 1.0 have no link type or colours. */
function modus_notice_bar_normalize_message($message) {
    $message = array_merge(array(
        'text'    => '',
        'url'     => '',
        'new_tab' => false,
        'start'   => '',
        'end'     => '',
        'bg'      => '',
        'fg'      => '',
    ), is_array($message) ? $message : array());

    if (!isset($message['link_type'])) {
        $message['link_type'] = $message['url'] !== '' ? 'url' : '';
    }
    if ($message['url'] === '') {
        $message['link_type'] = '';
    }
    return $message;
}

function modus_notice_bar_styles() {
    return array(
        'ticker' => __('Ticker (messages scroll across continuously)', 'modus-notice-bar'),
        'rotate' => __('Rotate (one message at a time, fading to the next)', 'modus-notice-bar'),
        'vertical' => __('Slide down (one message at a time, scrolling in from the top and out at the bottom)', 'modus-notice-bar'),
        'static' => __('Banner (all messages shown, no movement)', 'modus-notice-bar'),
    );
}

function modus_notice_bar_scopes() {
    return array(
        'home'      => __('Top of the home page only', 'modus-notice-bar'),
        'all'       => __('Top of every page', 'modus-notice-bar'),
        'shortcode' => __('Only where the [modus_notice_bar] shortcode is placed', 'modus-notice-bar'),
    );
}

function modus_notice_bar_get_settings() {
    $saved = get_option(MODUS_NOTICE_BAR_OPTION, array());
    if (!is_array($saved)) {
        $saved = array();
    }
    $settings = array_merge(modus_notice_bar_defaults(), $saved);
    if (!is_array($settings['messages'])) {
        $settings['messages'] = array();
    }
    $settings['messages'] = array_map('modus_notice_bar_normalize_message', $settings['messages']);
    return $settings;
}

/** Tags allowed inside a message. Links come from the message's own link field. */
function modus_notice_bar_allowed_html() {
    return array(
        'strong' => array(),
        'b'      => array(),
        'em'     => array(),
        'i'      => array(),
    );
}

/**
 * A date from a datetime-local field ("2026-12-24T09:00"), read in the site's
 * time zone. Returns the same format, or '' when empty or not a date.
 */
function modus_notice_bar_clean_datetime($value) {
    $value = is_string($value) ? trim($value) : '';
    if ($value === '') {
        return '';
    }
    $date = DateTime::createFromFormat('Y-m-d\TH:i', substr($value, 0, 16), wp_timezone());
    return $date ? $date->format('Y-m-d\TH:i') : '';
}

/** Unix time for a stored date, or 0 when there is none. */
function modus_notice_bar_timestamp($value) {
    if (!is_string($value) || $value === '') {
        return 0;
    }
    $date = DateTime::createFromFormat('Y-m-d\TH:i', $value, wp_timezone());
    return $date ? (int) $date->getTimestamp() : 0;
}

function modus_notice_bar_sanitize($input) {
    $defaults = modus_notice_bar_defaults();
    $input    = is_array($input) ? $input : array();
    $clean    = array();

    $clean['enabled']     = !empty($input['enabled']);
    $clean['dismissible'] = !empty($input['dismissible']);

    $style          = isset($input['style']) ? (string) $input['style'] : '';
    $clean['style'] = array_key_exists($style, modus_notice_bar_styles()) ? $style : $defaults['style'];

    $scope          = isset($input['scope']) ? (string) $input['scope'] : '';
    $clean['scope'] = array_key_exists($scope, modus_notice_bar_scopes()) ? $scope : $defaults['scope'];

    $clean['label'] = isset($input['label']) ? sanitize_text_field($input['label']) : '';

    $clean['speed']        = isset($input['speed']) ? min(300, max(10, (int) $input['speed'])) : $defaults['speed'];
    $clean['interval']     = isset($input['interval']) ? min(60, max(2, (int) $input['interval'])) : $defaults['interval'];
    $clean['max_width']    = isset($input['max_width']) ? min(4000, max(0, (int) $input['max_width'])) : $defaults['max_width'];
    $clean['dismiss_days'] = isset($input['dismiss_days']) ? min(365, max(0, (int) $input['dismiss_days'])) : $defaults['dismiss_days'];

    foreach (array('bg', 'fg', 'label_bg', 'label_fg') as $key) {
        $colour      = isset($input[$key]) ? sanitize_hex_color($input[$key]) : '';
        $clean[$key] = $colour ? $colour : $defaults[$key];
    }

    $classes = isset($input['class']) ? preg_split('/\s+/', (string) $input['class'], -1, PREG_SPLIT_NO_EMPTY) : array();
    $clean['class'] = implode(' ', array_filter(array_map('sanitize_html_class', $classes)));

    $clean['messages'] = array();
    $rows = (isset($input['messages']) && is_array($input['messages'])) ? $input['messages'] : array();
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $text = isset($row['text']) ? trim(wp_kses((string) $row['text'], modus_notice_bar_allowed_html())) : '';
        $text = preg_replace('/\s+/', ' ', $text);
        if ($text === '') {
            continue;
        }
        $url  = isset($row['url']) ? esc_url_raw(trim((string) $row['url'])) : '';
        $type = isset($row['link_type']) ? (string) $row['link_type'] : ($url !== '' ? 'url' : '');
        if ($url === '' || !array_key_exists($type, modus_notice_bar_link_types())) {
            $type = '';
        }
        if ($type === '') {
            $url = '';
        }
        $bg = isset($row['bg']) ? sanitize_hex_color(trim((string) $row['bg'])) : '';
        $fg = isset($row['fg']) ? sanitize_hex_color(trim((string) $row['fg'])) : '';

        $clean['messages'][] = array(
            'text'      => $text,
            'link_type' => $type,
            'url'       => $url,
            'new_tab'   => $type === 'url' && !empty($row['new_tab']),
            'start'     => modus_notice_bar_clean_datetime(isset($row['start']) ? $row['start'] : ''),
            'end'       => modus_notice_bar_clean_datetime(isset($row['end']) ? $row['end'] : ''),
            'bg'        => $bg ? $bg : '',
            'fg'        => $fg ? $fg : '',
        );
    }

    return $clean;
}

function modus_notice_bar_register_setting() {
    register_setting('modus_notice_bar', MODUS_NOTICE_BAR_OPTION, array(
        'type'              => 'array',
        'sanitize_callback' => 'modus_notice_bar_sanitize',
        'default'           => array(),
    ));
}
add_action('admin_init', 'modus_notice_bar_register_setting');
