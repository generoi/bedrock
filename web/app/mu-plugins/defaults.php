<?php

/*
Plugin Name:  WP Defaults
Plugin URI:   https://genero.fi
Description:  Various defaults for WP
Version:      1.0.0
Author:       Genero
Author URI:   https://genero.fi/
License:      MIT License
*/

namespace Genero\Site;

if (! is_blog_installed()) {
    return;
}

/**
 * Disable dashboard browse-happy requests / widget
 */
if (is_blog_admin() && ! empty($_SERVER['HTTP_USER_AGENT'])) {
    add_filter('pre_site_transient_browser_'.md5($_SERVER['HTTP_USER_AGENT']), '__return_empty_array');
}

/**
 * Disable dashboard php version widget (avoid unecessary SQL queries and HTTP requests)
 */
if (is_blog_admin()) {
    add_filter('pre_site_transient_php_check_'.md5(phpversion()), function ($default) {
        return ['is_acceptable' => true];
    });
}

/**
 * Skip WordPress.org translation API in local development.
 *
 * Translations are installed via Composer (wp-translation-downloader). When
 * the HTTPS request fails, core calls wp_trigger_error() with E_USER_WARNING
 * under WP_DEBUG, which Acorn turns into a fatal ErrorException.
 */
if (in_array(wp_get_environment_type(), ['development', 'local'], true)) {
    add_filter('translations_api', function ($result, $type, $args) {
        return ['translations' => []];
    }, 10, 3);
}

/**
 * Disable creation of default gravityform admin notification.
 */
add_filter('gform_default_notification', '__return_false');

/**
 * Keep Gravity Forms' state token valid longer than any cache can serve a page
 * (Kinsta's s-maxage of up to a year plus 30 days of stale-while-revalidate).
 * The 48h default rejected every submission from older cached pages. Field
 * values stay signed and checked; only the token's age limit goes, which bots
 * get round by fetching a fresh page anyway.
 */
add_filter('gform_state_lifespan', fn () => 400 * DAY_IN_SECONDS);

/**
 * The same for the nonce on Gravity Forms' multi-file uploads, which are sent
 * before the form is: by default a cached page's nonce stops working after
 * 12-24h and the visitor gets "Your session has expired". Only for logged-out
 * visitors, whose nonce is shared and comes fresh with any page, so the age
 * limit protects nothing. No other nonce changes.
 */
add_filter('nonce_life', fn ($life, $action = '') => ! is_user_logged_in() && str_starts_with((string) $action, 'gform_file_upload_') ? 790 * DAY_IN_SECONDS : $life, 10, 2);

/**
 * WordPress only guarantees a nonce for half its lifetime (it accepts the
 * current and the previous half-life tick), so the nonce life above is twice
 * the longest serve. Gravity Forms' AJAX submissions carry their own nonce,
 * which the plugin caps at 3 days through gform_nonce_life rather than
 * nonce_life: a page cached longer answered "Your session has expired" on
 * submit, and refreshing served the same page again. Logged-out visitors only,
 * as above.
 */
add_filter('gform_nonce_life', fn ($life) => is_user_logged_in() ? $life : 790 * DAY_IN_SECONDS);

/**
 * Gravity Forms stores each upload's folder on disk with its entry, and a
 * deploy puts that inside the release (releases/N/web/app/uploads, linked to
 * shared/). Once the release is pruned, deleting the entry (retention, or by
 * hand) looked for the file there, didn't find it and left it in uploads. Find
 * it from its URL under the current uploads folder instead.
 */
add_filter('gform_file_path_pre_delete_file', function ($path, $url) {
    if (file_exists($path) || ! class_exists('GFFormsModel')) {
        return $path;
    }
    $root = \GFFormsModel::get_upload_url_root();

    return $root && str_starts_with((string) $url, $root)
        ? \GFFormsModel::get_upload_root().rawurldecode(substr((string) $url, strlen($root)))
        : $path;
}, 10, 2);

/**
 * Gravity Forms never empties its tmp/ folders: a file uploaded on a form that
 * is never submitted stays there, readable by anyone with its link. Delete
 * those on its daily task once no saved draft (Save and Continue) can still
 * use them.
 */
