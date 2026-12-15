<?php
/**
 * Front end: markup, automatic placement at the top of the page, and the shortcode.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Messages that have not expired, each with 'from' / 'until' as Unix times (0 = none). */
function modus_notice_bar_current_messages($settings) {
    $now      = time();
    $messages = array();
    foreach ($settings['messages'] as $message) {
        $from  = modus_notice_bar_timestamp(isset($message['start']) ? $message['start'] : '');
        $until = modus_notice_bar_timestamp(isset($message['end']) ? $message['end'] : '');
        if ($until && $until <= $now) {
            continue;
        }
        $message['from']  = $from;
        $message['until'] = $until;
        $messages[]       = $message;
    }
    return $messages;
}

/** Whether the bar places itself at the top of the current page. */
function modus_notice_bar_is_automatic($settings) {
    if (empty($settings['enabled']) || $settings['scope'] === 'shortcode') {
        $show = false;
    } elseif ($settings['scope'] === 'all') {
        $show = true;
    } else {
        $show = is_front_page();
    }
    /**
     * Filter: change where the bar places itself, e.g. to add a landing page.
     */
    return (bool) apply_filters('modus_notice_bar_show', $show, $settings);
}

function modus_notice_bar_enqueue_assets() {
    wp_enqueue_style(
        'modus-notice-bar',
        MODUS_NOTICE_BAR_URL . 'assets/notice-bar.css',
        array(),
        MODUS_NOTICE_BAR_VERSION
    );
    wp_enqueue_script(
        'modus-notice-bar',
        MODUS_NOTICE_BAR_URL . 'assets/notice-bar.js',
        array(),
        MODUS_NOTICE_BAR_VERSION,
        true
    );
}

/**
 * The bar's HTML, or '' when there is nothing to show.
 *
 * $args: 'preview' (bool) ignores the on/off switch and leaves out dismissal;
 *        'move' (bool) asks the browser to move the bar to the top of <body>.
 */
