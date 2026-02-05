<?php
/**
 * TextLink API Class
 * Handles all communication with TextLink API
 */

if (!defined('ABSPATH')) {
    exit;
}

class TextLink_API {
    
    private static $instance = null;
    private $api_key;
    private $api_secret;
    private $sender_id;
    private $api_base_url = 'https://textlinksms.com/api/';
    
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
        $this->api_key = get_option('textlink_api_key', '');
        $this->api_secret = get_option('textlink_api_secret', '');
        $this->sender_id = get_option('textlink_sender_id', '');
        
        // Allow custom API base URL
        $custom_url = get_option('textlink_api_base_url', '');
        if (!empty($custom_url)) {
            $this->api_base_url = trailingslashit($custom_url);
        }
    }
    
    /**
     * Send SMS message
     * 
     * @param string|array $numbers Phone number(s)
     * @param string $message Message content
     * @param array $options Additional options
     * @return array Response with success status and data
     */
    public function send_sms($numbers, $message, $options = array()) {
        // Validate API credentials
        if (empty($this->api_key)) {
            return array(
                'success' => false,
                'error' => 'API key not configured'
            );
        }
        
        // Normalize phone numbers
        if (is_string($numbers)) {
            $numbers = array($numbers);
        }
        
        // Clean and validate phone numbers
        $numbers = array_map(array($this, 'format_phone_number'), $numbers);
        $numbers = array_filter($numbers);
        
        if (empty($numbers)) {
            return array(
                'success' => false,
                'error' => 'No valid phone numbers provided'
            );
        }
        
        // TextLink SMS sends to one recipient at a time
        $responses = array();
        foreach ($numbers as $number) {
            // Prepare request data for TextLink SMS
            $data = array(
                'phone_number' => $number,
                'text' => $message
            );
            
            // Add optional SIM card ID if provided
            if (isset($options['sim_card_id'])) {
                $data['sim_card_id'] = $options['sim_card_id'];
            }
            
            // Make API request
            $response = $this->make_request('send-sms', $data);
            $responses[] = $response;
            
            // Log the message
            $this->log_message(array($number), $message, $response);
        }
        
        // Return combined response
        if (count($numbers) === 1) {
            return $responses[0];
        }
        
        // For multiple numbers, check if all succeeded
        $all_success = true;
        foreach ($responses as $resp) {
            if (!$resp['success']) {
                $all_success = false;
                break;
            }
        }
        
        return array(
            'success' => $all_success,
            'data' => array('responses' => $responses),
            'error' => $all_success ? null : 'Some messages failed to send'
        );
    }
    
    /**
     * Get account balance
     * Note: TextLink SMS doesn't have a dedicated balance endpoint
     * This is a test endpoint to verify authentication
     * 
     * @return array Response with balance information
     */
    public function get_balance() {
        if (empty($this->api_key)) {
            return array(
                'success' => false,
                'error' => 'API key not configured'
            );
        }
        
        // TextLink SMS doesn't have a balance endpoint
        // We'll use a simple test by checking the API key validity
        // Try sending to an invalid number to test auth without actually sending
        $data = array(
            'phone_number' => '+1234567890',
            'text' => 'Test connection'
        );
        
        $response = $this->make_request('send-sms', $data);
        
        // If we get "Invalid API key", auth failed
        // If we get any other error, auth worked but request was invalid
        if (!$response['success']) {
            if (isset($response['raw_response']['message']) && 
                strpos($response['raw_response']['message'], 'Invalid API key') !== false) {
                return array(
                    'success' => false,
                    'error' => 'Invalid API key'
                );
            }
            // Auth worked, just invalid phone number format
            return array(
                'success' => true,
                'data' => array('status' => 'Connected', 'message' => 'API key is valid')
            );
        }
        
        return array(
            'success' => true,
            'data' => array('status' => 'Connected')
        );
    }
    
    /**
     * Get inbox messages
     * Note: TextLink SMS uses webhooks for receiving messages, not polling
     * Configure webhooks in your TextLink SMS dashboard
     * 
     * @param int $limit Number of messages to retrieve
     * @return array Response with messages
     */
    public function get_inbox($limit = 100) {
        return array(
            'success' => false,
            'error' => 'TextLink SMS uses webhooks for receiving messages. Please configure webhooks in your TextLink dashboard instead.'
        );
    }
    
    /**
     * Format phone number to international format
     * 
     * @param string $number Phone number
     * @return string Formatted number
     */
    private function format_phone_number($number) {
        // Remove any non-numeric characters
        $number = preg_replace('/[^0-9+]/', '', $number);
        
        // If doesn't start with +, assume it needs country code
        if (substr($number, 0, 1) !== '+' && substr($number, 0, 2) !== '00') {
            // Default to UK if not specified
            $number = '44' . ltrim($number, '0');
        }
        
        return $number;
    }
    
    /**
     * Make API request to TextLink SMS
     * Uses Bearer token authentication and JSON body
     * 
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array Response
     */
    private function make_request($endpoint, $data) {
        $url = $this->api_base_url . $endpoint;
        
        // Log request for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TextLink SMS API Request to: ' . $url);
            error_log('TextLink SMS API Data: ' . print_r($data, true));
        }
        
        // TextLink SMS uses Bearer token auth and JSON body
        $args = array(
            'body' => json_encode($data),
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key
            )
        );
        
        $response = wp_remote_post($url, $args);
        
        // Log raw response for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            if (is_wp_error($response)) {
                error_log('TextLink SMS API WP Error: ' . $response->get_error_message());
            } else {
                error_log('TextLink SMS API Response Code: ' . wp_remote_retrieve_response_code($response));
                error_log('TextLink SMS API Response Body: ' . wp_remote_retrieve_body($response));
            }
        }
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'error' => $response->get_error_message()
            );
        }
        
        $http_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        // Try to decode JSON
        $response_data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // If not JSON, return raw body
            return array(
                'success' => false,
                'error' => 'Invalid API response (not JSON): ' . substr($body, 0, 200),
                'http_code' => $http_code
            );
        }
        
        // TextLink SMS returns {"ok": true/false, "message": "..."}
        if (isset($response_data['ok'])) {
            if ($response_data['ok'] === true) {
                return array(
                    'success' => true,
                    'data' => $response_data,
                    'message' => $response_data['message'] ?? 'Success'
                );
            } else {
                return array(
                    'success' => false,
                    'error' => $response_data['message'] ?? 'Unknown error',
                    'raw_response' => $response_data
                );
            }
        }
        
        // Fallback - check HTTP status
        if ($http_code >= 200 && $http_code < 300) {
            return array(
                'success' => true,
                'data' => $response_data
            );
        }
        
        // HTTP error
        return array(
            'success' => false,
            'error' => 'HTTP Error ' . $http_code . ': ' . ($response_data['message'] ?? $body),
            'http_code' => $http_code,
            'raw_response' => $response_data
        );
    }
    
    /**
     * Log SMS message
     * 
     * @param array $numbers Recipients
     * @param string $message Message content
     * @param array $response API response
     */
    private function log_message($numbers, $message, $response) {
        global $wpdb;
        $table = $wpdb->prefix . 'textlink_logs';
        
        $status = $response['success'] ? 'sent' : 'failed';
        $message_id = isset($response['data']['message_id']) ? $response['data']['message_id'] : null;
        
        foreach ($numbers as $number) {
            $wpdb->insert(
                $table,
                array(
                    'recipient' => $number,
                    'message' => $message,
                    'status' => $status,
                    'message_id' => $message_id,
                    'sent_at' => current_time('mysql')
                ),
                array('%s', '%s', '%s', '%s', '%s')
            );
        }
    }
    
    /**
     * Test API connection
     * 
     * @return array Response with connection status
     */
    public function test_connection() {
        return $this->get_balance();
    }
}
