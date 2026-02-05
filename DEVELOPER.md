# TextLink Integration - Developer Documentation

## Architecture Overview

### Plugin Structure

```
textlink-integration/
├── textlink-integration.php    # Main plugin file
├── includes/                    # Core classes
│   ├── class-textlink-api.php
│   ├── class-textlink-admin.php
│   ├── class-textlink-forms.php
│   ├── class-textlink-reminders.php
│   └── class-textlink-chat.php
├── admin/                       # Admin templates
│   ├── settings-page.php
│   ├── logs-page.php
│   ├── reminders-page.php
│   └── form-meta-box.php
├── assets/                      # CSS & JS
│   ├── css/admin.css
│   └── js/admin.js
├── templates/                   # Frontend templates
│   └── chat-widget.php
└── examples/                    # Code examples
    └── configuration-examples.php
```

### Core Classes

#### TextLink_API
Handles all communication with TextLink API.

**Methods:**
- `send_sms($numbers, $message, $options)` - Send SMS
- `get_balance()` - Check account balance
- `get_inbox($limit)` - Retrieve inbox messages
- `test_connection()` - Test API credentials

**Usage:**
```php
$api = TextLink_API::get_instance();
$result = $api->send_sms('+447123456789', 'Hello!');
```

#### TextLink_Admin
Manages admin interface and settings.

**Hooks:**
- `admin_menu` - Adds admin pages
- `admin_init` - Registers settings
- `wp_ajax_*` - AJAX handlers

#### TextLink_Forms
Integrates with form plugins.

**Supported Plugins:**
- Contact Form 7
- Gravity Forms
- WPForms

**Hooks:**
- `wpcf7_mail_sent` - CF7 submission
- `gform_after_submission` - GF submission
- `wpforms_process_complete` - WPForms submission

#### TextLink_Reminders
Handles scheduled SMS reminders.

**Methods:**
- `schedule_reminder($recipient, $message, $delay, $metadata)` - Schedule
- `cancel_reminder($reminder_id)` - Cancel
- `get_reminder($reminder_id)` - Retrieve
- `get_reminders($args)` - Query reminders

**Cron:**
- Processes reminders hourly via WP-Cron

#### TextLink_Chat
Basic chat agent functionality.

**Features:**
- Intent recognition (keyword-based)
- Auto-responses
- Conversation tracking
- Opt-out handling

## Database Schema

### textlink_logs
```sql
CREATE TABLE wp_textlink_logs (
    id bigint(20) PRIMARY KEY AUTO_INCREMENT,
    recipient varchar(20) NOT NULL,
    message text NOT NULL,
    status varchar(20) NOT NULL,
    message_id varchar(100),
    sent_at datetime,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    KEY recipient (recipient),
    KEY status (status)
);
```

### textlink_reminders
```sql
CREATE TABLE wp_textlink_reminders (
    id bigint(20) PRIMARY KEY AUTO_INCREMENT,
    recipient varchar(20) NOT NULL,
    message text NOT NULL,
    scheduled_at datetime NOT NULL,
    status varchar(20) DEFAULT 'pending',
    form_id bigint(20),
    user_id bigint(20),
    metadata text,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    sent_at datetime,
    KEY scheduled_at (scheduled_at),
    KEY status (status)
);
```

### textlink_conversations
```sql
CREATE TABLE wp_textlink_conversations (
    id bigint(20) PRIMARY KEY AUTO_INCREMENT,
    phone_number varchar(20) UNIQUE NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    updated_at datetime DEFAULT CURRENT_TIMESTAMP,
    KEY updated_at (updated_at)
);
```

### textlink_messages
```sql
CREATE TABLE wp_textlink_messages (
    id bigint(20) PRIMARY KEY AUTO_INCREMENT,
    conversation_id bigint(20) NOT NULL,
    direction varchar(10) NOT NULL,
    message text NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    KEY conversation_id (conversation_id)
);
```

## API Reference

### Sending SMS

#### Basic Send
```php
$api = TextLink_API::get_instance();
$result = $api->send_sms('+447123456789', 'Your message');

if ($result['success']) {
    $message_id = $result['data']['message_id'];
} else {
    error_log('SMS Error: ' . $result['error']);
}
```

#### Bulk Send
```php
$numbers = array(
    '+447111111111',
    '+447222222222',
    '+447333333333'
);

$result = $api->send_sms($numbers, 'Broadcast message');
```

