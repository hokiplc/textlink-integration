<?php
/**
 * TextLink Admin Class
 * Handles admin interface and settings
 */

if (!defined('ABSPATH')) {
    exit;
}

class TextLink_Admin {
    
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_textlink_test_connection', array($this, 'ajax_test_connection'));
        add_action('wp_ajax_textlink_send_test_sms', array($this, 'ajax_send_test_sms'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'TextLink Integration',
            'TextLink',
            'manage_options',
            'textlink-integration',
            array($this, 'render_settings_page'),
            'dashicons-email-alt',
            80
        );
        
        add_submenu_page(
            'textlink-integration',
            'Settings',
            'Settings',
            'manage_options',
            'textlink-integration',
            array($this, 'render_settings_page')
        );
        
        add_submenu_page(
            'textlink-integration',
            'Logs',
            'Logs',
            'manage_options',
            'textlink-logs',
            array($this, 'render_logs_page')
        );
        
        add_submenu_page(
            'textlink-integration',
            'Reminders',
            'Reminders',
            'manage_options',
            'textlink-reminders',
            array($this, 'render_reminders_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('textlink_settings', 'textlink_api_key');
        register_setting('textlink_settings', 'textlink_api_secret');
        register_setting('textlink_settings', 'textlink_api_base_url');
        register_setting('textlink_settings', 'textlink_sender_id');
        register_setting('textlink_settings', 'textlink_default_country_code');
        register_setting('textlink_settings', 'textlink_enable_logging');
        register_setting('textlink_settings', 'textlink_enable_reminders');
        register_setting('textlink_settings', 'textlink_enable_chat');
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'textlink') === false) {
            return;
        }
        
        wp_enqueue_style(
            'textlink-admin',
            TEXTLINK_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            TEXTLINK_VERSION
        );
        
        wp_enqueue_script(
            'textlink-admin',
            TEXTLINK_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            TEXTLINK_VERSION,
            true
        );
        
        wp_localize_script('textlink-admin', 'textlinkAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('textlink_admin')
        ));
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle form submission
        if (isset($_POST['textlink_settings_submit'])) {
            check_admin_referer('textlink_settings_action', 'textlink_settings_nonce');
            
            update_option('textlink_api_key', sanitize_text_field($_POST['textlink_api_key']));
            update_option('textlink_api_secret', sanitize_text_field($_POST['textlink_api_secret']));
            update_option('textlink_api_base_url', esc_url_raw($_POST['textlink_api_base_url']));
            update_option('textlink_sender_id', sanitize_text_field($_POST['textlink_sender_id']));
            update_option('textlink_default_country_code', sanitize_text_field($_POST['textlink_default_country_code']));
            update_option('textlink_enable_logging', isset($_POST['textlink_enable_logging']) ? 1 : 0);
            update_option('textlink_enable_reminders', isset($_POST['textlink_enable_reminders']) ? 1 : 0);
            update_option('textlink_enable_chat', isset($_POST['textlink_enable_chat']) ? 1 : 0);
            
            echo '<div class="notice notice-success"><p>Settings saved successfully.</p></div>';
        }
        
        include TEXTLINK_PLUGIN_DIR . 'admin/settings-page.php';
    }
    
    /**
     * Render logs page
     */
    public function render_logs_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_logs';
        
        // Pagination
        $per_page = 50;
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset = ($page - 1) * $per_page;
        
        $total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        $logs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        ));
        
        include TEXTLINK_PLUGIN_DIR . 'admin/logs-page.php';
    }
    
    /**
     * Render reminders page
     */
    public function render_reminders_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        // Pagination
        $per_page = 50;
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset = ($page - 1) * $per_page;
        
        $total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table");
        $reminders = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table ORDER BY scheduled_at DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        ));
        
        include TEXTLINK_PLUGIN_DIR . 'admin/reminders-page.php';
    }
    
    /**
     * AJAX test connection
     */
    public function ajax_test_connection() {
        check_ajax_referer('textlink_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $api = TextLink_API::get_instance();
        $result = $api->test_connection();
        
        if ($result['success']) {
            wp_send_json_success('Connection successful! Balance: ' . ($result['data']['balance'] ?? 'N/A'));
        } else {
            wp_send_json_error($result['error']);
        }
    }
    
    /**
     * AJAX send test SMS
     */
    public function ajax_send_test_sms() {
        check_ajax_referer('textlink_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $phone = sanitize_text_field($_POST['phone']);
        $message = sanitize_textarea_field($_POST['message']);
        
        if (empty($phone) || empty($message)) {
            wp_send_json_error('Phone number and message are required');
        }
        
        $api = TextLink_API::get_instance();
        $result = $api->send_sms($phone, $message);
        
        if ($result['success']) {
            wp_send_json_success('Test SMS sent successfully!');
        } else {
            wp_send_json_error($result['error']);
        }
    }
}