add_action('gravityforms_cron', function () {
    if (! class_exists('GFFormsModel')) {
        return;
    }
    $days = (int) apply_filters('gform_incomplete_submissions_expiration_days', 30) + 1;
    foreach (glob(\GFFormsModel::get_upload_root().'*/tmp/*') ?: [] as $file) {
        if (is_file($file) && basename($file) !== 'index.html' && filemtime($file) < time() - $days * DAY_IN_SECONDS) {
            unlink($file);
        }
    }
});

/**
 * Remove accents from media uploads
 */
add_filter('sanitize_file_name', 'remove_accents', 10, 1);

/**
 * Disable conversion of wysiwyg smilies codes to images
 */
add_filter('pre_option_use_smilies', '__return_zero', 10, 1);

/**
 * Remove emojis and smilies hooks
 */
remove_action('init', 'smilies_init', 5);
remove_filter('the_content', 'convert_smilies', 20);
remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
add_action('init', function () {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    add_filter('wp_resource_hints', function (array $urls, string $relationType) {
        if ($relationType === 'dns-prefetch') {
            $urls = array_diff($urls, [
                apply_filters('emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/'),
            ]);
        }

        return $urls;
    }, 10, 2);
});

/**
 * Don't advertise the oEmbed endpoint: crawlers follow the discovery links and
 * every request is a full REST boot that ends in a 401 for anonymous visitors.
 */
remove_action('wp_head', 'wp_oembed_add_discovery_links');

/**
 * Remove useless capital_P_dangit filter
 */
remove_filter('wp_title', 'capital_P_dangit', 11);
remove_filter('the_title', 'capital_P_dangit', 11);
remove_filter('the_content', 'capital_P_dangit', 11);
remove_filter('widget_text_content', 'capital_P_dangit', 11);
remove_filter('comment_text', 'capital_P_dangit', 31);

/**
 * Remove Yoast columns from Admin UI screen options by default.
 */
add_filter('default_hidden_columns', function () {
    $hidden[] = 'wpseo-score';
    $hidden[] = 'wpseo-score-readability';

    return $hidden;
});

/**
 * Remove yoast from Admin bar.
 */
add_action('wp_before_admin_bar_render', function () {
    global $wp_admin_bar;
    $wp_admin_bar->remove_menu('wpseo-menu');
});

/**
 * Remove yoast from dashboard.
 */
add_action('wp_dashboard_setup', function () {
    remove_meta_box('wpseo-dashboard-overview', 'dashboard', 'normal');
});

/**
 * Only show the core update nag to users who can update core.
 */
add_action('admin_head', function () {
    if (! current_user_can('update_core')) {
        remove_action('admin_notices', 'update_nag', 3);
    }
});

/**
 * Move ACF fields above other fields on taxonomy term forms.
 */
add_action('admin_enqueue_scripts', function () {
    global $wp_filter;
    $taxonomy = get_current_screen()->taxonomy;
    if (empty($wp_filter["{$taxonomy}_edit_form"]->callbacks['10'])) {
        return;
    }
    foreach ($wp_filter["{$taxonomy}_edit_form"]->callbacks['10'] as $callback) {
        if (! empty($callback['function'][0]) && $callback['function'][0] instanceof \acf_form_taxonomy) {
            remove_action("{$taxonomy}_edit_form", $callback['function']);
            add_action("{$taxonomy}_edit_form", $callback['function'], 9, 2);
            break;
        }
    }
}, 11);

/**
 * Add edit page links to admin toolbar for archives backed by a page
 * (page-for-post-type plugin, WooCommerce shop page, etc.).
 */
add_action('admin_bar_menu', function (\WP_Admin_Bar $wp_admin_bar) {
    if ($wp_admin_bar->get_node('edit')) {
        return;
    }

    $page_id = 0;

    if (function_exists('get_page_for_post_type') && is_archive() && ($page_id = get_page_for_post_type())) {
        // Page-for-post-type archives.
    } elseif (function_exists('is_shop') && function_exists('wc_get_page_id') && is_shop()) {
        $page_id = wc_get_page_id('shop');
    } else {
        return;
    }

    if (! $page_id || $page_id <= 0 || ! current_user_can('edit_post', $page_id)) {
        return;
    }

    $post_type_object = get_post_type_object(get_post_type($page_id));
    if (! $post_type_object) {
        return;
    }

    $wp_admin_bar->add_node([
        'id' => 'edit',
        'title' => $post_type_object->labels->edit_item,
        'href' => get_edit_post_link($page_id, 'url'),
    ]);
}, 100);

