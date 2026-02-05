<?php
/**
 * TextLink Integration - Example Configuration
 * 
 * Copy this file to your theme's functions.php or create a custom plugin
 * to customize TextLink behavior for your specific needs.
 */

// Example 1: Customize chat responses
add_filter('textlink_chat_response', function($response, $intent, $message) {
    
    // Custom pricing response
    if ($intent === 'pricing' || stripos($message, 'price') !== false) {
        return "Our standard package is £99/month. Premium is £199/month. Reply DETAILS for more info.";
    }
    
    // Custom booking flow
    if ($intent === 'booking') {
        return "Great! To book an appointment, please reply with your preferred date and time (e.g., 'Dec 25 at 2pm').";
    }
    
    return $response;
}, 10, 3);

// Example 2: Custom form notification logic
add_action('wpcf7_mail_sent', function($contact_form) {
    $submission = WPCF7_Submission::get_instance();
    $posted_data = $submission->get_posted_data();
    
    // Only send SMS for specific form
    if ($contact_form->id() === 123) {
        $api = TextLink_API::get_instance();
        
        // Send to admin
        $api->send_sms(
            '+447xxxxxxxxx',
            'New enquiry from ' . $posted_data['your-name']
        );
        
        // Send confirmation to customer
        if (!empty($posted_data['your-phone'])) {
            $api->send_sms(
                $posted_data['your-phone'],
                'Thanks for your enquiry. We\'ll respond within 24 hours.'
            );
        }
    }
}, 20);

// Example 3: Schedule reminder after WooCommerce order
add_action('woocommerce_order_status_completed', function($order_id) {
    $order = wc_get_order($order_id);
    $phone = $order->get_billing_phone();
    
    if ($phone) {
        // Schedule reminder for 7 days later
        TextLink_Reminders::schedule_reminder(
            $phone,
            'Hi! How was your recent order? We\'d love your feedback!',
            10080, // 7 days in minutes
            array('order_id' => $order_id)
        );
    }
});

// Example 4: Advanced message template processing
add_filter('textlink_message_template', function($message, $data) {
    
    // Add custom merge tags
    if (isset($data['user_id'])) {
        $user = get_user_by('id', $data['user_id']);
        $message = str_replace('{user_email}', $user->user_email, $message);
    }
    
    // Add conditional content
    if (isset($data['amount']) && $data['amount'] > 100) {
        $message .= ' (Premium customer - priority service)';
    }
    
    return $message;
}, 10, 2);

// Example 5: Custom SMS gateway for specific numbers
add_filter('textlink_before_send', function($message, $recipient) {
    
    // Use different gateway for international numbers
    if (!str_starts_with($recipient, '+44')) {
        // Log for manual processing
        error_log("International SMS to $recipient: $message");
        
        // Prevent sending via TextLink
        return false;
    }
    
    return $message;
}, 10, 2);

// Example 6: Integration with membership plugin
add_action('pmpro_after_checkout', function($user_id) {
    $user = get_user_by('id', $user_id);
    $phone = get_user_meta($user_id, 'phone', true);
    
    if ($phone) {
        $api = TextLink_API::get_instance();
        $api->send_sms(
            $phone,
            'Welcome to our premium membership, ' . $user->display_name . '! Your benefits are now active.'
        );
        
        // Schedule welcome series
        $reminders = array(
            array('days' => 1, 'message' => 'Tip 1: Check out our getting started guide'),
            array('days' => 7, 'message' => 'Tip 2: Join our community forum'),
            array('days' => 30, 'message' => 'How are you enjoying your membership?')
        );
        
        foreach ($reminders as $reminder) {
            TextLink_Reminders::schedule_reminder(
                $phone,
                $reminder['message'],
                $reminder['days'] * 1440, // days to minutes
                array('user_id' => $user_id, 'series' => 'welcome')
            );
        }
    }
});

// Example 7: Appointment reminder system
add_action('save_post', function($post_id) {
    
    // Only for 'appointment' custom post type
    if (get_post_type($post_id) !== 'appointment') {
        return;
    }
    
    $appointment_time = get_post_meta($post_id, 'appointment_time', true);
    $customer_phone = get_post_meta($post_id, 'customer_phone', true);
    
    if ($appointment_time && $customer_phone) {
        
        // Schedule reminder 24 hours before
        $reminder_time = strtotime($appointment_time) - (24 * 3600);
        
        TextLink_Reminders::schedule_reminder(
            $customer_phone,
            'Reminder: Your appointment is tomorrow at ' . date('g:ia', strtotime($appointment_time)),
            date('Y-m-d H:i:s', $reminder_time),
            array('appointment_id' => $post_id)
        );
        
        // Schedule reminder 1 hour before
        $reminder_time_2 = strtotime($appointment_time) - 3600;
        
        TextLink_Reminders::schedule_reminder(
            $customer_phone,
            'Your appointment starts in 1 hour. See you soon!',
            date('Y-m-d H:i:s', $reminder_time_2),
            array('appointment_id' => $post_id)
        );
    }
}, 10, 1);

// Example 8: Bulk SMS to user segment
function send_bulk_sms_to_segment($user_ids, $message) {
    $api = TextLink_API::get_instance();
    $sent_count = 0;
    
    foreach ($user_ids as $user_id) {
        $phone = get_user_meta($user_id, 'phone', true);
        
        if ($phone) {
            $result = $api->send_sms($phone, $message);
            
            if ($result['success']) {
                $sent_count++;
            }
            
            // Rate limiting - wait between sends
            sleep(1);
        }
    }
    
    return $sent_count;
}

// Example 9: Two-factor authentication
function send_2fa_code($user_id) {
    $phone = get_user_meta($user_id, 'phone', true);
    
    if (!$phone) {
        return false;
    }
    
    // Generate 6-digit code
    $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    // Store code with expiry
    set_transient('2fa_code_' . $user_id, $code, 300); // 5 minutes
    
    // Send via SMS
    $api = TextLink_API::get_instance();
    $result = $api->send_sms(
        $phone,
        'Your verification code is: ' . $code . '. Valid for 5 minutes.'
    );
    
    return $result['success'];
}

// Example 10: Event-based notifications
add_action('user_register', function($user_id) {
    $phone = get_user_meta($user_id, 'billing_phone', true);
    
    if ($phone) {
        $api = TextLink_API::get_instance();
        $api->send_sms(
            $phone,
            'Welcome! Your account has been created. Visit ' . get_site_url() . ' to get started.'
        );
    }
});
