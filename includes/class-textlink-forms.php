<?php
/**
 * TextLink Forms Class
 * Handles integration with popular WordPress form plugins
 */

if (!defined('ABSPATH')) {
    exit;
}

class TextLink_Forms {
    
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
        // Contact Form 7 integration
        add_action('wpcf7_mail_sent', array($this, 'handle_cf7_submission'), 10, 1);
        add_filter('wpcf7_editor_panels', array($this, 'add_cf7_panel'));
        add_action('wpcf7_save_contact_form', array($this, 'save_cf7_settings'), 10, 1);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_cf7_panel_scripts'));
        
        // Gravity Forms integration
        add_action('gform_after_submission', array($this, 'handle_gf_submission'), 10, 2);
        
        // WPForms integration
        add_action('wpforms_process_complete', array($this, 'handle_wpforms_submission'), 10, 4);
    }
    
    /**
     * Handle Contact Form 7 submission
     */
    public function handle_cf7_submission($contact_form) {
        $submission = WPCF7_Submission::get_instance();
        
        if (!$submission) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('TextLink CF7: No submission instance');
            }
            return;
        }
        
        $posted_data = $submission->get_posted_data();
        $form_id = $contact_form->id();
        
        // Get settings from post meta (saved settings)
        $settings = get_post_meta($form_id, '_textlink_settings', true);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TextLink CF7 Form ID: ' . $form_id);
            error_log('TextLink CF7 Settings: ' . print_r($settings, true));
            error_log('TextLink CF7 Posted Data: ' . print_r($posted_data, true));
        }
        
        if (empty($settings) || !is_array($settings) || empty($settings['enable_sms'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('TextLink CF7: SMS not enabled for this form');
            }
            return;
        }
        
        // Get phone field
        $phone_field = $settings['phone_field'] ?? '';
        $message_template = $settings['message_template'] ?? '';
        
        if (empty($phone_field)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('TextLink CF7: Phone field name not configured');
            }
            return;
        }
        
        if (!isset($posted_data[$phone_field])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('TextLink CF7: Phone field "' . $phone_field . '" not found in form data');
                error_log('Available fields: ' . implode(', ', array_keys($posted_data)));
            }
            return;
        }
        
        $phone = $posted_data[$phone_field];
        
        if (empty($phone)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('TextLink CF7: Phone number is empty');
            }
            return;
        }
        
        $message = $this->parse_message_template($message_template, $posted_data);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TextLink CF7: Sending SMS to ' . $phone);
            error_log('TextLink CF7: Message: ' . $message);
        }
        
        // Send SMS
        $api = TextLink_API::get_instance();
        $result = $api->send_sms($phone, $message);
        
        // Log result
        if (defined('WP_DEBUG') && WP_DEBUG) {
            if ($result['success']) {
                error_log('TextLink CF7: SMS sent successfully');
            } else {
                error_log('TextLink CF7: SMS failed - ' . $result['error']);
            }
        }
        
        // Schedule reminder if enabled
        $reminder_delay = $settings['reminder_delay'] ?? '';
        if (!empty($reminder_delay) && is_numeric($reminder_delay)) {
            $reminder_message = $settings['reminder_message'] ?? '';
            if (!empty($reminder_message)) {
                TextLink_Reminders::schedule_reminder(
                    $phone,
                    $this->parse_message_template($reminder_message, $posted_data),
                    $reminder_delay,
                    array('form_id' => $form_id)
                );
                
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('TextLink CF7: Reminder scheduled for ' . $reminder_delay . ' minutes');
                }
            }
        }
    }
    
    /**
     * Add TextLink settings panel to CF7
     */
    public function add_cf7_panel($panels) {
        $panels['textlink-panel'] = array(
            'title' => __('TextLink SMS', 'textlink-integration'),
            'callback' => array($this, 'render_cf7_panel')
        );
        return $panels;
    }
    
    /**
     * Render CF7 settings panel
     */
    public function render_cf7_panel($post) {
        $settings = get_post_meta($post->id(), '_textlink_settings', true);
        if (!is_array($settings)) {
            $settings = array(
                'enable_sms' => false,
                'phone_field' => '',
                'message_template' => '',
                'reminder_delay' => '',
                'reminder_message' => ''
            );
        }
        ?>
        <h2><?php echo esc_html(__('TextLink SMS Settings', 'textlink-integration')); ?></h2>
        
        <fieldset>
            <legend>
                <label for="textlink-enable-sms">
                    <input type="checkbox" 
                           id="textlink-enable-sms" 
                           name="textlink[enable_sms]" 
                           value="1" 
                           <?php checked($settings['enable_sms'], true); ?>>
                    <?php echo esc_html(__('Enable SMS notification on form submission', 'textlink-integration')); ?>
                </label>
            </legend>
        </fieldset>
        
        <div id="textlink-sms-fields" style="<?php echo $settings['enable_sms'] ? '' : 'display:none;'; ?>">
            <fieldset>
                <legend><?php echo esc_html(__('Phone Number Field', 'textlink-integration')); ?></legend>
                <input type="text" 
                       id="textlink-phone-field" 
                       name="textlink[phone_field]" 
                       class="large-text" 
                       value="<?php echo esc_attr($settings['phone_field']); ?>"
                       placeholder="your-phone">
                <p class="description">
                    <?php echo esc_html(__('Enter the name of the phone number field in your form (e.g., "your-phone", "tel-123")', 'textlink-integration')); ?>
                </p>
            </fieldset>
            
            <fieldset>
                <legend><?php echo esc_html(__('Message Template', 'textlink-integration')); ?></legend>
                <textarea id="textlink-message-template" 
                          name="textlink[message_template]" 
                          class="large-text" 
                          rows="4"><?php echo esc_textarea($settings['message_template']); ?></textarea>
                <p class="description">
                    <?php echo esc_html(__('Use placeholders like {your-name} to insert form field values. Available variables: {site_name}, {site_url}, {date}, {time}', 'textlink-integration')); ?>
                </p>
            </fieldset>
            
            <fieldset>
                <legend><?php echo esc_html(__('Optional: Reminder Settings', 'textlink-integration')); ?></legend>
                <p>
                    <label for="textlink-reminder-delay">
                        <?php echo esc_html(__('Send reminder after (minutes):', 'textlink-integration')); ?>
                    </label>
                    <input type="number" 
                           id="textlink-reminder-delay" 
                           name="textlink[reminder_delay]" 
                           class="small-text" 
                           value="<?php echo esc_attr($settings['reminder_delay']); ?>"
                           placeholder="1440">
                    <span class="description">
                        <?php echo esc_html(__('Leave empty to disable reminders. Example: 1440 = 24 hours', 'textlink-integration')); ?>
                    </span>
                </p>
                <p>
                    <label for="textlink-reminder-message">
                        <?php echo esc_html(__('Reminder message:', 'textlink-integration')); ?>
                    </label>
                    <textarea id="textlink-reminder-message" 
                              name="textlink[reminder_message]" 
                              class="large-text" 
                              rows="3"><?php echo esc_textarea($settings['reminder_message']); ?></textarea>
                </p>
            </fieldset>
        </div>
        <?php
    }
    
    /**
     * Enqueue scripts for CF7 panel
     */
    public function enqueue_cf7_panel_scripts() {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'toplevel_page_wpcf7') {
            wp_add_inline_script('jquery', "
                jQuery(document).ready(function($) {
                    $('#textlink-enable-sms').on('change', function() {
                        if ($(this).is(':checked')) {
                            $('#textlink-sms-fields').slideDown();
                        } else {
                            $('#textlink-sms-fields').slideUp();
                        }
                    });
                });
            ");
            
            wp_add_inline_style('common', "
                #textlink-panel fieldset {
                    margin: 20px 0;
                    padding: 15px;
                    border: 1px solid #ddd;
                    background: #f9f9f9;
                }
                #textlink-panel legend {
                    font-weight: 600;
                    padding: 0 10px;
                }
                #textlink-panel .description {
                    color: #666;
                    font-style: italic;
                }
            ");
        }
    }
    
    /**
     * Save CF7 settings
     */
    public function save_cf7_settings($contact_form) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TextLink CF7 Save - POST data: ' . print_r($_POST, true));
        }
        
        if (!isset($_POST['textlink'])) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('TextLink CF7 Save: No textlink POST data found');
            }
            return;
        }
        
        $settings = array(
            'enable_sms' => isset($_POST['textlink']['enable_sms']) ? true : false,
            'phone_field' => sanitize_text_field($_POST['textlink']['phone_field'] ?? ''),
            'message_template' => sanitize_textarea_field($_POST['textlink']['message_template'] ?? ''),
            'reminder_delay' => sanitize_text_field($_POST['textlink']['reminder_delay'] ?? ''),
            'reminder_message' => sanitize_textarea_field($_POST['textlink']['reminder_message'] ?? '')
        );
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TextLink CF7 Save - Settings to save: ' . print_r($settings, true));
        }
        
        update_post_meta($contact_form->id(), '_textlink_settings', $settings);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('TextLink CF7 Save - Saved to form ID: ' . $contact_form->id());
        }
    }
    
    /**
     * Handle Gravity Forms submission
     */
    public function handle_gf_submission($entry, $form) {
        $form_id = $form['id'];
        
        // Check if SMS notification is enabled
        $enable_sms = gform_get_meta($entry['id'], 'textlink_enable_sms');
        
        if (!$enable_sms) {
            return;
        }
        
        $phone_field_id = gform_get_meta($form_id, 'textlink_phone_field');
        $message_template = gform_get_meta($form_id, 'textlink_message_template');
        
        if (empty($phone_field_id) || !isset($entry[$phone_field_id])) {
            return;
        }
        
        $phone = $entry[$phone_field_id];
        $message = $this->parse_gf_message_template($message_template, $entry, $form);
        
        // Send SMS
        $api = TextLink_API::get_instance();
        $api->send_sms($phone, $message);
        
        // Schedule reminder if enabled
        $reminder_delay = gform_get_meta($form_id, 'textlink_reminder_delay');
        if (!empty($reminder_delay)) {
            $reminder_message = gform_get_meta($form_id, 'textlink_reminder_message');
            TextLink_Reminders::schedule_reminder(
                $phone,
                $this->parse_gf_message_template($reminder_message, $entry, $form),
                $reminder_delay,
                array('form_id' => $form_id, 'entry_id' => $entry['id'])
            );
        }
    }
    
    /**
     * Handle WPForms submission
     */
    public function handle_wpforms_submission($fields, $entry, $form_data, $entry_id) {
        $form_id = $form_data['id'];
        
        // Check if SMS notification is enabled
        $form_settings = get_post_meta($form_id, 'wpforms', true);
        $enable_sms = isset($form_settings['textlink_enable_sms']) ? $form_settings['textlink_enable_sms'] : false;
        
        if (!$enable_sms) {
            return;
        }
        
        $phone_field_id = $form_settings['textlink_phone_field'] ?? '';
        $message_template = $form_settings['textlink_message_template'] ?? '';
        
        if (empty($phone_field_id) || !isset($fields[$phone_field_id])) {
            return;
        }
        
        $phone = $fields[$phone_field_id]['value'];
        $message = $this->parse_wpforms_message_template($message_template, $fields);
        
        // Send SMS
        $api = TextLink_API::get_instance();
        $api->send_sms($phone, $message);
        
        // Schedule reminder if enabled
        $reminder_delay = $form_settings['textlink_reminder_delay'] ?? '';
        if (!empty($reminder_delay)) {
            $reminder_message = $form_settings['textlink_reminder_message'] ?? '';
            TextLink_Reminders::schedule_reminder(
                $phone,
                $this->parse_wpforms_message_template($reminder_message, $fields),
                $reminder_delay,
                array('form_id' => $form_id, 'entry_id' => $entry_id)
            );
        }
    }
    
    /**
     * Parse message template with form data
     */
    private function parse_message_template($template, $data) {
        if (empty($template)) {
            return '';
        }
        
        // Replace field placeholders like {field_name}
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $template = str_replace('{' . $key . '}', $value, $template);
            }
        }
        
        // Replace common variables
        $template = str_replace('{site_name}', get_bloginfo('name'), $template);
        $template = str_replace('{site_url}', get_site_url(), $template);
        $template = str_replace('{date}', date('Y-m-d'), $template);
        $template = str_replace('{time}', date('H:i'), $template);
        
        return $template;
    }
    
    /**
     * Parse Gravity Forms message template
     */
    private function parse_gf_message_template($template, $entry, $form) {
        if (empty($template)) {
            return '';
        }
        
        // Replace merge tags
        return GFCommon::replace_variables($template, $form, $entry, false, false, false);
    }
    
    /**
     * Parse WPForms message template
     */
    private function parse_wpforms_message_template($template, $fields) {
        if (empty($template)) {
            return '';
        }
        
        foreach ($fields as $field_id => $field) {
            $template = str_replace('{field_' . $field_id . '}', $field['value'], $template);
        }
        
        return $this->parse_message_template($template, array());
    }
}
