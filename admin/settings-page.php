<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <form method="post" action="">
        <?php wp_nonce_field('textlink_settings_action', 'textlink_settings_nonce'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="textlink_api_base_url">API Base URL</label>
                </th>
                <td>
                    <input type="text" 
                           id="textlink_api_base_url" 
                           name="textlink_api_base_url" 
                           value="<?php echo esc_attr(get_option('textlink_api_base_url', 'https://textlinksms.com/api/')); ?>" 
                           class="regular-text">
                    <p class="description">The base URL for TextLink SMS API. Default: https://textlinksms.com/api/ (don't change unless you know what you're doing)</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="textlink_api_key">API Key</label>
                </th>
                <td>
                    <input type="text" 
                           id="textlink_api_key" 
                           name="textlink_api_key" 
                           value="<?php echo esc_attr(get_option('textlink_api_key')); ?>" 
                           class="regular-text">
                    <p class="description">Enter your TextLink API key from your account dashboard.</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="textlink_api_secret">API Secret</label>
                </th>
                <td>
                    <input type="password" 
                           id="textlink_api_secret" 
                           name="textlink_api_secret" 
                           value="<?php echo esc_attr(get_option('textlink_api_secret')); ?>" 
                           class="regular-text">
                    <p class="description">Enter your TextLink API secret (if required).</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="textlink_sender_id">Sender ID</label>
                </th>
                <td>
                    <input type="text" 
                           id="textlink_sender_id" 
                           name="textlink_sender_id" 
                           value="<?php echo esc_attr(get_option('textlink_sender_id')); ?>" 
                           class="regular-text">
                    <p class="description">The sender name that appears on SMS messages (11 characters max).</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="textlink_default_country_code">Default Country Code</label>
                </th>
                <td>
                    <input type="text" 
                           id="textlink_default_country_code" 
                           name="textlink_default_country_code" 
                           value="<?php echo esc_attr(get_option('textlink_default_country_code', '44')); ?>" 
                           class="small-text">
                    <p class="description">Default country code for phone numbers (without + sign). Default: 44 (UK)</p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">Features</th>
                <td>
                    <fieldset>
                        <label>
                            <input type="checkbox" 
                                   name="textlink_enable_logging" 
                                   value="1" 
                                   <?php checked(get_option('textlink_enable_logging'), 1); ?>>
                            Enable SMS logging
                        </label>
                        <br>
                        <label>
                            <input type="checkbox" 
                                   name="textlink_enable_reminders" 
                                   value="1" 
                                   <?php checked(get_option('textlink_enable_reminders'), 1); ?>>
                            Enable scheduled reminders
                        </label>
                        <br>
                        <label>
                            <input type="checkbox" 
                                   name="textlink_enable_chat" 
                                   value="1" 
                                   <?php checked(get_option('textlink_enable_chat'), 1); ?>>
                            Enable chat agent (experimental)
                        </label>
                    </fieldset>
                </td>
            </tr>
        </table>
        
        <p class="submit">
            <input type="submit" 
                   name="textlink_settings_submit" 
                   class="button button-primary" 
                   value="Save Settings">
            
            <button type="button" 
                    id="textlink-test-connection" 
                    class="button">
                Test Connection
            </button>
        </p>
    </form>
    
    <hr>
    
    <h2>Send Test SMS</h2>
    <table class="form-table">
        <tr>
            <th scope="row">
                <label for="test_phone">Phone Number</label>
            </th>
            <td>
                <input type="text" 
                       id="test_phone" 
                       class="regular-text" 
                       placeholder="+44xxxxxxxxxx">
            </td>
        </tr>
        <tr>
            <th scope="row">
                <label for="test_message">Message</label>
            </th>
            <td>
                <textarea id="test_message" 
                          rows="4" 
                          class="large-text">This is a test message from TextLink Integration plugin.</textarea>
            </td>
        </tr>
    </table>
    <p>
        <button type="button" 
                id="textlink-send-test" 
                class="button">
            Send Test SMS
        </button>
    </p>
    
    <div id="textlink-result" style="margin-top: 20px;"></div>
</div>