#### Scheduled Send
```php
$result = $api->send_sms(
    '+447123456789',
    'Reminder message',
    array(
        'schedule_time' => strtotime('+24 hours')
    )
);
```

### Reminders

#### Schedule Reminder
```php
// Schedule for 1 hour from now
$reminder_id = TextLink_Reminders::schedule_reminder(
    '+447123456789',
    'Your appointment is in 1 hour',
    60, // minutes
    array('appointment_id' => 123)
);

// Schedule for specific datetime
$reminder_id = TextLink_Reminders::schedule_reminder(
    '+447123456789',
    'Event reminder',
    '2024-12-25 10:00:00'
);
```

#### Cancel Reminder
```php
$success = TextLink_Reminders::cancel_reminder($reminder_id);
```

#### Query Reminders
```php
$reminders = TextLink_Reminders::get_reminders(array(
    'status' => 'pending',
    'form_id' => 123,
    'limit' => 50
));
```

## Hooks & Filters

### Actions

#### textlink_message_sent
Fired after SMS sent from form.
```php
add_action('textlink_message_sent', function($recipient, $message, $form_id) {
    // Log to custom system
    custom_log("SMS to $recipient from form $form_id");
}, 10, 3);
```

#### textlink_reminder_processed
Fired after reminder processed.
```php
add_action('textlink_reminder_processed', function($reminder, $result) {
    if ($result['success']) {
        // Update related records
        update_post_meta($reminder->form_id, 'reminder_sent', time());
    }
}, 10, 2);
```

#### textlink_message_processed
Fired after incoming chat message processed.
```php
add_action('textlink_message_processed', function($from, $message, $intent, $response) {
    // Notify admin of new chat
    if ($intent === 'help') {
        wp_mail('admin@site.com', 'New help request', $message);
    }
}, 10, 4);
```

### Filters

#### textlink_before_send
Modify message before sending.
```php
add_filter('textlink_before_send', function($message, $recipient) {
    // Add signature
    return $message . ' - Powered by YourBrand';
}, 10, 2);
```

#### textlink_message_template
Modify message template.
```php
add_filter('textlink_message_template', function($message, $data) {
    // Add custom variables
    $message = str_replace('{custom_var}', $data['custom'], $message);
    return $message;
}, 10, 2);
```

#### textlink_chat_response
Customize chat responses.
```php
add_filter('textlink_chat_response', function($response, $intent, $message) {
    if ($intent === 'pricing') {
        return get_option('custom_pricing_message');
    }
    return $response;
}, 10, 3);
```

## Extending the Plugin

### Custom Intent Recognition

```php
add_filter('textlink_parse_intent', function($intent, $message) {
    // Custom ML-based intent recognition
    if (custom_ml_detect_complaint($message)) {
        return 'complaint';
    }
    return $intent;
}, 10, 2);

add_filter('textlink_chat_response', function($response, $intent) {
    if ($intent === 'complaint') {
        // Route to manager
        wp_mail('manager@site.com', 'Customer Complaint', $message);
        return 'Thank you for your feedback. A manager will contact you shortly.';
    }
    return $response;
}, 10, 2);
```

### Custom Form Plugin Integration

```php
class MyForm_TextLink {
    public function __construct() {
        add_action('myform_after_submit', array($this, 'handle_submission'), 10, 2);
    }
    
    public function handle_submission($entry_id, $form_data) {
        $phone = $form_data['phone'];
        $message = "Thanks for submitting form!";
        
        $api = TextLink_API::get_instance();
        $api->send_sms($phone, $message);
    }
}

new MyForm_TextLink();
```

### Advanced Reminder System

```php
class Appointment_Reminders {
    
    private $reminder_schedule = array(
        '7_days' => 10080,    // 7 days in minutes
        '24_hours' => 1440,
        '1_hour' => 60
    );
    
    public function schedule_appointment_reminders($appointment_id) {
        $appointment = get_post($appointment_id);
        $phone = get_post_meta($appointment_id, 'customer_phone', true);
        $time = get_post_meta($appointment_id, 'appointment_time', true);
        
        foreach ($this->reminder_schedule as $key => $minutes_before) {
            $send_time = strtotime($time) - ($minutes_before * 60);
            
            TextLink_Reminders::schedule_reminder(
                $phone,
                $this->get_reminder_message($key, $appointment),
                date('Y-m-d H:i:s', $send_time),
                array(
                    'appointment_id' => $appointment_id,
                    'reminder_type' => $key
                )
            );
        }
    }
    
    private function get_reminder_message($type, $appointment) {
        $messages = array(
            '7_days' => 'Reminder: Your appointment is next week',
            '24_hours' => 'Reminder: Your appointment is tomorrow',
            '1_hour' => 'Your appointment starts in 1 hour'
        );
        
        return $messages[$type] ?? 'Appointment reminder';
    }
}
```

