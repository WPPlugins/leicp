<?php
/**
 * Plugin Name: LeICP
 * Plugin URI: https://www.laojiang.me/leicp.html
 * Description: China ICP filing helper: overlay the homepage for visitors while keeping original HTML and title for search engines. Not a Coming Soon or Maintenance Mode plugin.
 * Version: 1.3.1
 * Author: 老蒋和他的伙伴们
 * Author URI: https://www.laojiang.me
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: leicp
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('LEICP_VERSION', '1.3.1');
define('LEICP_PLUGIN_URL', plugin_dir_url(__FILE__));

register_activation_hook(__FILE__, 'leicp_activate');
register_uninstall_hook(__FILE__, 'leicp_uninstall');

/**
 * Default option values (single source of truth).
 *
 * @return array
 */
function leicp_get_default_options() {
    // 字面量默认值，勿在此使用 __()：本函数会在 plugins_loaded / 激活钩子等 init 之前执行，会触发 WP 6.7+ 过早加载文本域提示。
    return array(
        'enabled'            => false,
        'admin_sees_overlay' => false,
        'notice_title'       => '网站备案中',
        'notice_content'     => '本站正在进行ICP备案，请稍后访问。',
        'overlay_color'      => '#ffffff',
        'page_title'         => 'www.example.com',
    );
}

/**
 * Merge saved options with defaults and allow filtering.
 *
 * @return array
 */
function leicp_get_options() {
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $stored = get_option('leicp_options', array());
    if (!is_array($stored)) {
        $stored = array();
    }
    $options = wp_parse_args($stored, leicp_get_default_options());

    /**
     * Filters plugin options after merging with defaults.
     *
     * @param array $options Options.
     */
    $cache = apply_filters('leicp_options', $options);

    return $cache;
}

/**
 * Whether the overlay should display on the current request.
 *
 * @return bool
 */
function leicp_should_show_overlay() {
    static $decision = null;

    if ($decision !== null) {
        return $decision;
    }

    if (!is_front_page()) {
        $decision = false;
        return $decision;
    }

    $options = leicp_get_options();
    if (empty($options['enabled'])) {
        $decision = false;
        return $decision;
    }

    if (current_user_can('manage_options') && empty($options['admin_sees_overlay'])) {
        $decision = false;
        return $decision;
    }

    /**
     * Filters whether to show the ICP overlay on the front page.
     *
     * @param bool  $show    Whether to show overlay.
     * @param array $options Plugin options.
     */
    $decision = (bool) apply_filters('leicp_should_show_overlay', true, $options);

    return $decision;
}

/**
 * Resolve the browser / document title used while overlay is active.
 *
 * @param array $options Plugin options.
 * @return string
 */
function leicp_get_overlay_document_title($options = null) {
    if ($options === null) {
        $options = leicp_get_options();
    }

    $title = isset($options['page_title']) ? trim((string) $options['page_title']) : '';
    if ($title !== '') {
        return $title;
    }

    return __('网站备案中', 'leicp');
}

function leicp_activate() {
    $defaults = leicp_get_default_options();
    $existing = get_option('leicp_options', array());
    if (!is_array($existing)) {
        $existing = array();
    }
    add_option('leicp_options', wp_parse_args($existing, $defaults));
}

function leicp_uninstall() {
    delete_option('leicp_options');
}

/**
 * Add missing keys after plugin updates (activation does not re-run on upload).
 */
function leicp_maybe_merge_defaults() {
    $stored = get_option('leicp_options', array());
    if (!is_array($stored)) {
        $stored = array();
    }
    $defaults = leicp_get_default_options();
    $missing  = false;
    foreach (array_keys($defaults) as $key) {
        if (!array_key_exists($key, $stored)) {
            $missing = true;
            break;
        }
    }
    if ($missing) {
        update_option('leicp_options', wp_parse_args($stored, $defaults));
    }
}

add_action('plugins_loaded', 'leicp_maybe_merge_defaults', 5);

add_action('admin_menu', 'leicp_add_admin_menu');

function leicp_add_admin_menu() {
    add_options_page(
        __('LeICP 设置', 'leicp'),
        __('LeICP 设置', 'leicp'),
        'manage_options',
        'leicp',
        'leicp_options_page'
    );
}

add_action('admin_init', 'leicp_settings_init');

/**
 * Sanitize all options on save.
 *
 * @param array $input Raw input.
 * @return array
 */
