<div class="textlink-form-settings">
    <p>
        <label>
            <input type="checkbox" 
                   name="textlink_enable_sms" 
                   value="1" 
                   <?php checked($enable_sms, 1); ?>>
            <strong>Enable SMS notification on form submission</strong>
        </label>
    </p>
    
    <div class="textlink-sms-settings" style="<?php echo $enable_sms ? '' : 'display:none;'; ?>">
        <p>
            <label for="textlink_phone_field">
                <strong>Phone Number Field Name:</strong>
            </label><br>
            <input type="text" 
                   id="textlink_phone_field" 
                   name="textlink_phone_field" 
                   value="<?php echo esc_attr($phone_field); ?>" 
                   class="widefat">
            <span class="description">Enter the name of the phone number field in your form (e.g., "phone", "mobile", "telephone")</span>
        </p>
        
        <p>
            <label for="textlink_message_template">
                <strong>Message Template:</strong>
            </label><br>
            <textarea id="textlink_message_template" 
                      name="textlink_message_template" 
                      rows="4" 
                      class="widefat"><?php echo esc_textarea($message_template); ?></textarea>
            <span class="description">
                Use placeholders like {field_name} to insert form values. Example: "Hi {name}, thank you for contacting {site_name}!"
            </span>
        </p>
        
        <hr>
        
        <h4>Optional Reminder</h4>
        
        <p>
            <label for="textlink_reminder_delay">
                <strong>Send Reminder After (minutes):</strong>
            </label><br>
            <input type="number" 
                   id="textlink_reminder_delay" 
                   name="textlink_reminder_delay" 
                   value="<?php echo esc_attr($reminder_delay); ?>" 
                   class="small-text">
            <span class="description">Leave empty to disable reminders. Example: 1440 for 24 hours</span>
        </p>
        
        <p>
            <label for="textlink_reminder_message">
                <strong>Reminder Message:</strong>
            </label><br>
            <textarea id="textlink_reminder_message" 
                      name="textlink_reminder_message" 
                      rows="3" 
                      class="widefat"><?php echo esc_textarea($reminder_message); ?></textarea>
        </p>
    </div>
</div>

<style>
.textlink-form-settings {
    padding: 10px 0;
}
.textlink-form-settings label {
    display: block;
    margin-bottom: 5px;
}
.textlink-form-settings .description {
    display: block;
    margin-top: 5px;
    font-style: italic;
    color: #666;
}
</style>

<script>
jQuery(document).ready(function($) {
    $('input[name="textlink_enable_sms"]').on('change', function() {
        if ($(this).is(':checked')) {
            $('.textlink-sms-settings').slideDown();
        } else {
            $('.textlink-sms-settings').slideUp();
        }
    });
});
</script>
