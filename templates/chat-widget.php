<div class="textlink-chat-widget">
    <button class="textlink-chat-button" type="button">
        <?php echo esc_html($atts['button_text']); ?>
    </button>
    
    <div class="textlink-chat-window">
        <div class="textlink-chat-header">
            <span>Chat with us</span>
            <button class="textlink-chat-close" type="button">&times;</button>
        </div>
        
        <div class="textlink-chat-messages" id="textlink-messages">
            <div class="textlink-chat-info">
                Send us a message and we'll respond via SMS
            </div>
        </div>
        
        <div class="textlink-chat-input">
            <input type="tel" 
                   class="textlink-chat-phone" 
                   placeholder="Your phone number"
                   value="">
            <textarea class="textlink-chat-message" 
                      placeholder="<?php echo esc_attr($atts['message_placeholder']); ?>"
                      rows="2"></textarea>
            <button type="button" class="textlink-chat-send">Send</button>
        </div>
    </div>
</div>

<style>
.textlink-chat-widget {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.textlink-chat-button {
    background: #0073aa;
    color: #fff;
    padding: 15px 25px;
    border-radius: 50px;
    border: none;
    cursor: pointer;
    font-size: 16px;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}

.textlink-chat-button:hover {
    background: #005a87;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.2);
}

.textlink-chat-window {
    position: fixed;
    bottom: 90px;
    right: 20px;
    width: 350px;
    max-width: calc(100vw - 40px);
    height: 500px;
    max-height: calc(100vh - 150px);
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    display: none;
    flex-direction: column;
}

.textlink-chat-window.active {
    display: flex;
}

.textlink-chat-header {
    background: #0073aa;
    color: #fff;
    padding: 15px 20px;
    border-radius: 12px 12px 0 0;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.textlink-chat-close {
    background: none;
    border: none;
    color: #fff;
    font-size: 24px;
    cursor: pointer;
    padding: 0;
    width: 30px;
    height: 30px;
    line-height: 1;
}

.textlink-chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: #f5f5f5;
}

.textlink-chat-info {
    background: #fff;
    padding: 12px 15px;
    border-radius: 8px;
    color: #666;
    font-size: 14px;
    text-align: center;
    margin-bottom: 10px;
}

.textlink-chat-input {
    border-top: 1px solid #e0e0e0;
    padding: 15px;
    background: #fff;
    border-radius: 0 0 12px 12px;
}

.textlink-chat-input input,
.textlink-chat-input textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    font-family: inherit;
    margin-bottom: 10px;
}

.textlink-chat-input textarea {
    resize: none;
}

.textlink-chat-send {
    width: 100%;
    background: #0073aa;
    color: #fff;
    border: none;
    padding: 12px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: background 0.2s;
}

.textlink-chat-send:hover {
    background: #005a87;
}

@media (max-width: 480px) {
    .textlink-chat-widget {
        bottom: 10px;
        right: 10px;
    }
    
    .textlink-chat-window {
        bottom: 70px;
        right: 10px;
        width: calc(100vw - 20px);
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    var $widget = $('.textlink-chat-widget');
    var $button = $widget.find('.textlink-chat-button');
    var $window = $widget.find('.textlink-chat-window');
    var $close = $widget.find('.textlink-chat-close');
    var $send = $widget.find('.textlink-chat-send');
    
    $button.on('click', function() {
        $window.addClass('active');
    });
    
    $close.on('click', function() {
        $window.removeClass('active');
    });
    
    $send.on('click', function() {
        var phone = $('.textlink-chat-phone').val().trim();
        var message = $('.textlink-chat-message').val().trim();
        
        if (!phone || !message) {
            alert('Please enter your phone number and message');
            return;
        }
        
        // Send message
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'textlink_send_message',
                nonce: '<?php echo wp_create_nonce('textlink_chat'); ?>',
                phone: phone,
                message: message
            },
            success: function(response) {
                if (response.success) {
                    $('.textlink-chat-message').val('');
                    $('#textlink-messages').append(
                        '<div class="textlink-chat-info">Message sent! We\'ll respond via SMS shortly.</div>'
                    );
                } else {
                    alert('Failed to send message. Please try again.');
                }
            },
            error: function() {
                alert('Connection error. Please try again.');
            }
        });
    });
});
</script>