function leicp_sanitize_options($input) {
    $defaults = leicp_get_default_options();
    $prev     = get_option('leicp_options', array());
    if (!is_array($prev)) {
        $prev = array();
    }
    $prev = wp_parse_args($prev, $defaults);

    if (!is_array($input)) {
        return $prev;
    }

    $out = array();

    $out['enabled'] = !empty($input['enabled']) && (string) $input['enabled'] === '1';
    $out['admin_sees_overlay'] = !empty($input['admin_sees_overlay']) && (string) $input['admin_sees_overlay'] === '1';

    $out['notice_title'] = isset($input['notice_title'])
        ? sanitize_text_field(wp_unslash($input['notice_title']))
        : $prev['notice_title'];

    if (isset($input['notice_content'])) {
        $out['notice_content'] = sanitize_textarea_field(wp_unslash($input['notice_content']));
    } else {
        $out['notice_content'] = $prev['notice_content'];
    }

    if (isset($input['overlay_color'])) {
        $hex = sanitize_hex_color(wp_unslash($input['overlay_color']));
        $out['overlay_color'] = $hex ? $hex : '#ffffff';
    } else {
        $out['overlay_color'] = $prev['overlay_color'];
    }

    $out['page_title'] = isset($input['page_title'])
        ? sanitize_text_field(wp_unslash($input['page_title']))
        : $prev['page_title'];

    return $out;
}

function leicp_settings_init() {
    register_setting(
        'leicp',
        'leicp_options',
        array(
            'type'              => 'array',
            'description'       => 'LeICP plugin settings.',
            'sanitize_callback' => 'leicp_sanitize_options',
            'default'           => leicp_get_default_options(),
            'show_in_rest'      => false,
        )
    );

    add_settings_section(
        'leicp_section',
        __('备案设置', 'leicp'),
        'leicp_section_callback',
        'leicp'
    );

    add_settings_field(
        'leicp_enabled',
        __('启用备案遮罩', 'leicp'),
        'leicp_enabled_render',
        'leicp',
        'leicp_section'
    );

    add_settings_field(
        'leicp_admin_sees_overlay',
        __('管理员也显示遮罩', 'leicp'),
        'leicp_admin_sees_overlay_render',
        'leicp',
        'leicp_section'
    );

    add_settings_field(
        'leicp_notice_title',
        __('提示标题', 'leicp'),
        'leicp_notice_title_render',
        'leicp',
        'leicp_section'
    );

    add_settings_field(
        'leicp_notice_content',
        __('提示内容', 'leicp'),
        'leicp_notice_content_render',
        'leicp',
        'leicp_section'
    );

    add_settings_field(
        'leicp_overlay_color',
        __('遮罩颜色', 'leicp'),
        'leicp_overlay_color_render',
        'leicp',
        'leicp_section'
    );

    add_settings_field(
        'leicp_page_title',
        __('网站标题', 'leicp'),
        'leicp_page_title_render',
        'leicp',
        'leicp_section'
    );
}

function leicp_section_callback() {
    echo esc_html__('配置网站备案期间的显示设置。访客将看到备案提示遮罩；网站仍保持在线，首页源码与原标题保持不变。默认情况下，具有「管理选项」权限的登录用户访问首页不会看到遮罩，便于维护；勾选「管理员也显示遮罩」后可预览备案页效果。', 'leicp');
}

function leicp_enabled_render() {
    $options = leicp_get_options();
    ?>
    <input type="hidden" name="leicp_options[enabled]" value="0" />
    <label>
        <input type="checkbox" name="leicp_options[enabled]" value="1" <?php checked(!empty($options['enabled'])); ?> />
        <?php echo esc_html__('开启后仅对网站首页显示备案提示遮罩', 'leicp'); ?>
    </label>
    <?php
}

function leicp_admin_sees_overlay_render() {
    $options = leicp_get_options();
    ?>
    <input type="hidden" name="leicp_options[admin_sees_overlay]" value="0" />
    <label>
        <input type="checkbox" name="leicp_options[admin_sees_overlay]" value="1" <?php checked(!empty($options['admin_sees_overlay'])); ?> />
        <?php echo esc_html__('勾选后管理员访问首页也会看到遮罩（便于预览效果）', 'leicp'); ?>
    </label>
    <?php
}

function leicp_notice_title_render() {
    $options = leicp_get_options();
    ?>
    <input type="text" name="leicp_options[notice_title]" value="<?php echo esc_attr($options['notice_title']); ?>" class="regular-text" />
    <?php
}

function leicp_notice_content_render() {
    $options = leicp_get_options();
    ?>
    <textarea name="leicp_options[notice_content]" class="large-text" rows="5"><?php echo esc_textarea($options['notice_content']); ?></textarea>
    <?php
}

function leicp_overlay_color_render() {
    $options = leicp_get_options();
    ?>
    <input type="color" name="leicp_options[overlay_color]" value="<?php echo esc_attr($options['overlay_color']); ?>" />
    <?php
}

