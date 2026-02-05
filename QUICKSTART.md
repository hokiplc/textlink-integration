# TextLink Integration - Quick Start Guide

## Step 1: Install the Plugin

1. Upload the `textlink-integration` folder to `/wp-content/plugins/`
2. Activate via WordPress admin → Plugins
3. You'll see a new "TextLink" menu in your WordPress admin

## Step 2: Configure API Settings

1. Navigate to **TextLink → Settings**
2. Enter your TextLink credentials:
   - **API Key**: Get from your TextLink dashboard
   - **Sender ID**: Your business name (max 11 chars)
   - **Country Code**: 44 for UK, 1 for US, etc.

3. Click **Test Connection** to verify
4. Enable desired features:
   - ✓ SMS Logging
   - ✓ Scheduled Reminders
   - ✓ Chat Agent (optional)

## Step 3: Test Sending

1. Scroll to "Send Test SMS" section
2. Enter your phone number (include country code: +447...)
3. Click **Send Test SMS**
4. You should receive the test message within seconds

## Step 4: Configure Form Integration

### For Contact Form 7:

1. Go to **Contact → Contact Forms**
2. Edit your form
3. Find **TextLink SMS Settings** meta box
4. Check "Enable SMS notification"
5. Set phone field name (e.g., `your-phone`)
6. Configure message template:
   ```
   Hi {your-name}, thanks for contacting us! We'll respond within 24 hours.
   ```

### For Gravity Forms:

1. Edit your form
2. Go to **Settings → TextLink**
3. Map your phone field
4. Set message template using `{Field:ID}` format

### For WPForms:

1. Edit your form
2. Navigate to **Settings → Notifications → TextLink**
3. Enable SMS notification
4. Configure phone field and template

## Step 5: Test Form Submission

1. Submit your form with a test phone number
2. Check you receive the SMS
3. View logs: **TextLink → Logs**

## Step 6: Set Up Reminders (Optional)

### Automatic Reminders from Forms:

1. Edit your form's TextLink settings
2. Set "Send Reminder After" (in minutes)
   - Example: `1440` for 24 hours
3. Configure reminder message template

### Manual Reminders:

1. Go to **TextLink → Reminders**
2. Click "Schedule New Reminder"
3. Enter recipient, message, and datetime
4. Click "Schedule Reminder"

## Step 7: Enable Chat Agent (Optional)

1. Go to **TextLink → Settings**
2. Check "Enable chat agent"
3. Save settings
4. Add business details to your `wp-config.php` or functions.php:

```php
update_option('textlink_business_phone', '+447xxxxxxxxx');
update_option('textlink_business_hours', 'Mon-Fri 9am-5pm');
update_option('textlink_business_address', '123 High Street');
```

## Common Use Cases

### 1. Order Confirmations (WooCommerce)

Add to `functions.php`:

```php
add_action('woocommerce_order_status_completed', function($order_id) {
    $order = wc_get_order($order_id);
    $phone = $order->get_billing_phone();
    
    $api = TextLink_API::get_instance();
    $api->send_sms(
        $phone,
        "Your order #$order_id is confirmed! Track at: " . $order->get_view_order_url()
    );
});
```

### 2. Appointment Reminders

```php
// 24 hours before appointment
TextLink_Reminders::schedule_reminder(
    '+447xxxxxxxxx',
    'Reminder: Your appointment is tomorrow at 2pm',
    1440 // minutes
);
```

### 3. Two-Factor Authentication

```php
$code = wp_rand(100000, 999999);
set_transient('2fa_' . $user_id, $code, 300);

$api = TextLink_API::get_instance();
$api->send_sms(
    $user_phone,
    "Your verification code: $code"
);
```

### 4. Membership Notifications

```php
add_action('pmpro_after_checkout', function($user_id) {
    $phone = get_user_meta($user_id, 'phone', true);
    
    $api = TextLink_API::get_instance();
    $api->send_sms(
        $phone,
        'Welcome! Your premium membership is now active.'
    );
});
```

## Troubleshooting

### "API key not configured"
→ Check your API key is entered correctly in Settings

### "Invalid phone number"
→ Ensure format is +[country][number], e.g., +447123456789

### SMS not received
→ Check TextLink → Logs for delivery status
→ Verify API credits in your TextLink account

### Form integration not working
→ Verify phone field name matches exactly
→ Check form plugin is active and up to date

### Reminders not sending
→ Ensure WP-Cron is working (or use external cron)
→ Check TextLink → Reminders for status

## Next Steps

- Review full documentation: README.md
- Check examples: `/examples/configuration-examples.php`
- Join support forum for help
- Consider external cron for production sites

## Support

- Documentation: See README.md
- Email: support@hokiltd.com
- Issues: Report via support

---

**Happy texting! 📱**
