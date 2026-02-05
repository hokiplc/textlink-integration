<div class="wrap">
    <h1>SMS Reminders</h1>
    
    <div style="margin-bottom: 20px;">
        <button type="button" class="button button-primary" id="textlink-create-reminder">
            Schedule New Reminder
        </button>
    </div>
    
    <div id="textlink-reminder-form" style="display: none; margin-bottom: 20px; padding: 20px; background: #fff; border: 1px solid #ccc;">
        <h2>Schedule New Reminder</h2>
        <table class="form-table">
            <tr>
                <th><label for="reminder_recipient">Recipient</label></th>
                <td>
                    <input type="text" 
                           id="reminder_recipient" 
                           class="regular-text" 
                           placeholder="+44xxxxxxxxxx">
                </td>
            </tr>
            <tr>
                <th><label for="reminder_message">Message</label></th>
                <td>
                    <textarea id="reminder_message" 
                              rows="4" 
                              class="large-text"></textarea>
                </td>
            </tr>
            <tr>
                <th><label for="reminder_scheduled_at">Schedule For</label></th>
                <td>
                    <input type="datetime-local" 
                           id="reminder_scheduled_at" 
                           class="regular-text">
                </td>
            </tr>
        </table>
        <p>
            <button type="button" 
                    class="button button-primary" 
                    id="textlink-save-reminder">
                Schedule Reminder
            </button>
            <button type="button" 
                    class="button" 
                    id="textlink-cancel-reminder">
                Cancel
            </button>
        </p>
    </div>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Recipient</th>
                <th>Message</th>
                <th>Scheduled At</th>
                <th>Status</th>
                <th>Sent At</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reminders)): ?>
                <tr>
                    <td colspan="6">No reminders found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($reminders as $reminder): ?>
                    <tr>
                        <td><?php echo esc_html($reminder->id); ?></td>
                        <td><?php echo esc_html($reminder->recipient); ?></td>
                        <td><?php echo esc_html(wp_trim_words($reminder->message, 15)); ?></td>
                        <td><?php echo esc_html($reminder->scheduled_at); ?></td>
                        <td>
                            <span class="textlink-status textlink-status-<?php echo esc_attr($reminder->status); ?>">
                                <?php echo esc_html(ucfirst($reminder->status)); ?>
                            </span>
                        </td>
                        <td><?php echo esc_html($reminder->sent_at ?? 'Not sent'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($total_items > $per_page): ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                $total_pages = ceil($total_items / $per_page);
                echo paginate_links(array(
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total' => $total_pages,
                    'current' => $page
                ));
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>
