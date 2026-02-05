<?php
/**
 * TextLink Chat Class
 * Foundation for chat agent integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class TextLink_Chat {
    
    private static $instance = null;
    private $conversations = array();
    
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
        // Check inbox for new messages
        add_action('textlink_check_inbox', array($this, 'check_inbox'));
        
        // Schedule inbox checking if enabled
        add_action('init', array($this, 'schedule_inbox_check'));
        
        // Process incoming messages
        add_action('textlink_process_message', array($this, 'process_incoming_message'), 10, 2);
        
        // Shortcode for chat widget
        add_shortcode('textlink_chat', array($this, 'render_chat_widget'));
        
        // AJAX handlers
        add_action('wp_ajax_textlink_send_message', array($this, 'ajax_send_message'));
        add_action('wp_ajax_nopriv_textlink_send_message', array($this, 'ajax_send_message'));
        add_action('wp_ajax_textlink_get_conversation', array($this, 'ajax_get_conversation'));
        add_action('wp_ajax_nopriv_textlink_get_conversation', array($this, 'ajax_get_conversation'));
    }
    
    /**
     * Schedule inbox checking
     */
    public function schedule_inbox_check() {
        $enable_chat = get_option('textlink_enable_chat', 0);
        
        if (!$enable_chat) {
            return;
        }
        
        if (!wp_next_scheduled('textlink_check_inbox')) {
            wp_schedule_event(time(), 'twicehourly', 'textlink_check_inbox');
        }
    }
    
    /**
     * Check inbox for new messages
     */
    public function check_inbox() {
        $api = TextLink_API::get_instance();
        $result = $api->get_inbox(50);
        
        if (!$result['success']) {
            return;
        }
        
        $messages = $result['data']['messages'] ?? array();
        
        foreach ($messages as $message) {
            // Check if message already processed
            if ($this->is_message_processed($message['id'])) {
                continue;
            }
            
            // Process the message
            do_action('textlink_process_message', $message['number'], $message['message']);
            
            // Mark as processed
            $this->mark_message_processed($message['id']);
        }
    }
    
    /**
     * Process incoming message
     * 
     * @param string $from_number Sender's phone number
     * @param string $message Message content
     */
    public function process_incoming_message($from_number, $message) {
        // Get or create conversation
        $conversation_id = $this->get_or_create_conversation($from_number);
        
        // Store message in conversation
        $this->add_message_to_conversation($conversation_id, 'incoming', $message);
        
        // Parse message intent
        $intent = $this->parse_message_intent($message);
        
        // Generate response based on intent
        $response = $this->generate_response($intent, $message, $from_number);
        
        if (!empty($response)) {
            // Send response
            $api = TextLink_API::get_instance();
            $result = $api->send_sms($from_number, $response);
            
            if ($result['success']) {
                $this->add_message_to_conversation($conversation_id, 'outgoing', $response);
            }
        }
        
        // Fire action for custom handlers
        do_action('textlink_message_processed', $from_number, $message, $intent, $response);
    }
    
    /**
     * Parse message intent
     * Basic keyword matching - can be extended with NLP
     * 
     * @param string $message Message content
     * @return string Intent identifier
     */
    private function parse_message_intent($message) {
        $message = strtolower($message);
        
        // Define keyword patterns for common intents
        $intents = array(
            'greeting' => array('hello', 'hi', 'hey', 'good morning', 'good afternoon'),
            'help' => array('help', 'support', 'assistance', 'question'),
            'booking' => array('book', 'appointment', 'schedule', 'reserve'),
            'info' => array('information', 'details', 'tell me', 'what is'),
            'stop' => array('stop', 'unsubscribe', 'opt out', 'cancel'),
            'hours' => array('hours', 'open', 'opening times', 'when are you open'),
            'location' => array('address', 'location', 'where are you', 'directions')
        );
        
        foreach ($intents as $intent => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($message, $keyword) !== false) {
                    return $intent;
                }
            }
        }
        
        return 'unknown';
    }
    
    /**
     * Generate response based on intent
     * 
     * @param string $intent Message intent
     * @param string $message Original message
     * @param string $from_number Sender's phone number
     * @return string Response message
     */
    private function generate_response($intent, $message, $from_number) {
        // Get custom responses from settings
        $responses = get_option('textlink_chat_responses', array());
        
        // Default responses
        $default_responses = array(
            'greeting' => "Hi! Thanks for contacting us. How can we help you today?",
            'help' => "We're here to help! Please describe what you need assistance with, or reply HOURS for our opening times.",
            'booking' => "To book an appointment, please call us at " . get_option('textlink_business_phone', '') . " or visit our website.",
            'info' => "For more information, please visit our website at " . get_site_url(),
            'stop' => "You've been unsubscribed. Text START to re-subscribe.",
            'hours' => get_option('textlink_business_hours', 'Monday-Friday 9am-5pm'),
            'location' => get_option('textlink_business_address', 'Please visit our website for our address.'),
            'unknown' => "Thanks for your message. Someone from our team will get back to you shortly."
        );
        
        // Handle STOP requests
        if ($intent === 'stop') {
            $this->add_to_opt_out_list($from_number);
        }
        
        // Return custom response or default
        return $responses[$intent] ?? $default_responses[$intent] ?? $default_responses['unknown'];
    }
    
    /**
     * Get or create conversation
     * 
     * @param string $phone_number Phone number
     * @return int Conversation ID
     */
    private function get_or_create_conversation($phone_number) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_conversations';
        
        // Try to get existing conversation
        $conversation_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE phone_number = %s",
            $phone_number
        ));
        
        if (!$conversation_id) {
            // Create new conversation
            $wpdb->insert(
                $table,
                array(
                    'phone_number' => $phone_number,
                    'created_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s')
            );
            $conversation_id = $wpdb->insert_id;
        }
        
        return $conversation_id;
    }
    
    /**
     * Add message to conversation
     * 
     * @param int $conversation_id Conversation ID
     * @param string $direction 'incoming' or 'outgoing'
     * @param string $message Message content
     */
    private function add_message_to_conversation($conversation_id, $direction, $message) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_messages';
        
        $wpdb->insert(
            $table,
            array(
                'conversation_id' => $conversation_id,
                'direction' => $direction,
                'message' => $message,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s')
        );
        
        // Update conversation timestamp
        $wpdb->update(
            $wpdb->prefix . 'textlink_conversations',
            array('updated_at' => current_time('mysql')),
            array('id' => $conversation_id),
            array('%s'),
            array('%d')
        );
    }
    
    /**
     * Check if message has been processed
     * 
     * @param string $message_id Message ID
     * @return bool
     */
    private function is_message_processed($message_id) {
        $processed = get_option('textlink_processed_messages', array());
        return in_array($message_id, $processed);
    }
    
    /**
     * Mark message as processed
     * 
     * @param string $message_id Message ID
     */
    private function mark_message_processed($message_id) {
        $processed = get_option('textlink_processed_messages', array());
        $processed[] = $message_id;
        
        // Keep only last 1000 message IDs
        if (count($processed) > 1000) {
            $processed = array_slice($processed, -1000);
        }
        
        update_option('textlink_processed_messages', $processed);
    }
    
    /**
     * Add to opt-out list
     * 
     * @param string $phone_number Phone number
     */
    private function add_to_opt_out_list($phone_number) {
        $opt_outs = get_option('textlink_opt_outs', array());
        
        if (!in_array($phone_number, $opt_outs)) {
            $opt_outs[] = $phone_number;
            update_option('textlink_opt_outs', $opt_outs);
        }
    }
    
    /**
     * Render chat widget shortcode
     * 
     * @param array $atts Shortcode attributes
     * @return string Widget HTML
     */
    public function render_chat_widget($atts) {
        $atts = shortcode_atts(array(
            'phone' => get_option('textlink_business_phone', ''),
            'button_text' => 'Text Us',
            'message_placeholder' => 'Type your message...'
        ), $atts);
        
        ob_start();
        include TEXTLINK_PLUGIN_DIR . 'templates/chat-widget.php';
        return ob_get_clean();
    }
    
    /**
     * AJAX send message
     */
    public function ajax_send_message() {
        check_ajax_referer('textlink_chat', 'nonce');
        
        $phone = sanitize_text_field($_POST['phone']);
        $message = sanitize_textarea_field($_POST['message']);
        
        if (empty($phone) || empty($message)) {
            wp_send_json_error('Phone and message are required');
        }
        
        $api = TextLink_API::get_instance();
        $result = $api->send_sms($phone, $message);
        
        if ($result['success']) {
            wp_send_json_success('Message sent');
        } else {
            wp_send_json_error($result['error']);
        }
    }
    
    /**
     * AJAX get conversation
     */
    public function ajax_get_conversation() {
        check_ajax_referer('textlink_chat', 'nonce');
        
        $phone = sanitize_text_field($_POST['phone']);
        
        // Get conversation messages
        global $wpdb;
        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT m.* FROM {$wpdb->prefix}textlink_messages m
            INNER JOIN {$wpdb->prefix}textlink_conversations c ON m.conversation_id = c.id
            WHERE c.phone_number = %s
            ORDER BY m.created_at ASC",
            $phone
        ));
        
        wp_send_json_success($messages);
    }
}
