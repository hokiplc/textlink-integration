<?php
/**
 * TextLink Reminders Class
 * Handles scheduling and sending of reminder SMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TextLink_Reminders {
    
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
        // Schedule cron job for processing reminders
        add_action('init', array($this, 'schedule_cron'));
        add_action('textlink_process_reminders', array($this, 'process_reminders'));
        
        // Add AJAX handlers for manual reminder creation
        add_action('wp_ajax_textlink_create_reminder', array($this, 'ajax_create_reminder'));
    }
    
    /**
     * Schedule cron job
     */
    public function schedule_cron() {
        if (!wp_next_scheduled('textlink_process_reminders')) {
            wp_schedule_event(time(), 'hourly', 'textlink_process_reminders');
        }
    }
    
    /**
     * Process pending reminders
     */
    public function process_reminders() {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        // Get reminders that are due
        $reminders = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
            WHERE status = 'pending' 
            AND scheduled_at <= %s 
            ORDER BY scheduled_at ASC 
            LIMIT 100",
            current_time('mysql')
        ));
        
        $api = TextLink_API::get_instance();
        
        foreach ($reminders as $reminder) {
            // Send SMS
            $result = $api->send_sms($reminder->recipient, $reminder->message);
            
            // Update reminder status
            $status = $result['success'] ? 'sent' : 'failed';
            
            $wpdb->update(
                $table,
                array(
                    'status' => $status,
                    'sent_at' => current_time('mysql')
                ),
                array('id' => $reminder->id),
                array('%s', '%s'),
                array('%d')
            );
            
            // Fire action hook for extensions
            do_action('textlink_reminder_processed', $reminder, $result);
        }
    }
    
    /**
     * Schedule a reminder
     * 
     * @param string $recipient Phone number
     * @param string $message Message content
     * @param mixed $delay Delay in minutes or specific datetime
     * @param array $metadata Additional metadata
     * @return int|false Reminder ID or false on failure
     */
    public static function schedule_reminder($recipient, $message, $delay, $metadata = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        // Calculate scheduled time
        if (is_numeric($delay)) {
            // Delay in minutes
            $scheduled_at = date('Y-m-d H:i:s', strtotime('+' . intval($delay) . ' minutes'));
        } else {
            // Specific datetime
            $scheduled_at = date('Y-m-d H:i:s', strtotime($delay));
        }
        
        // Prepare metadata
        $metadata_json = json_encode($metadata);
        
        $result = $wpdb->insert(
            $table,
            array(
                'recipient' => $recipient,
                'message' => $message,
                'scheduled_at' => $scheduled_at,
                'status' => 'pending',
                'form_id' => isset($metadata['form_id']) ? $metadata['form_id'] : null,
                'user_id' => get_current_user_id(),
                'metadata' => $metadata_json
            ),
            array('%s', '%s', '%s', '%s', '%d', '%d', '%s')
        );
        
        return $result ? $wpdb->insert_id : false;
    }
    
    /**
     * Cancel a reminder
     * 
     * @param int $reminder_id Reminder ID
     * @return bool Success status
     */
    public static function cancel_reminder($reminder_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        $result = $wpdb->update(
            $table,
            array('status' => 'cancelled'),
            array('id' => $reminder_id),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Get reminder by ID
     * 
     * @param int $reminder_id Reminder ID
     * @return object|null Reminder object or null
     */
    public static function get_reminder($reminder_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $reminder_id
        ));
    }
    
    /**
     * Get reminders by criteria
     * 
     * @param array $args Query arguments
     * @return array Array of reminder objects
     */
    public static function get_reminders($args = array()) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        $defaults = array(
            'status' => '',
            'form_id' => '',
            'user_id' => '',
            'limit' => 50,
            'offset' => 0,
            'orderby' => 'scheduled_at',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = array('1=1');
        
        if (!empty($args['status'])) {
            $where[] = $wpdb->prepare("status = %s", $args['status']);
        }
        
        if (!empty($args['form_id'])) {
            $where[] = $wpdb->prepare("form_id = %d", $args['form_id']);
        }
        
        if (!empty($args['user_id'])) {
            $where[] = $wpdb->prepare("user_id = %d", $args['user_id']);
        }
        
        $sql = "SELECT * FROM $table 
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$args['orderby']} {$args['order']}
                LIMIT {$args['limit']} OFFSET {$args['offset']}";
        
        return $wpdb->get_results($sql);
    }
    
    /**
     * AJAX create reminder
     */
    public function ajax_create_reminder() {
        check_ajax_referer('textlink_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $recipient = sanitize_text_field($_POST['recipient']);
        $message = sanitize_textarea_field($_POST['message']);
        $scheduled_at = sanitize_text_field($_POST['scheduled_at']);
        
        if (empty($recipient) || empty($message) || empty($scheduled_at)) {
            wp_send_json_error('All fields are required');
        }
        
        $reminder_id = self::schedule_reminder($recipient, $message, $scheduled_at);
        
        if ($reminder_id) {
            wp_send_json_success(array(
                'message' => 'Reminder scheduled successfully',
                'reminder_id' => $reminder_id
            ));
        } else {
            wp_send_json_error('Failed to schedule reminder');
        }
    }
    
    /**
     * Get upcoming reminders count
     * 
     * @return int Count of pending reminders
     */
    public static function get_pending_count() {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE status = %s",
            'pending'
        ));
    }
    
    /**
     * Get overdue reminders
     * 
     * @return array Array of overdue reminder objects
     */
    public static function get_overdue_reminders() {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_reminders';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table 
            WHERE status = 'pending' 
            AND scheduled_at < %s
            ORDER BY scheduled_at ASC",
            current_time('mysql')
        ));
    }
}
