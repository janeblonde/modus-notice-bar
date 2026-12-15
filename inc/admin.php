<?php
/**
 * Admin: the "Notice Bar" settings page.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Who may edit the notice bar. Administrators by default; a site can open it
 * to editors with:
 *   add_filter('modus_notice_bar_capability', function () { return 'edit_pages'; });
 */
function modus_notice_bar_capability() {
    return (string) apply_filters('modus_notice_bar_capability', 'manage_options');
}
add_filter('option_page_capability_modus_notice_bar', 'modus_notice_bar_capability');

function modus_notice_bar_admin_menu() {
    add_menu_page(
        __('Notice Bar', 'modus-notice-bar'),
        __('Notice Bar', 'modus-notice-bar'),
        modus_notice_bar_capability(),
        MODUS_NOTICE_BAR_SLUG,
        'modus_notice_bar_settings_page',
        'dashicons-megaphone',
        61
    );
}
add_action('admin_menu', 'modus_notice_bar_admin_menu');

function modus_notice_bar_action_links($links) {
    $url = admin_url('admin.php?page=' . MODUS_NOTICE_BAR_SLUG);
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'modus-notice-bar') . '</a>');
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(MODUS_NOTICE_BAR_FILE), 'modus_notice_bar_action_links');

function modus_notice_bar_admin_assets($hook) {
    if ($hook !== 'toplevel_page_' . MODUS_NOTICE_BAR_SLUG) {
        return;
    }
    wp_enqueue_media(); // media library, for "Choose image"
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_style('modus-notice-bar-admin', MODUS_NOTICE_BAR_URL . 'assets/admin.css', array(), MODUS_NOTICE_BAR_VERSION);
    wp_enqueue_script('modus-notice-bar-admin', MODUS_NOTICE_BAR_URL . 'assets/admin.js', array('jquery', 'wp-color-picker'), MODUS_NOTICE_BAR_VERSION, true);
    wp_localize_script('modus-notice-bar-admin', 'modusNoticeBarAdmin', array(
        'mediaTitle'  => __('Choose the image to show in the pop-up', 'modus-notice-bar'),
        'mediaButton' => __('Use this image', 'modus-notice-bar'),
    ));
    modus_notice_bar_enqueue_assets(); // for the preview
}
add_action('admin_enqueue_scripts', 'modus_notice_bar_admin_assets');

