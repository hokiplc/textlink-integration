<?php
/**
 * Uninstall Script
 * 
 * Fired when the plugin is uninstalled
 */

// Exit if uninstall not called from WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// Delete plugin options
$options = array(
    'textlink_api_key',
    'textlink_api_secret',
    'textlink_sender_id',
    'textlink_default_country_code',
    'textlink_enable_logging',
    'textlink_enable_reminders',
    'textlink_enable_chat',
    'textlink_business_phone',
    'textlink_business_hours',
    'textlink_business_address',
    'textlink_chat_responses',
    'textlink_opt_outs',
    'textlink_processed_messages'
);

foreach ($options as $option) {
    delete_option($option);
}

// Delete plugin tables
$tables = array(
    $wpdb->prefix . 'textlink_logs',
    $wpdb->prefix . 'textlink_reminders',
    $wpdb->prefix . 'textlink_conversations',
    $wpdb->prefix . 'textlink_messages'
);

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS $table");
}

// Delete post meta for forms
$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_textlink_%'");

// Clear scheduled cron jobs
wp_clear_scheduled_hook('textlink_process_reminders');
wp_clear_scheduled_hook('textlink_check_inbox');

// Clear any transients
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_textlink_%'");
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_textlink_%'");
