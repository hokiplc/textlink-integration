<?php
/**
 * Plugin Name: TextLink Integration
 * Plugin URI: https://hokiltd.com
 * Description: Simple WordPress integration with TextLink SMS service for form reminders and chat agents
 * Version: 1.0.5
 * Author: Alex Porter / Hoki Limited
 * Author URI: https://hokiltd.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: textlink-integration
 * Domain Path: /languages
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TEXTLINK_VERSION', '1.0.0');
define('TEXTLINK_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TEXTLINK_PLUGIN_URL', plugin_dir_url(__FILE__));
define('TEXTLINK_PLUGIN_FILE', __FILE__);

/**
 * Main TextLink Integration Class
 */
class TextLink_Integration {
    
    /**
     * Instance of this class
     */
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
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        require_once TEXTLINK_PLUGIN_DIR . 'includes/class-textlink-api.php';
        require_once TEXTLINK_PLUGIN_DIR . 'includes/class-textlink-admin.php';
        require_once TEXTLINK_PLUGIN_DIR . 'includes/class-textlink-forms.php';
        require_once TEXTLINK_PLUGIN_DIR . 'includes/class-textlink-reminders.php';
        require_once TEXTLINK_PLUGIN_DIR . 'includes/class-textlink-chat.php';
    }
    
    /**
     * Initialize WordPress hooks
     */
    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'init'));
        register_activation_hook(TEXTLINK_PLUGIN_FILE, array($this, 'activate'));
        register_deactivation_hook(TEXTLINK_PLUGIN_FILE, array($this, 'deactivate'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain('textlink-integration', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Initialize components
        TextLink_Admin::get_instance();
        TextLink_Forms::get_instance();
        TextLink_Reminders::get_instance();
        TextLink_Chat::get_instance();
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create necessary database tables if needed
        $this->create_tables();
        
        // Set default options
        if (!get_option('textlink_api_key')) {
            add_option('textlink_api_key', '');
        }
        if (!get_option('textlink_api_secret')) {
            add_option('textlink_api_secret', '');
        }
        if (!get_option('textlink_sender_id')) {
            add_option('textlink_sender_id', '');
        }
        
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Create database tables for reminders and logs
     */
    private function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Table for SMS logs
        $table_logs = $wpdb->prefix . 'textlink_logs';
        $sql_logs = "CREATE TABLE IF NOT EXISTS $table_logs (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            recipient varchar(20) NOT NULL,
            message text NOT NULL,
            status varchar(20) NOT NULL,
            message_id varchar(100),
            sent_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY recipient (recipient),
            KEY status (status),
            KEY sent_at (sent_at)
        ) $charset_collate;";
        
        // Table for scheduled reminders
        $table_reminders = $wpdb->prefix . 'textlink_reminders';
        $sql_reminders = "CREATE TABLE IF NOT EXISTS $table_reminders (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            recipient varchar(20) NOT NULL,
            message text NOT NULL,
            scheduled_at datetime NOT NULL,
            status varchar(20) DEFAULT 'pending',
            form_id bigint(20),
            user_id bigint(20),
            metadata text,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            sent_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY scheduled_at (scheduled_at),
            KEY status (status),
            KEY form_id (form_id)
        ) $charset_collate;";
        
        // Table for chat conversations
        $table_conversations = $wpdb->prefix . 'textlink_conversations';
        $sql_conversations = "CREATE TABLE IF NOT EXISTS $table_conversations (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            phone_number varchar(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY phone_number (phone_number),
            KEY updated_at (updated_at)
        ) $charset_collate;";
        
        // Table for chat messages
        $table_messages = $wpdb->prefix . 'textlink_messages';
        $sql_messages = "CREATE TABLE IF NOT EXISTS $table_messages (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            conversation_id bigint(20) NOT NULL,
            direction varchar(10) NOT NULL,
            message text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY conversation_id (conversation_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_logs);
        dbDelta($sql_reminders);
        dbDelta($sql_conversations);
        dbDelta($sql_messages);
    }
}

/**
 * Initialize the plugin
 */
function textlink_integration() {
    return TextLink_Integration::get_instance();
}

// Start the plugin
textlink_integration();