function modus_notice_bar_markup($args = array()) {
    static $instance = 0;

    $args     = array_merge(array('preview' => false, 'move' => false), $args);
    $settings = modus_notice_bar_get_settings();

    if (!$args['preview'] && empty($settings['enabled'])) {
        return '';
    }

    $messages = modus_notice_bar_current_messages($settings);
    if (!$messages) {
        return '';
    }

    $instance++;
    $id          = 'mnb-' . $instance;
    $now         = time();
    $dismissible = !$args['preview'] && !empty($settings['dismissible']);
    $all_pending = true;
    $hash_source = array();
    $items       = '';

    $visible = array();
    foreach ($messages as $message) {
        $pending = $message['from'] && $message['from'] > $now;
        if (!$pending) {
            $all_pending = false;
            $visible[]   = $message;
        }
        $hash_source[] = $message['text'] . '|' . $message['url'];

        $text = '<span class="mnb__msg">' . wp_kses($message['text'], modus_notice_bar_allowed_html()) . '</span>';
        if ($message['link_type'] === 'image') {
            // Opens in the pop-up; without JavaScript it is an ordinary link to the image.
            $text = sprintf(
                '<a class="mnb__link" href="%s" data-mnb-image aria-haspopup="dialog">%s</a>',
                esc_url($message['url']),
                $text
            );
        } elseif ($message['link_type'] === 'url') {
            $text = sprintf(
                '<a class="mnb__link" href="%s"%s>%s</a>',
                esc_url($message['url']),
                !empty($message['new_tab']) ? ' target="_blank" rel="noopener"' : '',
                $text
            );
        } else {
            $text = '<span class="mnb__text">' . $text . '</span>';
        }

        $coloured   = $message['bg'] !== '' || $message['fg'] !== '';
        $item_style = array();
        if ($message['bg'] !== '') {
            $item_style[] = '--mnb-item-bg:' . $message['bg'];
        }
        if ($message['fg'] !== '') {
            $item_style[] = '--mnb-item-fg:' . $message['fg'];
        }

        $items .= sprintf(
            '<li class="mnb__item%s"%s%s%s%s%s%s>%s</li>',
            $coloured ? ' mnb__item--coloured' : '',
            $item_style ? ' style="' . esc_attr(implode(';', $item_style)) . '"' : '',
            $message['bg'] !== '' ? ' data-bg="' . esc_attr($message['bg']) . '"' : '',
            $message['fg'] !== '' ? ' data-fg="' . esc_attr($message['fg']) . '"' : '',
            $message['from'] ? ' data-from="' . (int) $message['from'] . '"' : '',
            $message['until'] ? ' data-until="' . (int) $message['until'] . '"' : '',
            $pending ? ' hidden' : '',
            $text
        );
    }

    $config = array(
        'style'       => $settings['style'],
        'speed'       => (int) $settings['speed'],
        'interval'    => (int) $settings['interval'],
        'dismissDays' => (int) $settings['dismiss_days'],
        'bg'          => $settings['bg'],
        'fg'          => $settings['fg'],
    );

    // A message on its own colours the whole bar rather than a block inside it.
    // (The script does the same after applying the schedule in the browser.)
    $single = count($messages) === 1 && count($visible) === 1;
    $bar_bg = ($single && $visible[0]['bg'] !== '') ? $visible[0]['bg'] : $settings['bg'];
    $bar_fg = ($single && $visible[0]['fg'] !== '') ? $visible[0]['fg'] : $settings['fg'];

    $classes = trim('mnb mnb--' . $settings['style'] . ($single ? ' mnb--single' : '') . ' ' . $settings['class']);
    $style   = sprintf(
        '--mnb-bg:%s;--mnb-fg:%s;--mnb-label-bg:%s;--mnb-label-fg:%s',
        $bar_bg,
        $bar_fg,
        $settings['label_bg'],
        $settings['label_fg']
    );
    if ((int) $settings['max_width'] > 0) {
        $style .= ';--mnb-max-width:' . (int) $settings['max_width'] . 'px';
    }

    $html = sprintf(
        '<div id="%s" class="%s" role="region" aria-label="%s" style="%s" data-mnb="%s" data-hash="%s" data-label-close="%s"%s%s><div class="mnb__inner">',
        esc_attr($id),
        esc_attr($classes),
        esc_attr($settings['label'] !== '' ? $settings['label'] : __('Notices', 'modus-notice-bar')),
        esc_attr($style),
        esc_attr(wp_json_encode($config)),
        esc_attr(substr(md5(implode("\n", $hash_source)), 0, 12)),
        esc_attr__('Close', 'modus-notice-bar'),
        $args['move'] ? ' data-mnb-move' : '',
        $all_pending ? ' hidden' : ''
    );

    if ($settings['label'] !== '') {
        $html .= '<div class="mnb__label">' . esc_html($settings['label']) . '</div>';
    }

    $html .= '<div class="mnb__viewport"><ul class="mnb__list">' . $items . '</ul></div>';

    $html .= '<button type="button" class="mnb__button mnb__pause" hidden aria-pressed="false"'
        . ' data-label-pause="' . esc_attr__('Pause notices', 'modus-notice-bar') . '"'
        . ' data-label-play="' . esc_attr__('Resume notices', 'modus-notice-bar') . '"'
        . ' aria-label="' . esc_attr__('Pause notices', 'modus-notice-bar') . '">'
        . '<svg class="mnb__icon-pause" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path fill="currentColor" d="M2 1h3.5v12H2zM8.5 1H12v12H8.5z"/></svg>'
        . '<svg class="mnb__icon-play" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path fill="currentColor" d="M3 1l10 6-10 6z"/></svg>'
        . '</button>';

    if ($dismissible) {
        $html .= '<button type="button" class="mnb__button mnb__close" aria-label="' . esc_attr__('Dismiss notices', 'modus-notice-bar') . '">'
            . '<svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M2 2l10 10M12 2L2 12"/></svg>'
            . '</button>';
    }

    $html .= '</div></div>';

    // Runs straight away, before the page paints: keeps a dismissed bar from
    // flashing up, and moves the bar to the top when the theme has no
    // wp_body_open hook.
    if ($dismissible || $args['move']) {
        $script = 'var b=document.getElementById(' . wp_json_encode($id) . ');if(!b)return;';
        if ($dismissible) {
            $script .= 'try{var h=b.getAttribute("data-hash"),d=JSON.parse(localStorage.getItem("mnbDismissed")||"null");'
                . 'if((d&&d.h===h&&d.u>Date.now())||sessionStorage.getItem("mnbDismissed")===h){b.hidden=true;b.setAttribute("data-dismissed","")}}catch(e){}';
        }
        if ($args['move']) {
            $script .= 'if(document.body){document.body.insertBefore(b,document.body.firstChild)}';
        }
        $html .= '<script>(function(){' . $script . '})();</script>';
    }

    return $html;
}

/* ---------------------------------------------------------------------------
 * Automatic placement
 * ------------------------------------------------------------------------- */

function modus_notice_bar_wp_enqueue_scripts() {
    $settings = modus_notice_bar_get_settings();
    if (empty($settings['enabled'])) {
        return;
    }
    // With the shortcode there is no telling which page uses it until the page
    // is being built, which is too late for the <head>, so load the (small)
    // stylesheet everywhere rather than have the bar appear unstyled.
    if ($settings['scope'] === 'shortcode' || modus_notice_bar_is_automatic($settings)) {
        modus_notice_bar_enqueue_assets();
    }
}
add_action('wp_enqueue_scripts', 'modus_notice_bar_wp_enqueue_scripts');

function modus_notice_bar_output($move) {
    static $done = false;
    if ($done || !modus_notice_bar_is_automatic(modus_notice_bar_get_settings())) {
        return;
    }
    $done = true;
    echo modus_notice_bar_markup(array('move' => $move)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function modus_notice_bar_body_open() {
    modus_notice_bar_output(false);
}
add_action('wp_body_open', 'modus_notice_bar_body_open', 5);

/** Older themes never call wp_body_open(): print in the footer and move it up. */
function modus_notice_bar_footer_fallback() {
    if (!did_action('wp_body_open')) {
        modus_notice_bar_output(true);
    }
}
add_action('wp_footer', 'modus_notice_bar_footer_fallback', 5);

/* ---------------------------------------------------------------------------
 * Shortcode
 * ------------------------------------------------------------------------- */

function modus_notice_bar_shortcode() {
    $html = modus_notice_bar_markup();
    if ($html !== '') {
        modus_notice_bar_enqueue_assets();
    }
    return $html;
}
add_shortcode('modus_notice_bar', 'modus_notice_bar_shortcode');