/**
 * Show Environment in Admin Bar color is backwards from a clients perspective
 */
add_action('wp_enqueue_scripts', __NAMESPACE__.'\\shc_styling', 11);
add_action('admin_enqueue_scripts', __NAMESPACE__.'\\shc_styling', 11);

function shc_styling()
{
    $styles = '
        #wpadminbar .ab-top-menu .shc-show-env.prod .ab-item,
        #wpadminbar .ab-top-menu .shc-show-env.prod:hover .ab-item {
            background-color: #46b450;
        }
        #wpadminbar .ab-top-menu .shc-show-env.dev .ab-item,
        #wpadminbar .ab-top-menu .shc-show-env.dev:hover .ab-item {
            background-color: #dc3232;
        }
    ';
    wp_add_inline_style('shc-show-env', $styles);
}

add_action('shc_show_env_id_env', function () {
    return match (wp_get_environment_type()) {
        'local' => ['Local', 'dev'],
        'development' => ['Dev', 'dev'],
        'production' => ['Prod', 'prod'],
        'staging' => ['Staging', 'staging'],
    };
});

/**
 * @see https://github.com/roots/acorn/issues/198#issuecomment-1365942893
 */
add_action('admin_footer', function () {
    $isGravityFormsEditPage = isset($_GET['page']) && $_GET['page'] === 'gf_edit_forms';
    if (! $isGravityFormsEditPage) {
        return;
    }
    ?>
    <script>
    function MaybeAddSaveLinkMergeTag(mergeTags, elementId, hideAllFields, excludeFieldTypes, isPrepop, option) {
        const eventSelectEl = document.querySelector('select[name="_gform_setting_event"]');
        if (!eventSelectEl) {
            return mergeTags;
        }
        var event = eventSelectEl.value;
        if (event === 'form_saved' || event === 'form_save_email_requested') {
            mergeTags['other'].tags.push({
                tag: '{save_link}',
                label: <?php echo json_encode(esc_html__('Save & Continue Link', 'gravityforms')); ?>
            });
            mergeTags['other'].tags.push({
                tag: '{save_token}',
                label: <?php echo json_encode(esc_html__('Save & Continue Token', 'gravityforms')); ?>
            });
        }
        return mergeTags;
    }
    </script>
    <?php
});

/**
 * Default Postmark sender address when Postmark is enabled without one.
 *
 * Enabling Postmark (especially on a multisite subsite) without filling in
 * sender_address sends an empty From header and fails with Postmark API 422
 * ("Invalid 'From' value"). Fall back to POSTMARK_SENDER_ADDRESS, the main
 * site's configured sender_address, or no-reply@<root-domain>.
 */
add_filter('option_postmark_settings', function ($settings) {
    $decoded = json_decode((string) $settings, true);
    if (! is_array($decoded) || empty($decoded['enabled']) || trim((string) ($decoded['sender_address'] ?? '')) !== '') {
        return $settings;
    }

    $sender = trim((string) env('POSTMARK_SENDER_ADDRESS'));
    if ($sender === '' && is_multisite() && get_current_blog_id() !== get_main_site_id()) {
        $main = json_decode((string) get_blog_option(get_main_site_id(), 'postmark_settings'), true);
        if (is_array($main)) {
            $sender = trim((string) ($main['sender_address'] ?? ''));
        }
    }
    if ($sender === '') {
        $host = preg_replace('/^www\./i', '', (string) wp_parse_url(network_home_url(), PHP_URL_HOST));
        if ($host !== '') {
            $sender = 'no-reply@'.$host;
        }
    }

    if ($sender === '') {
        return $settings;
    }

    $decoded['sender_address'] = $sender;
    $decoded['force_from'] = 1;

    return wp_json_encode($decoded);
});