function leicp_page_title_render() {
    $options = leicp_get_options();
    ?>
    <input type="text" name="leicp_options[page_title]" value="<?php echo esc_attr($options['page_title']); ?>" class="regular-text" />
    <p class="description"><?php echo esc_html__('首页遮罩生效时，通过 document.title 修改浏览器标签标题；原页面源码中的 &lt;title&gt; 保持不变，便于搜索引擎抓取。', 'leicp'); ?></p>
    <?php
}

function leicp_admin_enqueue_assets($hook_suffix) {
    if ((string) $hook_suffix !== 'settings_page_leicp') {
        return;
    }

    wp_enqueue_style(
        'leicp-admin',
        LEICP_PLUGIN_URL . 'assets/leicp-admin.css',
        array(),
        LEICP_VERSION
    );
}

add_action('admin_enqueue_scripts', 'leicp_admin_enqueue_assets');

function leicp_options_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $wechat_qr_url = LEICP_PLUGIN_URL . 'assets/images/wechat.png';
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('LeICP 设置', 'leicp'); ?></h1>
        <p>
            <?php echo esc_html__('设置 ICP 备案期间网站首页遮罩参数。', 'leicp'); ?>
            <a href="https://www.laojiang.me/leicp.html" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('插件介绍', 'leicp'); ?></a>
            <?php echo esc_html__('（公众号：老蒋朋友圈）', 'leicp'); ?>
        </p>
        <form action="options.php" method="post">
            <?php
            settings_fields('leicp');
            do_settings_sections('leicp');
            submit_button();
            ?>
        </form>
        <div class="leicp-admin-footer">
            <img
                src="<?php echo esc_url($wechat_qr_url); ?>"
                alt="<?php echo esc_attr__('老蒋朋友圈公众号二维码', 'leicp'); ?>"
                class="leicp-admin-footer__qr"
                loading="lazy"
            />
            <p class="leicp-admin-footer__tagline"><?php echo esc_html__('关注「老蒋朋友圈」 聊 网站、运营、创业、AI', 'leicp'); ?></p>
            <p class="leicp-admin-footer__copyright">
                2026 &copy;
                <a href="https://www.laojiang.me/" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('老蒋工作室', 'leicp'); ?></a>
                &middot;
                <?php echo esc_html__('公众号：老蒋朋友圈 / QQ群：747209849', 'leicp'); ?>
            </p>
        </div>
    </div>
    <?php
}

/**
 * Add body class when overlay is active.
 *
 * @param array $classes Body classes.
 * @return array
 */
function leicp_body_class($classes) {
    if (leicp_should_show_overlay()) {
        $classes[] = 'leicp-overlay-active';
    }
    return $classes;
}

add_filter('body_class', 'leicp_body_class');

/**
 * Enqueue overlay assets only when the overlay is active on the front page.
 */
function leicp_enqueue_overlay_assets() {
    if (!leicp_should_show_overlay()) {
        return;
    }

    $options = leicp_get_options();

    wp_enqueue_style(
        'leicp-overlay',
        LEICP_PLUGIN_URL . 'assets/leicp-overlay.css',
        array(),
        LEICP_VERSION
    );

    $color = !empty($options['overlay_color']) ? $options['overlay_color'] : '#ffffff';
    wp_add_inline_style(
        'leicp-overlay',
        '.leicp-overlay { background-color: ' . esc_attr($color) . '; }'
    );

    wp_enqueue_script(
        'leicp-overlay',
        LEICP_PLUGIN_URL . 'assets/leicp-overlay.js',
        array(),
        LEICP_VERSION,
        true
    );

    wp_localize_script(
        'leicp-overlay',
        'leicpOverlay',
        array(
            'title' => leicp_get_overlay_document_title($options),
        )
    );
}

add_action('wp_enqueue_scripts', 'leicp_enqueue_overlay_assets');

/**
 * Print overlay markup in footer while keeping original homepage HTML and <title> intact.
 */
function leicp_print_overlay_markup() {
    if (!leicp_should_show_overlay()) {
        return;
    }

    $options  = leicp_get_options();
    $title_id = 'leicp-notice-heading';

    /**
     * Fires before the overlay markup is printed.
     *
     * @param array $options Plugin options.
     */
    do_action('leicp_before_overlay', $options);
    ?>
    <div
        class="leicp-overlay"
        role="dialog"
        aria-modal="true"
        aria-labelledby="<?php echo esc_attr($title_id); ?>"
    >
        <h1 class="leicp-notice-title" id="<?php echo esc_attr($title_id); ?>"><?php echo esc_html($options['notice_title']); ?></h1>
        <div class="leicp-notice-content"><?php echo nl2br(esc_html($options['notice_content'])); ?></div>
    </div>
    <?php

    /**
     * Fires after the overlay markup is printed.
     *
     * @param array $options Plugin options.
     */
    do_action('leicp_after_overlay', $options);
}

add_action('wp_footer', 'leicp_print_overlay_markup', 5);