### Custom Logging

```php
add_action('textlink_message_sent', function($recipient, $message, $form_id) {
    // Log to custom table
    global $wpdb;
    
    $wpdb->insert(
        $wpdb->prefix . 'custom_sms_log',
        array(
            'recipient' => $recipient,
            'message' => $message,
            'form_id' => $form_id,
            'cost' => calculate_sms_cost($message),
            'sent_at' => current_time('mysql')
        )
    );
}, 10, 3);
```

## Performance Optimization

### Caching

```php
// Cache frequent API calls
add_filter('textlink_api_response', function($response, $endpoint) {
    if ($endpoint === 'balance' && $response['success']) {
        set_transient('textlink_balance', $response['data']['balance'], 3600);
    }
    return $response;
}, 10, 2);
```

### Batch Processing

```php
function send_bulk_reminders($reminders) {
    $api = TextLink_API::get_instance();
    $batch_size = 100;
    
    foreach (array_chunk($reminders, $batch_size) as $batch) {
        foreach ($batch as $reminder) {
            $api->send_sms($reminder['phone'], $reminder['message']);
            usleep(100000); // Rate limiting
        }
        
        // Brief pause between batches
        sleep(2);
    }
}
```

### External Cron

For production sites, use external cron instead of WP-Cron:

```bash
# In crontab
*/15 * * * * wget -q -O - https://yoursite.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

Then disable WP-Cron in `wp-config.php`:
```php
define('DISABLE_WP_CRON', true);
```

## Security Best Practices

### Input Validation

```php
// Always validate phone numbers
function validate_phone_number($number) {
    $clean = preg_replace('/[^0-9+]/', '', $number);
    
    if (strlen($clean) < 10 || strlen($clean) > 15) {
        return false;
    }
    
    return $clean;
}
```

### Rate Limiting

```php
function check_sms_rate_limit($user_id) {
    $key = 'sms_limit_' . $user_id;
    $count = get_transient($key);
    
    if ($count >= 10) {
        return false; // Limit reached
    }
    
    set_transient($key, intval($count) + 1, 3600);
    return true;
}
```

### Sanitization

```php
// Always sanitize user input
$phone = sanitize_text_field($_POST['phone']);
$message = sanitize_textarea_field($_POST['message']);
```

## Testing

### Unit Tests

```php
class TextLink_API_Test extends WP_UnitTestCase {
    
    public function test_send_sms() {
        $api = TextLink_API::get_instance();
        
        $result = $api->send_sms(
            '+447123456789',
            'Test message',
            array('test' => true)
        );
        
        $this->assertTrue($result['success']);
    }
    
    public function test_invalid_phone() {
        $api = TextLink_API::get_instance();
        
        $result = $api->send_sms('invalid', 'Test');
        
        $this->assertFalse($result['success']);
    }
}
```

### Integration Tests

```php
function test_form_integration() {
    // Submit CF7 form
    $form = WPCF7_ContactForm::get_instance(123);
    $submission = WPCF7_Submission::get_instance();
    
    // Check SMS was sent
    global $wpdb;
    $log = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}textlink_logs ORDER BY id DESC LIMIT 1");
    
    assert($log->status === 'sent');
}
```

## Troubleshooting Tools

### Debug Mode

```php
// Enable in wp-config.php
define('TEXTLINK_DEBUG', true);

// In plugin code
if (defined('TEXTLINK_DEBUG') && TEXTLINK_DEBUG) {
    error_log('TextLink: ' . print_r($data, true));
}
```

### API Response Logging

```php
add_filter('textlink_api_response', function($response, $endpoint) {
    error_log("TextLink API [$endpoint]: " . json_encode($response));
    return $response;
}, 10, 2);
```

## Support & Contributing

- Report bugs via email
- Submit feature requests
- Contribute code improvements

For questions: support@hokiltd.com
