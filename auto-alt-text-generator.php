<?php

/**
 * Plugin Name: Auto Alt Text Generator
 * Plugin URI: https://adityadhiman.live/auto-alt-text-generator
 * Description: Automatically generate SEO-optimized alt text for images in WordPress to improve Image SEO, Accessibility, and Google ranking.
 * Version: 1.0.0
 * Author: Aditya Dhiman
 * Author URI: https://adityadhiman.live
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: auto-alt-text-generator
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.4
 */

// Prevent direct access to this file
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AATG_VERSION', '1.0.0');
define('AATG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AATG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AATG_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class Auto_Alt_Text_Generator
{

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Default settings
     */
    private $default_settings = array(
        'auto_generate' => 1,
        'generation_method' => 'filename',
        'max_alt_length' => 120,
        'remove_numbers' => 0,
        'woocommerce_support' => 0,
    );

    /**
     * Get singleton instance
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct()
    {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks()
    {
        // Activation/Deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Init hook
        add_action('init', array($this, 'init'));

        // Admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Auto generate alt text on image upload
        add_filter('wp_generate_attachment_metadata', array($this, 'generate_alt_on_upload'), 10, 2);

        // Post save hook for SEO scoring
        add_action('save_post', array($this, 'calculate_post_seo_score'), 10, 2);

        // AJAX handlers
        add_action('wp_ajax_aatg_scan_images', array($this, 'ajax_scan_images'));
        add_action('wp_ajax_aatg_generate_alt', array($this, 'ajax_generate_alt'));
        add_action('wp_ajax_aatg_apply_alt', array($this, 'ajax_apply_alt'));
        add_action('wp_ajax_aatg_get_stats', array($this, 'ajax_get_stats'));
        add_action('wp_ajax_aatg_check_post_images', array($this, 'ajax_check_post_images'));

        // Admin notices
        add_action('admin_notices', array($this, 'admin_notices'));
    }

    /**
     * Plugin activation
     */
    public function activate()
    {
        // Set default options
        $options = get_option('aatg_settings', array());
        $options = wp_parse_args($options, $this->default_settings);
        update_option('aatg_settings', $options);

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate()
    {
        flush_rewrite_rules();
    }

    /**
     * Initialize plugin
     */
    public function init()
    {
        // Load text domain for internationalization
        load_plugin_textdomain(
            'auto-alt-text-generator',
            false,
            dirname(AATG_PLUGIN_BASENAME) . '/languages'
        );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        add_menu_page(
            __('Auto Alt Text Generator', 'auto-alt-text-generator'),
            __('Auto Alt Text', 'auto-alt-text-generator'),
            'manage_options',
            'auto-alt-text-generator',
            array($this, 'render_dashboard'),
            'dashicons-format-image',
            100
        );

        add_submenu_page(
            'auto-alt-text-generator',
            __('Dashboard', 'auto-alt-text-generator'),
            __('Dashboard', 'auto-alt-text-generator'),
            'manage_options',
            'auto-alt-text-generator',
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            'auto-alt-text-generator',
            __('Bulk Generator', 'auto-alt-text-generator'),
            __('Bulk Generator', 'auto-alt-text-generator'),
            'manage_options',
            'auto-alt-text-generator-bulk',
            array($this, 'render_bulk_generator')
        );

        add_submenu_page(
            'auto-alt-text-generator',
            __('Settings', 'auto-alt-text-generator'),
            __('Settings', 'auto-alt-text-generator'),
            'manage_options',
            'auto-alt-text-generator-settings',
            array($this, 'render_settings')
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook)
    {
        // Only load on our plugin pages
        $screen = get_current_screen();
        if (strpos($screen->base, 'auto-alt-text-generator') === false) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'aatg-admin-style',
            AATG_PLUGIN_URL . 'assets/css/style.css',
            array(),
            AATG_VERSION
        );

        // JS
        wp_enqueue_script(
            'aatg-admin-script',
            AATG_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            AATG_VERSION,
            true
        );

        // Localize script for AJAX
        wp_localize_script('aatg-admin-script', 'aatg_vars', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('aatg_nonce'),
            'strings' => array(
                'scanning' => __('Scanning images...', 'auto-alt-text-generator'),
                'generating' => __('Generating alt text...', 'auto-alt-text-generator'),
                'applying' => __('Applying changes...', 'auto-alt-text-generator'),
                'success' => __('Success!', 'auto-alt-text-generator'),
                'error' => __('Error occurred', 'auto-alt-text-generator'),
                'confirm_apply' => __('Are you sure you want to apply these changes?', 'auto-alt-text-generator'),
            )
        ));
    }

    /**
     * Generate alt text on image upload
     */
    public function generate_alt_on_upload($metadata, $attachment_id)
    {
        $settings = get_option('aatg_settings', $this->default_settings);

        // Check if auto generate is enabled
        if (!isset($settings['auto_generate']) || !$settings['auto_generate']) {
            return $metadata;
        }

        // Get attachment post
        $attachment = get_post($attachment_id);
        if (!$attachment || $attachment->post_type !== 'attachment') {
            return $metadata;
        }

        // Check if it's an image
        $mime_type = get_post_mime_type($attachment_id);
        if (!preg_match('/^image\//', $mime_type)) {
            return $metadata;
        }

        // Check if alt text already exists
        $current_alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
        if (!empty($current_alt)) {
            return $metadata;
        }

        // Generate alt text
        $alt_text = $this->generate_alt_text($attachment_id, $settings);

        // Update alt text
        if (!empty($alt_text)) {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt_text);
        }

        return $metadata;
    }

    /**
     * Generate alt text for an attachment
     */
    public function generate_alt_text($attachment_id, $settings = array())
    {
        if (empty($settings)) {
            $settings = get_option('aatg_settings', $this->default_settings);
        }

        $attachment = get_post($attachment_id);
        if (!$attachment) {
            return '';
        }

        $alt_text = '';
        $method = isset($settings['generation_method']) ? $settings['generation_method'] : 'filename';
        $max_length = isset($settings['max_alt_length']) ? intval($settings['max_alt_length']) : 120;
        $remove_numbers = isset($settings['remove_numbers']) ? $settings['remove_numbers'] : 0;

        // WooCommerce support
        if (isset($settings['woocommerce_support']) && $settings['woocommerce_support']) {
            $product_id = get_post_meta($attachment_id, '_attached_to', true);
            if (!$product_id) {
                // Check if attached to any product
                global $wpdb;
                $product_id = $wpdb->get_var($wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %d",
                    $attachment_id
                ));
            }

            if ($product_id && get_post_type($product_id) === 'product') {
                $product = wc_get_product($product_id);
                if ($product) {
                    $alt_text = $product->get_name();

                    // Get product attributes
                    $attributes = $product->get_attributes();
                    if (!empty($attributes)) {
                        $attr_texts = array();
                        foreach ($attributes as $attribute) {
                            if ($attribute->get_visible()) {
                                $attr_texts[] = $attribute->get_options()[0] ?? '';
                            }
                        }
                        $attr_texts = array_filter($attr_texts);
                        if (!empty($attr_texts)) {
                            $alt_text .= ' ' . implode(' ', $attr_texts);
                        }
                    }
                }
            }
        }

        // If WooCommerce didn't provide alt text, use selected method
        if (empty($alt_text)) {
            switch ($method) {
                case 'title':
                    // Use WordPress title if available
                    $title = get_the_title($attachment_id);
                    if (!empty($title) && $title !== $attachment->post_name) {
                        $alt_text = $title;
                    } else {
                        $alt_text = $this->clean_filename($attachment->post_name, $remove_numbers);
                    }
                    break;

                case 'filename':
                default:
                    $alt_text = $this->clean_filename($attachment->post_name, $remove_numbers);
                    break;
            }
        }

        // Trim to max length
        if (mb_strlen($alt_text) > $max_length) {
            $alt_text = mb_substr($alt_text, 0, $max_length);
            // Try to end at a complete word
            $last_space = mb_strrpos($alt_text, ' ');
            if ($last_space > $max_length * 0.7) {
                $alt_text = mb_substr($alt_text, 0, $last_space);
            }
        }

        return trim($alt_text);
    }

    /**
     * Clean filename to create readable alt text
     */
    private function clean_filename($filename, $remove_numbers = 0)
    {
        // Get filename without extension
        $filename = pathinfo($filename, PATHINFO_FILENAME);

        // Replace dashes and underscores with spaces
        $filename = str_replace(array('-', '_'), ' ', $filename);

        // Remove numbers if option is enabled
        if ($remove_numbers) {
            $filename = preg_replace('/\d+/', '', $filename);
        }

        // Remove special characters
        $filename = preg_replace('/[^\w\s-]/', '', $filename);

        // Clean up multiple spaces
        $filename = preg_replace('/\s+/', ' ', $filename);

        // Capitalize words
        $filename = ucwords(trim($filename));

        return $filename;
    }

    /**
     * Calculate SEO score for a post
     */
    public function calculate_post_seo_score($post_id, $post)
    {
        // Skip autosave and revisions
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (wp_is_post_revision($post_id)) {
            return;
        }

        // Get all images in post content
        $images = $this->get_images_in_content($post->post_content);

        if (empty($images)) {
            delete_post_meta($post_id, '_aatg_seo_score');
            return;
        }

        $images_with_alt = 0;
        $total_images = count($images);

        foreach ($images as $image) {
            $attachment_id = $this->get_attachment_id_by_url($image['src']);
            if ($attachment_id) {
                $alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
                if (!empty(trim($alt))) {
                    $images_with_alt++;
                }
            }
        }

        $score = round(($images_with_alt / $total_images) * 100);

        update_post_meta($post_id, '_aatg_seo_score', array(
            'score' => $score,
            'total_images' => $total_images,
            'images_with_alt' => $images_with_alt,
            'images_without_alt' => $total_images - $images_with_alt,
        ));
    }

    /**
     * Get images in post content
     */
    private function get_images_in_content($content)
    {
        $images = array();

        // Match img tags
        preg_match_all('/<img[^>]+>/i', $content, $matches);

        if (!empty($matches[0])) {
            foreach ($matches[0] as $img_tag) {
                // Get src attribute
                preg_match('/src=["\']([^"\']+)["\']/i', $img_tag, $src_match);
                // Get alt attribute
                preg_match('/alt=["\']([^"\']*)["\']/i', $img_tag, $alt_match);

                if (!empty($src_match[1])) {
                    $images[] = array(
                        'src' => $src_match[1],
                        'alt' => $alt_match[1] ?? '',
                    );
                }
            }
        }

        return $images;
    }

    /**
     * Get attachment ID by URL
     */
    private function get_attachment_id_by_url($url)
    {
        global $wpdb;

        // Try to get ID from database
        $attachment_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE guid = %s AND post_type = 'attachment'",
            $url
        ));

        if (!$attachment_id) {
            // Try with different URL formats
            $upload_dir = wp_upload_dir();
            $url = str_replace($upload_dir['baseurl'], '', $url);
            $attachment_id = $wpdb->get_var($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE guid LIKE %s AND post_type = 'attachment'",
                '%' . $wpdb->esc_like($url)
            ));
        }

        return $attachment_id ? intval($attachment_id) : 0;
    }

    /**
     * Render dashboard page
     */
    public function render_dashboard()
    {
        $stats = $this->get_stats();
        include AATG_PLUGIN_DIR . 'admin/dashboard.php';
    }

    /**
     * Render bulk generator page
     */
    public function render_bulk_generator()
    {
        include AATG_PLUGIN_DIR . 'admin/bulk-generator.php';
    }

    /**
     * Render settings page
     */
    public function render_settings()
    {
        if (isset($_POST['aatg_save_settings']) && check_admin_referer('aatg_settings_nonce')) {
            $settings = array(
                'auto_generate' => isset($_POST['auto_generate']) ? 1 : 0,
                'generation_method' => sanitize_text_field($_POST['generation_method']),
                'max_alt_length' => intval($_POST['max_alt_length']),
                'remove_numbers' => isset($_POST['remove_numbers']) ? 1 : 0,
                'woocommerce_support' => isset($_POST['woocommerce_support']) ? 1 : 0,
            );
            update_option('aatg_settings', $settings);
            echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'auto-alt-text-generator') . '</p></div>';
        }

        $settings = get_option('aatg_settings', $this->default_settings);
        include AATG_PLUGIN_DIR . 'admin/settings.php';
    }

    /**
     * Get plugin statistics
     */
    public function get_stats()
    {
        global $wpdb;

        // Total images
        $total = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} 
            WHERE post_type = 'attachment' 
            AND post_mime_type LIKE 'image/%'"
        );

        // Images with alt text
        $with_alt = $wpdb->get_var(
            "SELECT COUNT(DISTINCT pm1.post_id) FROM {$wpdb->postmeta} pm1
            INNER JOIN {$wpdb->posts} p ON p.ID = pm1.post_id
            WHERE pm1.meta_key = '_wp_attachment_image_alt'
            AND pm1.meta_value != ''
            AND p.post_type = 'attachment'
            AND p.post_mime_type LIKE 'image/%'"
        );

        // Images without alt text
        $without_alt = $total - $with_alt;

        // Calculate score
        $score = $total > 0 ? round(($with_alt / $total) * 100) : 100;

        return array(
            'total' => intval($total),
            'with_alt' => intval($with_alt),
            'without_alt' => intval($without_alt),
            'score' => $score,
        );
    }

    /**
     * AJAX: Scan images
     */
    public function ajax_scan_images()
    {
        check_ajax_referer('aatg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        global $wpdb;

        // Get images without alt text
        $images = $wpdb->get_results(
            "SELECT p.ID, p.guid, p.post_title, p.post_name, pm.meta_value as alt
            FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_attachment_image_alt'
            WHERE p.post_type = 'attachment'
            AND p.post_mime_type LIKE 'image/%'
            AND (pm.meta_value IS NULL OR pm.meta_value = '')
            ORDER BY p.ID DESC"
        );

        $results = array();
        $settings = get_option('aatg_settings', $this->default_settings);

        foreach ($images as $image) {
            $generated_alt = $this->generate_alt_text($image->ID, $settings);
            $results[] = array(
                'id' => $image->ID,
                'url' => $image->guid,
                'filename' => $image->post_name,
                'current_alt' => '',
                'generated_alt' => $generated_alt,
            );
        }

        wp_send_json_success(array(
            'count' => count($results),
            'images' => $results,
        ));
    }

    /**
     * AJAX: Generate alt text for specific images
     */
    public function ajax_generate_alt()
    {
        check_ajax_referer('aatg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $attachment_ids = isset($_POST['attachment_ids']) ? array_map('intval', $_POST['attachment_ids']) : array();

        if (empty($attachment_ids)) {
            wp_send_json_error('No images selected');
        }

        $settings = get_option('aatg_settings', $this->default_settings);
        $results = array();

        foreach ($attachment_ids as $id) {
            $generated_alt = $this->generate_alt_text($id, $settings);
            $results[$id] = $generated_alt;
        }

        wp_send_json_success($results);
    }

    /**
     * AJAX: Apply alt text to images
     */
    public function ajax_apply_alt()
    {
        check_ajax_referer('aatg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $updates = isset($_POST['updates']) ? $_POST['updates'] : array();

        if (empty($updates)) {
            wp_send_json_error('No updates to apply');
        }

        $success_count = 0;
        foreach ($updates as $update) {
            $id = intval($update['id']);
            $alt = sanitize_text_field($update['alt']);

            if ($id && !empty($alt)) {
                update_post_meta($id, '_wp_attachment_image_alt', $alt);
                $success_count++;
            }
        }

        wp_send_json_success(array(
            'message' => sprintf(__('Successfully updated %d images', 'auto-alt-text-generator'), $success_count),
            'count' => $success_count,
        ));
    }

    /**
     * AJAX: Get stats
     */
    public function ajax_get_stats()
    {
        check_ajax_referer('aatg_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $stats = $this->get_stats();
        wp_send_json_success($stats);
    }

    /**
     * AJAX: Check post images
     */
    public function ajax_check_post_images()
    {
        check_ajax_referer('aatg_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Unauthorized');
        }

        $post_id = intval($_POST['post_id']);

        if (!$post_id) {
            wp_send_json_error('Invalid post ID');
        }

        $post = get_post($post_id);
        if (!$post) {
            wp_send_json_error('Post not found');
        }

        $images = $this->get_images_in_content($post->post_content);
        $images_data = array();

        foreach ($images as $image) {
            $attachment_id = $this->get_attachment_id_by_url($image['src']);
            $alt = '';
            $has_alt = false;

            if ($attachment_id) {
                $alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
                $has_alt = !empty(trim($alt));
            }

            $images_data[] = array(
                'src' => $image['src'],
                'alt' => $alt,
                'has_alt' => $has_alt,
                'attachment_id' => $attachment_id,
            );
        }

        $total = count($images_data);
        $with_alt = count(array_filter($images_data, function ($img) {
            return $img['has_alt'];
        }));
        $score = $total > 0 ? round(($with_alt / $total) * 100) : 100;

        wp_send_json_success(array(
            'images' => $images_data,
            'total' => $total,
            'with_alt' => $with_alt,
            'without_alt' => $total - $with_alt,
            'score' => $score,
        ));
    }

    /**
     * Admin notices
     */
    public function admin_notices()
    {
        $screen = get_current_screen();

        // Only show on post edit screens
        if (!in_array($screen->base, array('post', 'post-new'))) {
            return;
        }

        global $post;
        if (!$post) {
            return;
        }

        // Check if post has images without alt
        $images = $this->get_images_in_content($post->post_content);

        if (empty($images)) {
            return;
        }

        $missing_alt = 0;
        foreach ($images as $image) {
            $attachment_id = $this->get_attachment_id_by_url($image['src']);
            if ($attachment_id) {
                $alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
                if (empty(trim($alt))) {
                    $missing_alt++;
                }
            } else {
                // External image or no attachment
                if (empty($image['alt'])) {
                    $missing_alt++;
                }
            }
        }

        if ($missing_alt > 0) {
            echo '<div class="notice notice-warning aatg-post-warning" data-post-id="' . esc_attr($post->ID) . '" data-missing="' . esc_attr($missing_alt) . '">';
            echo '<p>';
            echo '<strong>' . __('Auto Alt Text Generator:', 'auto-alt-text-generator') . '</strong> ';
            printf(
                _n(
                    '%d image is missing alt text.',
                    '%d images are missing alt text.',
                    $missing_alt,
                    'auto-alt-text-generator'
                ),
                $missing_alt
            );
            echo ' <button type="button" class="button button-small aatg-generate-now">' . __('Generate Now', 'auto-alt-text-generator') . '</button>';
            echo ' <button type="button" class="button button-small aatg-ignore-warning">' . __('Ignore', 'auto-alt-text-generator') . '</button>';
            echo '</p>';
            echo '</div>';
        }
    }
}

// Initialize the plugin
function AATG()
{
    return Auto_Alt_Text_Generator::get_instance();
}

// Start the plugin
AATG();
