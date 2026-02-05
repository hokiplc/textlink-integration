jQuery(document).ready(function($) {
    
    // Test Connection
    $('#textlink-test-connection').on('click', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('Testing...');
        
        $.ajax({
            url: textlinkAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'textlink_test_connection',
                nonce: textlinkAdmin.nonce
            },
            success: function(response) {
                showResult(response.success, response.data);
            },
            error: function() {
                showResult(false, 'Connection test failed');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Send Test SMS
    $('#textlink-send-test').on('click', function(e) {
        e.preventDefault();
        
        var phone = $('#test_phone').val();
        var message = $('#test_message').val();
        
        if (!phone || !message) {
            showResult(false, 'Please enter phone number and message');
            return;
        }
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('Sending...');
        
        $.ajax({
            url: textlinkAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'textlink_send_test_sms',
                nonce: textlinkAdmin.nonce,
                phone: phone,
                message: message
            },
            success: function(response) {
                showResult(response.success, response.data);
                if (response.success) {
                    $('#test_message').val('');
                }
            },
            error: function() {
                showResult(false, 'Failed to send test SMS');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Show/hide reminder form
    $('#textlink-create-reminder').on('click', function() {
        $('#textlink-reminder-form').slideToggle();
    });
    
    $('#textlink-cancel-reminder').on('click', function() {
        $('#textlink-reminder-form').slideUp();
        clearReminderForm();
    });
    
    // Save reminder
    $('#textlink-save-reminder').on('click', function(e) {
        e.preventDefault();
        
        var recipient = $('#reminder_recipient').val();
        var message = $('#reminder_message').val();
        var scheduled_at = $('#reminder_scheduled_at').val();
        
        if (!recipient || !message || !scheduled_at) {
            alert('Please fill in all fields');
            return;
        }
        
        var $button = $(this);
        var originalText = $button.text();
        
        $button.prop('disabled', true).text('Scheduling...');
        
        $.ajax({
            url: textlinkAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'textlink_create_reminder',
                nonce: textlinkAdmin.nonce,
                recipient: recipient,
                message: message,
                scheduled_at: scheduled_at
            },
            success: function(response) {
                if (response.success) {
                    alert('Reminder scheduled successfully');
                    $('#textlink-reminder-form').slideUp();
                    clearReminderForm();
                    location.reload();
                } else {
                    alert('Error: ' + response.data);
                }
            },
            error: function() {
                alert('Failed to schedule reminder');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Helper function to show result message
    function showResult(success, message) {
        var $result = $('#textlink-result');
        
        $result
            .removeClass('success error')
            .addClass(success ? 'success' : 'error')
            .html('<p>' + message + '</p>')
            .show();
        
        setTimeout(function() {
            $result.fadeOut();
        }, 5000);
    }
    
    // Helper function to clear reminder form
    function clearReminderForm() {
        $('#reminder_recipient').val('');
        $('#reminder_message').val('');
        $('#reminder_scheduled_at').val('');
    }
    
    // Chat Widget (if present on frontend)
    if ($('.textlink-chat-widget').length > 0) {
        $('.textlink-chat-button').on('click', function() {
            $('.textlink-chat-window').toggle();
        });
        
        $('.textlink-chat-send').on('click', function() {
            var phone = $('.textlink-chat-phone').val();
            var message = $('.textlink-chat-message').val();
            
            if (!phone || !message) {
                return;
            }
            
            $.ajax({
                url: textlinkAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'textlink_send_message',
                    nonce: textlinkAdmin.nonce,
                    phone: phone,
                    message: message
                },
                success: function(response) {
                    if (response.success) {
                        $('.textlink-chat-message').val('');
                        // Update chat display
                    }
                }
            });
        });
    }
});