/** One row of the messages table. $index is a number, or "__i__" for the blank template row. */
function modus_notice_bar_message_row($index, $message) {
    $name = MODUS_NOTICE_BAR_OPTION . '[messages][' . $index . ']';
    ?>
    <tr class="mnb-admin-row">
        <td class="mnb-admin-row__main">
            <label>
                <span class="screen-reader-text"><?php esc_html_e('Message', 'modus-notice-bar'); ?></span>
                <textarea name="<?php echo esc_attr($name); ?>[text]" rows="2" class="large-text" placeholder="<?php esc_attr_e('Message text', 'modus-notice-bar'); ?>"><?php echo esc_textarea($message['text']); ?></textarea>
            </label>
            <div class="mnb-admin-row__link">
                <label>
                    <span class="screen-reader-text"><?php esc_html_e('Link type', 'modus-notice-bar'); ?></span>
                    <select name="<?php echo esc_attr($name); ?>[link_type]" class="mnb-admin-link-type">
                        <?php foreach (modus_notice_bar_link_types() as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($message['link_type'], $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="mnb-admin-row__url">
                    <span class="screen-reader-text"><?php esc_html_e('Link or image address', 'modus-notice-bar'); ?></span>
                    <input type="url" name="<?php echo esc_attr($name); ?>[url]" value="<?php echo esc_attr($message['url']); ?>" class="regular-text mnb-admin-url" placeholder="https://…">
                </label>
                <button type="button" class="button mnb-admin-choose-image"><?php esc_html_e('Choose image', 'modus-notice-bar'); ?></button>
                <label class="mnb-admin-row__check mnb-admin-row__new-tab">
                    <input type="checkbox" name="<?php echo esc_attr($name); ?>[new_tab]" value="1" <?php checked(!empty($message['new_tab'])); ?>>
                    <?php esc_html_e('Open in a new tab', 'modus-notice-bar'); ?>
                </label>
            </div>
        </td>
        <td class="mnb-admin-row__dates">
            <label>
                <span class="mnb-admin-row__caption"><?php esc_html_e('Show from', 'modus-notice-bar'); ?></span>
                <input type="datetime-local" name="<?php echo esc_attr($name); ?>[start]" value="<?php echo esc_attr($message['start']); ?>">
            </label>
            <label>
                <span class="mnb-admin-row__caption"><?php esc_html_e('Show until', 'modus-notice-bar'); ?></span>
                <input type="datetime-local" name="<?php echo esc_attr($name); ?>[end]" value="<?php echo esc_attr($message['end']); ?>">
            </label>
        </td>
        <td class="mnb-admin-row__colours">
            <div>
                <span class="mnb-admin-row__caption"><?php esc_html_e('Background', 'modus-notice-bar'); ?></span>
                <input type="text" class="mnb-admin-colour" name="<?php echo esc_attr($name); ?>[bg]" value="<?php echo esc_attr($message['bg']); ?>" aria-label="<?php esc_attr_e('Message background colour', 'modus-notice-bar'); ?>">
            </div>
            <div>
                <span class="mnb-admin-row__caption"><?php esc_html_e('Text', 'modus-notice-bar'); ?></span>
                <input type="text" class="mnb-admin-colour" name="<?php echo esc_attr($name); ?>[fg]" value="<?php echo esc_attr($message['fg']); ?>" aria-label="<?php esc_attr_e('Message text colour', 'modus-notice-bar'); ?>">
            </div>
        </td>
        <td class="mnb-admin-row__actions">
            <button type="button" class="button-link mnb-admin-up" aria-label="<?php esc_attr_e('Move message up', 'modus-notice-bar'); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
            <button type="button" class="button-link mnb-admin-down" aria-label="<?php esc_attr_e('Move message down', 'modus-notice-bar'); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
            <button type="button" class="button-link button-link-delete mnb-admin-remove"><?php esc_html_e('Remove', 'modus-notice-bar'); ?></button>
        </td>
    </tr>
    <?php
}

function modus_notice_bar_settings_page() {
    if (!current_user_can(modus_notice_bar_capability())) {
        return;
    }

    $settings = modus_notice_bar_get_settings();
    $option   = MODUS_NOTICE_BAR_OPTION;
    $blank    = modus_notice_bar_normalize_message(array());
    $messages = $settings['messages'] ? $settings['messages'] : array($blank);
    $now      = time();
    $expired  = 0;
    foreach ($settings['messages'] as $message) {
        $until = modus_notice_bar_timestamp($message['end']);
        if ($until && $until <= $now) {
            $expired++;
        }
    }
    $preview = modus_notice_bar_markup(array('preview' => true));
    ?>
    <div class="wrap mnb-admin">
        <h1><?php esc_html_e('Notice Bar', 'modus-notice-bar'); ?></h1>

        <?php if (isset($_GET['settings-updated'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Notice bar saved.', 'modus-notice-bar'); ?></p></div>
        <?php endif; ?>

        <h2><?php esc_html_e('Preview', 'modus-notice-bar'); ?></h2>
        <div class="mnb-admin-preview">
            <?php
            if ($preview !== '') {
                echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } else {
                echo '<p class="description">' . esc_html__('Nothing to show yet. Add a message below and save.', 'modus-notice-bar') . '</p>';
            }
            ?>
        </div>
        <p class="description">
            <?php
            esc_html_e('The preview shows the saved settings.', 'modus-notice-bar');
            if (empty($settings['enabled'])) {
                echo ' <strong>' . esc_html__('The bar is currently switched off, so visitors do not see it.', 'modus-notice-bar') . '</strong>';
            }
            ?>
        </p>

        <form method="post" action="options.php">
            <?php settings_fields('modus_notice_bar'); ?>

            <h2><?php esc_html_e('Messages', 'modus-notice-bar'); ?></h2>
            <p class="description">
                <?php
                printf(
                    /* translators: %s: the site's time zone */
                    esc_html__('Leave the dates empty to show a message all the time. Times are in the site\'s time zone (%s). Bold and italic are allowed: <strong>, <em>. Leave a message\'s colours empty to use the bar\'s colours.', 'modus-notice-bar'),
                    esc_html(wp_timezone_string())
                );
                if ($expired) {
                    echo ' <strong>' . esc_html(sprintf(
                        /* translators: %d: number of messages */
                        _n('%d message has passed its "show until" time and is no longer shown.', '%d messages have passed their "show until" time and are no longer shown.', $expired, 'modus-notice-bar'),
                        $expired
                    )) . '</strong>';
                }
                ?>
            </p>
            <table class="widefat striped mnb-admin-messages">
                <tbody id="mnb-admin-rows">
                    <?php
                    foreach (array_values($messages) as $index => $message) {
                        modus_notice_bar_message_row($index, modus_notice_bar_normalize_message($message));
                    }
                    ?>
                </tbody>
            </table>
            <p><button type="button" class="button" id="mnb-admin-add"><?php esc_html_e('Add message', 'modus-notice-bar'); ?></button></p>
            <script type="text/html" id="mnb-admin-template"><?php modus_notice_bar_message_row('__i__', $blank); ?></script>

            <h2><?php esc_html_e('Display', 'modus-notice-bar'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Switch on', 'modus-notice-bar'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr($option); ?>[enabled]" value="1" <?php checked(!empty($settings['enabled'])); ?>>
                            <?php esc_html_e('Show the notice bar to visitors', 'modus-notice-bar'); ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Where', 'modus-notice-bar'); ?></th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text"><?php esc_html_e('Where', 'modus-notice-bar'); ?></legend>
                            <?php foreach (modus_notice_bar_scopes() as $value => $label) : ?>
                                <label><input type="radio" name="<?php echo esc_attr($option); ?>[scope]" value="<?php echo esc_attr($value); ?>" <?php checked($settings['scope'], $value); ?>> <?php echo esc_html($label); ?></label><br>
                            <?php endforeach; ?>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Style', 'modus-notice-bar'); ?></th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text"><?php esc_html_e('Style', 'modus-notice-bar'); ?></legend>
                            <?php foreach (modus_notice_bar_styles() as $value => $label) : ?>
                                <label><input type="radio" name="<?php echo esc_attr($option); ?>[style]" value="<?php echo esc_attr($value); ?>" <?php checked($settings['style'], $value); ?>> <?php echo esc_html($label); ?></label><br>
                            <?php endforeach; ?>
                        </fieldset>
                        <p class="description"><?php esc_html_e('Visitors whose device is set to reduce motion always get the plain banner.', 'modus-notice-bar'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mnb-max-width"><?php esc_html_e('Content width', 'modus-notice-bar'); ?></label></th>
                    <td>
                        <input type="number" id="mnb-max-width" name="<?php echo esc_attr($option); ?>[max_width]" value="<?php echo esc_attr($settings['max_width']); ?>" min="0" max="4000" step="10" class="small-text">
                        <?php esc_html_e('pixels', 'modus-notice-bar'); ?>
                        <p class="description"><?php esc_html_e('The bar\'s colour always runs the full width of the page. Its content is centred and kept to this width, to line up with the site\'s container. 0 = content runs the full width too.', 'modus-notice-bar'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mnb-speed"><?php esc_html_e('Ticker speed', 'modus-notice-bar'); ?></label></th>
                    <td>
                        <input type="number" id="mnb-speed" name="<?php echo esc_attr($option); ?>[speed]" value="<?php echo esc_attr($settings['speed']); ?>" min="10" max="300" step="5" class="small-text">
                        <?php esc_html_e('pixels per second (60 is a comfortable reading pace)', 'modus-notice-bar'); ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mnb-interval"><?php esc_html_e('Change message every', 'modus-notice-bar'); ?></label></th>
                    <td>
                        <input type="number" id="mnb-interval" name="<?php echo esc_attr($option); ?>[interval]" value="<?php echo esc_attr($settings['interval']); ?>" min="2" max="60" class="small-text">
                        <?php esc_html_e('seconds (Rotate and Slide down styles)', 'modus-notice-bar'); ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mnb-label"><?php esc_html_e('Label', 'modus-notice-bar'); ?></label></th>
                    <td>
                        <input type="text" id="mnb-label" name="<?php echo esc_attr($option); ?>[label]" value="<?php echo esc_attr($settings['label']); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e('Optional. A short tag fixed at the left of the bar, e.g. "Service update".', 'modus-notice-bar'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Colours', 'modus-notice-bar'); ?></th>
                    <td class="mnb-admin-colours">
                        <?php
                        $colours = array(
                            'bg'       => __('Bar background', 'modus-notice-bar'),
                            'fg'       => __('Bar text', 'modus-notice-bar'),
                            'label_bg' => __('Label background', 'modus-notice-bar'),
                            'label_fg' => __('Label text', 'modus-notice-bar'),
                        );
                        $defaults = modus_notice_bar_defaults();
                        foreach ($colours as $key => $label) :
                            ?>
                            <div>
                                <label for="mnb-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                                <input type="text" id="mnb-<?php echo esc_attr($key); ?>" class="mnb-admin-colour" name="<?php echo esc_attr($option); ?>[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($settings[$key]); ?>" data-default-color="<?php echo esc_attr($defaults[$key]); ?>">
                            </div>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Dismiss', 'modus-notice-bar'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="<?php echo esc_attr($option); ?>[dismissible]" value="1" <?php checked(!empty($settings['dismissible'])); ?>>
                            <?php esc_html_e('Let visitors close the bar', 'modus-notice-bar'); ?>
                        </label>
                        <p>
                            <label for="mnb-dismiss-days"><?php esc_html_e('Keep it closed for', 'modus-notice-bar'); ?></label>
                            <input type="number" id="mnb-dismiss-days" name="<?php echo esc_attr($option); ?>[dismiss_days]" value="<?php echo esc_attr($settings['dismiss_days']); ?>" min="0" max="365" class="small-text">
                            <?php esc_html_e('days (0 = until they close the browser)', 'modus-notice-bar'); ?>
                        </p>
                        <p class="description"><?php esc_html_e('The bar comes back for everyone as soon as a message is added or its text changes.', 'modus-notice-bar'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mnb-class"><?php esc_html_e('Extra CSS class', 'modus-notice-bar'); ?></label></th>
                    <td>
                        <input type="text" id="mnb-class" name="<?php echo esc_attr($option); ?>[class]" value="<?php echo esc_attr($settings['class']); ?>" class="regular-text">
                        <p class="description"><?php esc_html_e('Optional. Added to the bar so the theme can style it.', 'modus-notice-bar'); ?></p>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>

        <p class="description">
            <?php
            /* translators: %s: plugin version */
            echo esc_html(sprintf(__('Modus Notice Bar %s', 'modus-notice-bar'), MODUS_NOTICE_BAR_VERSION));
            ?>
        </p>
    </div>
    <?php
}
