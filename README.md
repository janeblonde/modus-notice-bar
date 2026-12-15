# Modus Notice Bar

WordPress plugin that puts a notice bar at the top of a site: a scrolling
ticker, messages that rotate one at a time, or a plain banner.

This repository is the single source for every site that runs the plugin.
Sites update themselves from here through the normal WordPress Plugins screen.

## What it does

- Any number of messages, each with optional "show from" / "show until" times
  (in the site's time zone) and its own optional background and text colour.
- Each message can link to a page, or open an image (chosen from the media
  library) in a pop-up that closes with its button, Esc or a click outside.
- The bar's colour runs the full width of the page; its content is centred and
  kept to a set width (1400px by default, 0 for full width).
- Four styles: ticker, rotate (fade), slide down (each message scrolls in from
  the top and out at the bottom), banner.
- Shows at the top of the home page, at the top of every page, or only where
  the `[modus_notice_bar]` shortcode is placed.
- Optional label at the left ("Service update"), four colour settings.
- Optional close button. A closed bar comes back for everyone when a message
  is added or its text changes.
- Pause button, pauses on hover and on keyboard focus. Visitors who ask their
  device to reduce motion get the plain banner, as do visitors without
  JavaScript.
- Works with page caching: the schedule and the "closed" state are applied in
  the browser as well as on the server.

Settings are under **Notice Bar** in the WordPress admin menu.

## Releasing a new version

1. Change the code and raise the version in **both** places in
   `modus-notice-bar.php`: the `Version:` header and `MODUS_NOTICE_BAR_VERSION`
   (for example `1.0.0` to `1.0.1`).
2. Add a line to the changelog below.
3. Commit and push to `main`.
4. On GitHub, open **Releases → Draft a new release**, create a tag that
   matches the version (for example `v1.0.1`), add a short description and
   publish it.

Each site picks the new version up on its next update check (about every
12 hours, or straight away from **Dashboard → Updates → Check again**).
The release description is what people see under "View details".

Do not push unfinished work to `main`. Use a branch and merge when it is
ready; a release should always be cut from `main`.

Until the first GitHub release is published, sites take their version from the
`main` branch directly, so anything pushed to `main` with a higher version
number is offered to every site.

## Setting up a site (once per site)

Install the plugin by hand once (Plugins → Add New → Upload the zip, or copy
the folder to `wp-content/plugins/modus-notice-bar` over SFTP) and activate
it. After that there is nothing to configure: the repository is public, so
sites check it without any token.

If the repository is made private, sites stop seeing updates until each one
has a read-only GitHub token in `wp-config.php`:

```php
define('MODUS_NOTICE_BAR_GITHUB_TOKEN', 'github_pat_...');
```

## Fitting it to a theme

Colours are set on the settings page. The rest can be adjusted from the
theme's stylesheet with custom properties:

```css
.mnb {
    --mnb-font-size: 14px;   /* text size */
    --mnb-padding-y: 8px;    /* bar height */
    --mnb-padding-x: 16px;
    --mnb-gap: 56px;         /* space between messages */
    --mnb-inner-padding: 40px; /* space kept either side of the content */
}
.mnb__label { font-family: "Barlow Condensed", sans-serif; }
```

The bar prints on the theme's `wp_body_open` hook. Themes too old to have that
hook get the bar printed in the footer and moved to the top of `<body>` by
script.

Hooks for site-specific code:

```php
// Also show the automatic bar on one landing page.
add_filter('modus_notice_bar_show', function ($show) {
    return $show || is_page('timetables');
});

// Let editors, not only administrators, change the notices.
add_filter('modus_notice_bar_capability', function () {
    return 'edit_pages';
});
```

With "Only where the shortcode is placed", put `[modus_notice_bar]` in any
content area or page-builder HTML element.

## Layout

| Path | Purpose |
|---|---|
| `modus-notice-bar.php` | Plugin header, constants, loads everything else |
| `inc/settings.php` | Defaults, reading and sanitising the one option (`modus_notice_bar`) |
| `inc/render.php` | Bar markup, automatic placement, shortcode |
| `inc/admin.php` | Settings page |
| `inc/update-checker.php` | Automatic updates from this repository |
| `assets/` | Front-end and settings-page CSS and JavaScript, plus the plugin icon (`icon-128x128.png`, `icon-256x256.png`) shown on the Updates screen |
| `uninstall.php` | Removes the option when the plugin is deleted |
| `plugin-update-checker/` | Third-party update library (v5.7), do not edit |

## Changelog

### 1.2.1
- Linked messages are underlined on hover and keyboard focus only.

### 1.2.0
- New style "Slide down": one message at a time, scrolling in from the top
  and out at the bottom.

### 1.1.2
- Plugin icon changed to the red Modus logo.

### 1.1.1
- Modus emblem as the plugin's icon on the Updates screen.

### 1.1.0
- Content width setting: the bar stays full width, its content is centred and
  kept to a container width (default 1400px).
- Each message can have its own background and text colour. A message shown on
  its own (the only message, or the current one when rotating) colours the
  whole bar; in the ticker and banner it is drawn as a coloured block.
- Link type per message: no link, link to a page, or image in a pop-up, with a
  "Choose image" button for the media library.

### 1.0.0
- First version.
