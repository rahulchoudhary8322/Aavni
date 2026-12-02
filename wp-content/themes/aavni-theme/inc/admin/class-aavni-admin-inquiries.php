<?php
/**
 * AAVNI Customer Inquiries Hub & Notification Engine
 *
 * Handles backend storage, email delivery to store owner,
 * anti-spam protection, and WordPress Admin inquiry management.
 *
 * @package AAVNI
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAVNI_Admin_Inquiries {

    const TABLE_NAME = 'aavni_inquiries';
    const OWNER_EMAIL = 'bnmalegaon@gmail.com';

    /**
     * Initialize DB table and register hooks
     */
    public static function init() {
        self::maybe_create_table();
    }

    /**
     * Get inquiries database table name with WordPress prefix
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_NAME;
    }

    /**
     * Create or upgrade inquiries database table schema
     */
    public static function maybe_create_table() {
        global $wpdb;
        $table_name = self::get_table_name();

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(150) NOT NULL,
            email varchar(150) NOT NULL,
            phone varchar(50) DEFAULT '',
            subject varchar(255) NOT NULL,
            message text NOT NULL,
            replies longtext DEFAULT NULL,
            status varchar(30) NOT NULL DEFAULT 'unread',
            email_sent tinyint(1) NOT NULL DEFAULT 0,
            email_error text DEFAULT NULL,
            ip_address varchar(60) DEFAULT '',
            user_agent varchar(255) DEFAULT '',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status),
            KEY email (email),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Process and Save Contact Form Submission
     *
     * @param array $data Raw POST data
     * @return array [ 'success' => bool, 'error' => string, 'id' => int, 'email_sent' => bool ]
     */
    public static function process_submission($data) {
        global $wpdb;
        self::maybe_create_table();

        // 1. Anti-Spam: Honeypot check
        if (!empty($data['aavni_inquiry_hp'])) {
            // Silently discard bot submission
            return [
                'success'    => false,
                'error'      => 'Security verification failed. Please try again.',
                'id'         => 0,
                'email_sent' => false,
            ];
        }

        // 2. Data Sanitization
        $name    = isset($data['aavni_name']) ? sanitize_text_field(trim($data['aavni_name'])) : '';
        $email   = isset($data['aavni_email']) ? sanitize_email(trim($data['aavni_email'])) : '';
        $phone   = isset($data['aavni_phone']) ? sanitize_text_field(trim($data['aavni_phone'])) : '';
        $subject = isset($data['aavni_subject']) ? sanitize_text_field(trim($data['aavni_subject'])) : '';
        $message = isset($data['aavni_message']) ? sanitize_textarea_field(trim($data['aavni_message'])) : '';

        // 3. Required Fields Validation
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            return [
                'success'    => false,
                'error'      => 'Please fill out all required fields.',
                'id'         => 0,
                'email_sent' => false,
            ];
        }

        if (!is_email($email)) {
            return [
                'success'    => false,
                'error'      => 'Please enter a valid email address.',
                'id'         => 0,
                'email_sent' => false,
            ];
        }

        $table = self::get_table_name();

        // 4. Anti-Duplicate Check: Prevent identical submission within last 60 seconds
        $sixty_secs_ago = date('Y-m-d H:i:s', current_time('timestamp') - 60);
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE email = %s AND subject = %s AND created_at >= %s LIMIT 1",
            $email,
            $subject,
            $sixty_secs_ago
        ));

        if ($existing) {
            return [
                'success'    => false,
                'error'      => 'A duplicate message was recently received. Please wait a moment before submitting again.',
                'id'         => (int) $existing,
                'email_sent' => false,
            ];
        }

        // 5. Save Inquiry to Database
        $ip_address = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? substr(sanitize_text_field($_SERVER['HTTP_USER_AGENT']), 0, 255) : '';
        $now        = current_time('mysql');

        $inserted = $wpdb->insert(
            $table,
            [
                'name'        => $name,
                'email'       => $email,
                'phone'       => $phone,
                'subject'     => $subject,
                'message'     => $message,
                'status'      => 'unread',
                'email_sent'  => 0,
                'email_error' => null,
                'ip_address'  => $ip_address,
                'user_agent'  => $user_agent,
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            ['%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s']
        );

        // Never show success if DB save fails
        if ($inserted === false || empty($wpdb->insert_id)) {
            return [
                'success'    => false,
                'error'      => 'We encountered an issue saving your message. Please try again or reach out directly to customer care.',
                'id'         => 0,
                'email_sent' => false,
            ];
        }

        $inquiry_id = (int) $wpdb->insert_id;

        // 6. Send Email to Store Owner
        $email_result = self::send_owner_email($inquiry_id, [
            'name'       => $name,
            'email'      => $email,
            'phone'      => $phone,
            'subject'    => $subject,
            'message'    => $message,
            'created_at' => $now,
        ]);

        // Update email delivery status in DB
        $wpdb->update(
            $table,
            [
                'email_sent'  => $email_result['sent'] ? 1 : 0,
                'email_error' => $email_result['error'] ?: null,
                'updated_at'  => current_time('mysql'),
            ],
            ['id' => $inquiry_id],
            ['%d', '%s', '%s'],
            ['%d']
        );

        return [
            'success'    => true,
            'error'      => '',
            'id'         => $inquiry_id,
            'email_sent' => (bool) $email_result['sent'],
        ];
    }

    /**
     * Send Inquiry Notification Email to Store Owner
     *
     * @param int   $inquiry_id
     * @param array $data
     * @return array [ 'sent' => bool, 'error' => string ]
     */
    public static function send_owner_email($inquiry_id, $data) {
        $owner_email = self::OWNER_EMAIL;

        // Sender Configuration: Valid domain email and proper sender name
        $sender_name  = 'AAVNI Luxury Apparel';
        $sender_email = function_exists('aavni_get_support_email') ? aavni_get_support_email() : 'care@aavniclothing.com';
        if (empty($sender_email) || !is_email($sender_email)) {
            $sender_email = get_option('admin_email');
        }

        $cust_name    = $data['name'];
        $cust_email   = $data['email'];
        $cust_phone   = !empty($data['phone']) ? $data['phone'] : 'Not provided';
        $cust_subject = $data['subject'];
        $cust_msg     = $data['message'];
        $date_formatted = date_i18n('d M Y, h:i A (T)', strtotime($data['created_at']));

        $email_subject = sprintf('New Customer Inquiry #%d: %s [%s]', $inquiry_id, $cust_subject, $cust_name);

        // Build HTML Message
        $html = self::build_inquiry_email_html([
            'id'             => $inquiry_id,
            'name'           => $cust_name,
            'email'          => $cust_email,
            'phone'          => $cust_phone,
            'subject'        => $cust_subject,
            'message'        => $cust_msg,
            'date_formatted' => $date_formatted,
        ]);

        // Headers: Reply-To set to customer's email; From set to website domain email
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            sprintf('From: %s <%s>', $sender_name, $sender_email),
            sprintf('Reply-To: %s <%s>', $cust_name, $cust_email),
            'X-AAVNI-Inquiry-ID: ' . $inquiry_id,
        ];

        // Track mail delivery error if any
        $last_mail_error = '';
        $error_catcher = function($wp_error) use (&$last_mail_error) {
            if (is_wp_error($wp_error)) {
                $last_mail_error = $wp_error->get_error_message();
            }
        };
        add_action('wp_mail_failed', $error_catcher);

        $sent = wp_mail($owner_email, $email_subject, $html, $headers);

        remove_action('wp_mail_failed', $error_catcher);

        return [
            'sent'  => (bool) $sent,
            'error' => $sent ? '' : ($last_mail_error ?: 'Mail delivery failed or no local mail transport configured.'),
        ];
    }

    /**
     * Build Elegant Luxury HTML Email Template
     *
     * @param array $d
     * @return string
     */
    private static function build_inquiry_email_html($d) {
        $view_url = admin_url('admin.php?page=aavni-inquiries&view_id=' . $d['id']);
        $nl_msg   = nl2br(esc_html($d['message']));

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Inquiry</title>
</head>
<body style="margin: 0; padding: 30px 10px; background-color: #FDFBF7; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #1B1A18;">
    <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="620" border="0" cellspacing="0" cellpadding="0" style="max-width: 620px; background: #FFFFFF; border: 1px solid #E8E3DC; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,0.06);">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1B1A18 0%, #2D2724 100%); padding: 32px 36px; text-align: left; border-bottom: 3px solid #C5A880;">
                            <div style="font-size: 11px; letter-spacing: 0.22em; text-transform: uppercase; color: #C5A880; font-weight: 700; margin-bottom: 6px;">AAVNI LUXURY APPAREL</div>
                            <h1 style="margin: 0; font-size: 22px; color: #FFFFFF; font-weight: 600; letter-spacing: 0.3px;">New Customer Inquiry</h1>
                            <div style="font-size: 13px; color: #B3ADA5; margin-top: 6px;">Inquiry Reference #' . esc_html($d['id']) . ' &bull; Received ' . esc_html($d['date_formatted']) . '</div>
                        </td>
                    </tr>

                    <!-- Customer Info Grid -->
                    <tr>
                        <td style="padding: 28px 36px 12px 36px;">
                            <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background: #FAF7F2; border: 1px solid #EBE5DC; border-radius: 8px; padding: 18px 22px;">
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #6B655C; width: 140px; font-weight: 600;">Customer Name:</td>
                                    <td style="padding: 6px 0; font-size: 14px; color: #1B1A18; font-weight: 600;">' . esc_html($d['name']) . '</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #6B655C; font-weight: 600;">Email Address:</td>
                                    <td style="padding: 6px 0; font-size: 14px; color: #A85A48; font-weight: 600;">
                                        <a href="mailto:' . esc_attr($d['email']) . '" style="color: #A85A48; text-decoration: none;">' . esc_html($d['email']) . '</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #6B655C; font-weight: 600;">Phone Number:</td>
                                    <td style="padding: 6px 0; font-size: 14px; color: #1B1A18;">' . esc_html($d['phone']) . '</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #6B655C; font-weight: 600;">Subject:</td>
                                    <td style="padding: 6px 0; font-size: 14px; color: #1B1A18; font-weight: 600;">' . esc_html($d['subject']) . '</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; font-size: 13px; color: #6B655C; font-weight: 600;">Received At:</td>
                                    <td style="padding: 6px 0; font-size: 13px; color: #6B655C;">' . esc_html($d['date_formatted']) . '</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Message Body -->
                    <tr>
                        <td style="padding: 16px 36px 28px 36px;">
                            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.12em; color: #A85A48; font-weight: 700; margin-bottom: 10px;">Customer Message:</div>
                            <div style="background: #FFFFFF; border-left: 3px solid #A85A48; border-top: 1px solid #EBE5DC; border-right: 1px solid #EBE5DC; border-bottom: 1px solid #EBE5DC; border-radius: 4px; padding: 20px; font-size: 14.5px; line-height: 1.65; color: #2C2926;">
                                ' . $nl_msg . '
                            </div>
                        </td>
                    </tr>

                    <!-- Action Buttons -->
                    <tr>
                        <td style="padding: 0 36px 32px 36px; text-align: left;">
                            <a href="mailto:' . esc_attr($d['email']) . '?subject=' . rawurlencode('Re: ' . $d['subject']) . '" style="display: inline-block; background: #A85A48; color: #FFFFFF; padding: 12px 26px; border-radius: 6px; font-size: 13.5px; font-weight: 600; text-decoration: none; margin-right: 12px;">Reply via Email</a>
                            <a href="' . esc_url($view_url) . '" style="display: inline-block; background: #FAF6F0; border: 1px solid #C5A880; color: #8B4232; padding: 11px 22px; border-radius: 6px; font-size: 13.5px; font-weight: 600; text-decoration: none;">Open in WordPress Admin</a>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background: #F8F5EF; border-top: 1px solid #EAE4DA; padding: 20px 36px; font-size: 12px; color: #8C8479; text-align: center; line-height: 1.5;">
                            This is an automated notification from the AAVNI Contact Form Inquiry System.<br>
                            To respond to the customer, simply reply directly to this email.
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    }

    /**
     * Send Reply Email to Customer with Owner Email configured as Reply-To
     *
     * @param object $inquiry
     * @param string $reply_text
     * @return bool
     */
    public static function send_customer_reply_email($inquiry, $reply_text) {
        $customer_email = $inquiry->email;
        $customer_name  = $inquiry->name;
        $owner_email    = self::OWNER_EMAIL; // bnmalegaon@gmail.com

        $sender_name  = 'AAVNI Luxury Apparel';
        $sender_email = function_exists('aavni_get_support_email') ? aavni_get_support_email() : 'care@aavniclothing.com';
        if (empty($sender_email) || !is_email($sender_email)) {
            $sender_email = get_option('admin_email');
        }

        $subject = 'Response to your inquiry: ' . $inquiry->subject . ' — AAVNI';
        $html    = self::build_customer_reply_html($inquiry, $reply_text, $owner_email);

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            sprintf('From: %s <%s>', $sender_name, $sender_email),
            sprintf('Reply-To: AAVNI Store <%s>', $owner_email),
            'X-AAVNI-Inquiry-Reply: ' . $inquiry->id,
        ];

        return (bool) wp_mail($customer_email, $subject, $html, $headers);
    }

    /**
     * Build Elegant Luxury HTML Email for Customer Reply
     *
     * @param object $inquiry
     * @param string $reply_text
     * @param string $owner_email
     * @return string
     */
    private static function build_customer_reply_html($inquiry, $reply_text, $owner_email) {
        $nl_reply = nl2br(esc_html($reply_text));
        $nl_orig  = nl2br(esc_html($inquiry->message));
        $date_str = date_i18n('d M Y, h:i A', strtotime($inquiry->created_at));

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AAVNI Customer Care Response</title>
</head>
<body style="margin: 0; padding: 30px 10px; background-color: #FDFBF7; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #1B1A18;">
    <table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0">
        <tr>
            <td align="center">
                <table role="presentation" width="620" border="0" cellspacing="0" cellpadding="0" style="max-width: 620px; background: #FFFFFF; border: 1px solid #E8E3DC; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,0.06);">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1B1A18 0%, #2D2724 100%); padding: 32px 36px; text-align: left; border-bottom: 3px solid #C5A880;">
                            <div style="font-size: 11px; letter-spacing: 0.22em; text-transform: uppercase; color: #C5A880; font-weight: 700; margin-bottom: 6px;">AAVNI LUXURY APPAREL</div>
                            <h1 style="margin: 0; font-size: 22px; color: #FFFFFF; font-weight: 600; letter-spacing: 0.3px;">Response to Your Inquiry</h1>
                            <div style="font-size: 13px; color: #B3ADA5; margin-top: 6px;">Reference #' . esc_html($inquiry->id) . ' &bull; ' . esc_html($inquiry->subject) . '</div>
                        </td>
                    </tr>

                    <!-- Greeting & Reply Content -->
                    <tr>
                        <td style="padding: 28px 36px 12px 36px;">
                            <p style="font-size: 15px; color: #1B1A18; margin: 0 0 16px 0; font-weight: 600;">Dear ' . esc_html($inquiry->name) . ',</p>
                            <p style="font-size: 14.5px; color: #4A453E; line-height: 1.6; margin: 0 0 20px 0;">
                                Thank you for contacting AAVNI. Our team has reviewed your message and here is our response:
                            </p>

                            <div style="background: #FFFDF9; border-left: 4px solid #A85A48; border-top: 1px solid #EAE5DE; border-right: 1px solid #EAE5DE; border-bottom: 1px solid #EAE5DE; border-radius: 6px; padding: 22px 24px; font-size: 15px; line-height: 1.7; color: #1B1A18; margin-bottom: 24px;">
                                ' . $nl_reply . '
                            </div>
                        </td>
                    </tr>

                    <!-- Original Message Reference -->
                    <tr>
                        <td style="padding: 0 36px 28px 36px;">
                            <div style="background: #FAF7F2; border: 1px solid #EBE5DC; border-radius: 8px; padding: 18px 22px;">
                                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: #8C8479; font-weight: 700; margin-bottom: 6px;">
                                    Your Original Inquiry (' . esc_html($date_str) . ')
                                </div>
                                <div style="font-size: 13.5px; color: #555047; line-height: 1.6; font-style: italic;">
                                    "' . $nl_orig . '"
                                </div>
                            </div>
                        </td>
                    </tr>

                    <!-- Communication Info -->
                    <tr>
                        <td style="padding: 0 36px 28px 36px;">
                            <p style="font-size: 13px; color: #6B655C; margin: 0; line-height: 1.6;">
                                Need further assistance? You can <strong>reply directly to this email</strong>, and your reply will reach our store owner at <strong>' . esc_html($owner_email) . '</strong>.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background: #F8F5EF; border-top: 1px solid #EAE4DA; padding: 20px 36px; font-size: 12px; color: #8C8479; text-align: center; line-height: 1.5;">
                            AAVNI Luxury Apparel &bull; Contemporary Indian Fashion<br>
                            Operating Hours: Mon - Sat: 10:00 AM - 7:00 PM IST
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    }

    /**
     * Handle Admin POST/GET Actions for Inquiries
     */
    public static function handle_actions() {
        if (!current_user_can('edit_shop_orders') && !current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $table = self::get_table_name();

        $action = isset($_REQUEST['aavni_action']) ? sanitize_text_field($_REQUEST['aavni_action']) : (isset($_REQUEST['action']) ? sanitize_text_field($_REQUEST['action']) : '');

        // Mark as Read / Unread
        if ($action === 'aavni_mark_inquiry_read' || $action === 'aavni_mark_inquiry_unread') {
            check_admin_referer('aavni_inquiry_action_nonce');
            $id = isset($_GET['inquiry_id']) ? absint($_GET['inquiry_id']) : 0;
            if ($id > 0) {
                $new_status = ($action === 'aavni_mark_inquiry_read') ? 'read' : 'unread';
                $wpdb->update(
                    $table,
                    ['status' => $new_status, 'updated_at' => current_time('mysql')],
                    ['id' => $id],
                    ['%s', '%s'],
                    ['%d']
                );
            }
            wp_safe_redirect(remove_query_arg(['aavni_action', 'action', '_wpnonce', 'inquiry_id'], wp_get_referer() ?: admin_url('admin.php?page=aavni-inquiries')));
            exit;
        }

        // Delete Inquiry
        if ($action === 'aavni_delete_inquiry') {
            check_admin_referer('aavni_inquiry_action_nonce');
            $id = isset($_GET['inquiry_id']) ? absint($_GET['inquiry_id']) : 0;
            if ($id > 0) {
                $wpdb->delete($table, ['id' => $id], ['%d']);
            }
            wp_safe_redirect(remove_query_arg(['aavni_action', 'action', '_wpnonce', 'inquiry_id'], admin_url('admin.php?page=aavni-inquiries')));
            exit;
        }

        // Resend Owner Notification Email
        if ($action === 'aavni_resend_inquiry_email') {
            check_admin_referer('aavni_inquiry_action_nonce');
            $id = isset($_GET['inquiry_id']) ? absint($_GET['inquiry_id']) : 0;
            if ($id > 0) {
                $inquiry = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
                if ($inquiry) {
                    $email_res = self::send_owner_email($inquiry->id, [
                        'name'       => $inquiry->name,
                        'email'      => $inquiry->email,
                        'phone'      => $inquiry->phone,
                        'subject'    => $inquiry->subject,
                        'message'    => $inquiry->message,
                        'created_at' => $inquiry->created_at,
                    ]);
                    $wpdb->update(
                        $table,
                        [
                            'email_sent'  => $email_res['sent'] ? 1 : 0,
                            'email_error' => $email_res['error'] ?: null,
                            'updated_at'  => current_time('mysql'),
                        ],
                        ['id' => $id],
                        ['%d', '%s', '%s'],
                        ['%d']
                    );
                }
            }
            wp_safe_redirect(add_query_arg(['page' => 'aavni-inquiries', 'resend' => '1'], admin_url('admin.php')));
            exit;
        }

        // Reply Directly to Customer from Admin Panel
        if ($action === 'reply_inquiry' || (isset($_POST['aavni_action']) && $_POST['aavni_action'] === 'reply_inquiry')) {
            check_admin_referer('aavni_inquiry_reply_nonce', 'aavni_inquiry_reply_nonce_field');
            $id = isset($_POST['inquiry_id']) ? absint($_POST['inquiry_id']) : 0;
            $reply_message = isset($_POST['admin_reply_message']) ? sanitize_textarea_field(trim($_POST['admin_reply_message'])) : '';

            if ($id > 0 && !empty($reply_message)) {
                $inquiry = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
                if ($inquiry) {
                    $replies = json_decode($inquiry->replies, true) ?: [];
                    $replies[] = [
                        'author'  => wp_get_current_user()->display_name . ' (AAVNI Customer Care)',
                        'message' => $reply_message,
                        'time'    => current_time('mysql'),
                    ];

                    // Send email to customer with Reply-To set to owner email
                    self::send_customer_reply_email($inquiry, $reply_message);

                    $wpdb->update(
                        $table,
                        [
                            'replies'    => wp_json_encode($replies),
                            'status'     => 'read',
                            'updated_at' => current_time('mysql'),
                        ],
                        ['id' => $id],
                        ['%s', '%s', '%s'],
                        ['%d']
                    );
                }
            }

            $is_frontend = isset($_POST['is_frontend_portal']) || (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'admin-portal') !== false);
            if ($is_frontend) {
                $redirect = add_query_arg(['tab' => 'inquiries', 'view_id' => $id, 'reply_sent' => '1'], home_url('/admin-portal/'));
            } else {
                $redirect = add_query_arg(['page' => 'aavni-inquiries', 'view_id' => $id, 'reply_sent' => '1'], admin_url('admin.php'));
            }
            wp_safe_redirect($redirect);
            exit;
        }
    }

    /**
     * Render Customer Inquiries Admin Screen
     */
    public static function render() {
        if (!current_user_can('edit_shop_orders') && !current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access the customer inquiries hub.', 'aavni'));
        }

        global $wpdb;
        self::maybe_create_table();
        $table = self::get_table_name();

        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $search        = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $view_id       = isset($_GET['view_id']) ? absint($_GET['view_id']) : 0;
        $paged         = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $limit         = 20;
        $offset        = ($paged - 1) * $limit;

        // Where clauses
        $where_clauses = ['1=1'];
        $where_params  = [];

        if (!empty($status_filter) && in_array($status_filter, ['unread', 'read'], true)) {
            $where_clauses[] = 'status = %s';
            $where_params[]  = $status_filter;
        }

        if (!empty($search)) {
            $where_clauses[] = '(name LIKE %s OR email LIKE %s OR phone LIKE %s OR subject LIKE %s OR message LIKE %s)';
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where_params[] = $like;
            $where_params[] = $like;
            $where_params[] = $like;
            $where_params[] = $like;
            $where_params[] = $like;
        }

        $where_sql = implode(' AND ', $where_clauses);

        // Counts
        $total_items = !empty($where_params)
            ? (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE {$where_sql}", $where_params))
            : (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE {$where_sql}");

        $total_pages = max(1, ceil($total_items / $limit));

        $fetch_sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
        $fetch_params = array_merge($where_params, [$limit, $offset]);
        $inquiries    = $wpdb->get_results($wpdb->prepare($fetch_sql, $fetch_params));

        // Metric counts
        $total_count  = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        $unread_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'unread'");
        $read_count   = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'read'");
        $failed_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE email_sent = 0");

        // URL builder for seamless support in both WP-Admin and Frontend Admin-Portal
        $is_frontend = (!is_admin() || (function_exists('is_page') && is_page('admin-portal')));
        $page_url = function($args = []) use ($is_frontend) {
            if ($is_frontend) {
                $query = array_merge(['tab' => 'inquiries'], $args);
                return add_query_arg($query, home_url('/admin-portal/'));
            } else {
                $query = array_merge(['page' => 'aavni-inquiries'], $args);
                return add_query_arg($query, admin_url('admin.php'));
            }
        };

        // Single viewed inquiry
        $viewed_inquiry = null;
        if ($view_id > 0) {
            $viewed_inquiry = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $view_id));
            if ($viewed_inquiry && $viewed_inquiry->status === 'unread') {
                // Auto mark viewed inquiry as read
                $wpdb->update($table, ['status' => 'read', 'updated_at' => current_time('mysql')], ['id' => $view_id]);
                $viewed_inquiry->status = 'read';
                $unread_count = max(0, $unread_count - 1);
                $read_count++;
            }
        }

        $action_nonce = wp_create_nonce('aavni_inquiry_action_nonce');
        ?>
        <div class="wrap aavni-admin-wrap">
            
            <!-- Admin Header -->
            <div class="aavni-admin-header">
                <div class="aavni-header-title-group">
                    <div class="aavni-header-logo-badge">✉️</div>
                    <div>
                        <h1 class="aavni-header-title">Customer Inquiries</h1>
                        <p class="aavni-header-subtitle">Direct messages from the AAVNI Contact Us page &bull; Real-time delivery to bnmalegaon@gmail.com</p>
                    </div>
                </div>
                <div style="font-size: 13px; color: #C5A880; font-weight: 500;">
                    Owner Email: <strong>bnmalegaon@gmail.com</strong>
                </div>
            </div>

            <!-- Submenu Navigation Pills -->
            <?php AAVNI_Admin_Core::render_nav_bar('inquiries'); ?>

            <?php if (isset($_GET['resend'])) : ?>
                <div class="notice notice-success is-dismissible" style="margin: 0 0 20px 0;">
                    <p>Inquiry email retry triggered. Status updated in table below.</p>
                </div>
            <?php endif; ?>

            <!-- Metric KPI Cards -->
            <div class="aavni-kpi-grid">
                <a href="<?php echo esc_url($page_url()); ?>" class="aavni-kpi-card <?php echo empty($status_filter) ? 'is-accent-gold' : ''; ?>" style="text-decoration: none;">
                    <div class="aavni-kpi-top">
                        <span class="aavni-kpi-label">Total Inquiries</span>
                        <span class="aavni-kpi-icon">📬</span>
                    </div>
                    <div class="aavni-kpi-value"><?php echo number_format($total_count); ?></div>
                    <div class="aavni-kpi-subtext">All contact submissions</div>
                </a>

                <a href="<?php echo esc_url($page_url(['status' => 'unread'])); ?>" class="aavni-kpi-card <?php echo $unread_count > 0 ? 'is-accent-terracotta' : ''; ?>" style="text-decoration: none;">
                    <div class="aavni-kpi-top">
                        <span class="aavni-kpi-label">Unread Messages</span>
                        <span class="aavni-kpi-icon">🔴</span>
                    </div>
                    <div class="aavni-kpi-value" style="<?php echo $unread_count > 0 ? 'color: var(--aavni-admin-terracotta); font-weight: 700;' : ''; ?>">
                        <?php echo number_format($unread_count); ?>
                    </div>
                    <div class="aavni-kpi-subtext"><?php echo $unread_count > 0 ? 'Needs response' : 'All caught up'; ?></div>
                </a>

                <a href="<?php echo esc_url($page_url(['status' => 'read'])); ?>" class="aavni-kpi-card" style="text-decoration: none;">
                    <div class="aavni-kpi-top">
                        <span class="aavni-kpi-label">Read / Resolved</span>
                        <span class="aavni-kpi-icon">✅</span>
                    </div>
                    <div class="aavni-kpi-value"><?php echo number_format($read_count); ?></div>
                    <div class="aavni-kpi-subtext">Archived customer messages</div>
                </a>

                <div class="aavni-kpi-card">
                    <div class="aavni-kpi-top">
                        <span class="aavni-kpi-label">Email Dispatch Status</span>
                        <span class="aavni-kpi-icon">⚡</span>
                    </div>
                    <div class="aavni-kpi-value" style="font-size: 22px;">
                        <?php if ($failed_count === 0 && $total_count > 0) : ?>
                            <span style="color: #2e7d32;">100% Delivered</span>
                        <?php elseif ($failed_count > 0) : ?>
                            <span style="color: #e65100; font-size: 20px;"><?php echo $failed_count; ?> Local / Offline</span>
                        <?php else : ?>
                            <span style="color: #6B655C; font-size: 20px;">Ready</span>
                        <?php endif; ?>
                    </div>
                    <div class="aavni-kpi-subtext">To: bnmalegaon@gmail.com</div>
                </div>
            </div>

            <!-- Single Inquiry Detail Modal / Full Card View -->
            <?php if ($viewed_inquiry) : ?>
                <div style="background: #FFFFFF; border: 2px solid var(--aavni-admin-gold); border-radius: var(--aavni-admin-radius); padding: 28px 32px; margin-bottom: 28px; box-shadow: var(--aavni-admin-shadow-hover);">
                    <?php if (isset($_GET['reply_sent'])) : ?>
                        <div style="background: #e8f5e9; border: 1px solid #c8e6c9; color: #2e7d32; padding: 14px 20px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 18px;">✅</span>
                            <div>Reply email successfully sent to customer (<strong><?php echo esc_html($viewed_inquiry->email); ?></strong>). Any replies from the customer will route directly to <strong><?php echo esc_html(self::OWNER_EMAIL); ?></strong>.</div>
                        </div>
                    <?php endif; ?>

                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; border-bottom: 1px solid var(--aavni-admin-border); padding-bottom: 16px;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                                <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; background: var(--aavni-admin-gold-light); color: var(--aavni-admin-gold-dark); padding: 4px 10px; border-radius: 4px; font-weight: 700;">
                                    Inquiry #<?php echo esc_html($viewed_inquiry->id); ?>
                                </span>
                                <?php if ($viewed_inquiry->status === 'unread') : ?>
                                    <span style="background: #ffebee; color: #c62828; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 4px;">UNREAD</span>
                                <?php else : ?>
                                    <span style="background: #e8f5e9; color: #2e7d32; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 4px;">READ</span>
                                <?php endif; ?>

                                <?php if ($viewed_inquiry->email_sent) : ?>
                                    <span style="background: #e8f5e9; color: #2e7d32; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 4px;">
                                        ✉️ Email Delivered to bnmalegaon@gmail.com
                                    </span>
                                <?php else : ?>
                                    <span style="background: #fff3e0; color: #e65100; font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 4px;" title="<?php echo esc_attr($viewed_inquiry->email_error); ?>">
                                        ⚠️ Email Offline / Pending
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h2 style="margin: 0; font-family: var(--aavni-font-display); font-size: 24px; color: var(--aavni-admin-dark);">
                                <?php echo esc_html($viewed_inquiry->subject); ?>
                            </h2>
                        </div>
                        <a href="<?php echo esc_url($page_url()); ?>" class="button" style="font-weight: 600;">
                            &times; Close Inquiry Details
                        </a>
                    </div>

                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 24px;">
                        <div>
                            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--aavni-admin-terracotta); font-weight: 700; margin-bottom: 8px;">
                                Complete Customer Message
                            </div>
                            <div style="background: #FAF7F2; border-left: 4px solid var(--aavni-admin-terracotta); padding: 20px; border-radius: 6px; font-size: 15px; line-height: 1.7; color: var(--aavni-admin-dark); white-space: pre-wrap;"><?php echo esc_html($viewed_inquiry->message); ?></div>

                            <!-- Conversation History / Sent Responses -->
                            <?php
                            $inq_replies = !empty($viewed_inquiry->replies) ? json_decode($viewed_inquiry->replies, true) : [];
                            if (!empty($inq_replies)) : ?>
                                <div style="margin-top: 24px;">
                                    <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: #2e7d32; font-weight: 700; margin-bottom: 12px;">
                                        Sent Responses (<?php echo count($inq_replies); ?>)
                                    </div>
                                    <?php foreach ($inq_replies as $rep) : ?>
                                        <div style="background: #FFFDF9; border: 1px solid var(--aavni-admin-gold); border-left: 4px solid #2e7d32; border-radius: 6px; padding: 16px 20px; margin-bottom: 12px;">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                                <strong style="font-size: 13.5px; color: var(--aavni-admin-dark);">
                                                    ✉️ <?php echo esc_html($rep['author'] ?? 'AAVNI Customer Care'); ?>
                                                </strong>
                                                <span style="font-size: 12px; color: var(--aavni-admin-muted);">
                                                    <?php echo esc_html(!empty($rep['time']) ? date_i18n('d M Y, h:i A', strtotime($rep['time'])) : ''); ?>
                                                </span>
                                            </div>
                                            <div style="font-size: 14px; line-height: 1.6; color: #2C2926; white-space: pre-wrap;"><?php echo esc_html($rep['message'] ?? ''); ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- In-Dashboard Direct Reply Form -->
                            <div style="margin-top: 24px; background: #FFFFFF; border: 1px solid var(--aavni-admin-border); border-radius: 8px; padding: 22px; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                    <div style="font-size: 13px; font-weight: 700; color: var(--aavni-admin-dark); text-transform: uppercase; letter-spacing: 0.08em;">
                                        ✍️ Send Email Reply to Customer
                                    </div>
                                    <div style="font-size: 12px; color: var(--aavni-admin-muted);">
                                        To: <strong><?php echo esc_html($viewed_inquiry->email); ?></strong>
                                    </div>
                                </div>

                                <form method="post" action="<?php echo esc_url($is_frontend ? home_url('/admin-portal/') : admin_url('admin.php')); ?>">
                                    <?php wp_nonce_field('aavni_inquiry_reply_nonce', 'aavni_inquiry_reply_nonce_field'); ?>
                                    <input type="hidden" name="aavni_action" value="reply_inquiry" />
                                    <input type="hidden" name="inquiry_id" value="<?php echo esc_attr($viewed_inquiry->id); ?>" />
                                    <?php if ($is_frontend) : ?>
                                        <input type="hidden" name="tab" value="inquiries" />
                                        <input type="hidden" name="is_frontend_portal" value="1" />
                                    <?php else : ?>
                                        <input type="hidden" name="page" value="aavni-inquiries" />
                                    <?php endif; ?>

                                    <div style="margin-bottom: 14px;">
                                        <textarea name="admin_reply_message" rows="5" required placeholder="Type your response to <?php echo esc_attr($viewed_inquiry->name); ?> here... When you send, an official email will be delivered to <?php echo esc_attr($viewed_inquiry->email); ?> with owner email (bnmalegaon@gmail.com) as Reply-To." style="width: 100%; padding: 14px; border: 1px solid var(--aavni-admin-border); border-radius: 6px; font-family: inherit; font-size: 14px; line-height: 1.5; resize: vertical; box-sizing: border-box;"></textarea>
                                    </div>

                                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                        <div style="font-size: 12px; color: var(--aavni-admin-muted);">
                                            Reply-To set to: <strong>bnmalegaon@gmail.com</strong>. Customer replies route directly to the store owner.
                                        </div>
                                        <button type="submit" class="button button-primary" style="background: var(--aavni-admin-terracotta); border-color: var(--aavni-admin-terracotta); padding: 8px 24px; font-weight: 600; font-size: 13.5px; height: auto;">
                                            ✉️ Send Email Response
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div style="background: #FFFFFF; border: 1px solid var(--aavni-admin-border); border-radius: 8px; padding: 20px;">
                            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: var(--aavni-admin-muted); font-weight: 700; margin-bottom: 14px;">
                                Customer Details
                            </div>
                            <table style="width: 100%; font-size: 13.5px; border-collapse: collapse;">
                                <tr>
                                    <td style="padding: 6px 0; color: var(--aavni-admin-muted); font-weight: 500;">Name:</td>
                                    <td style="padding: 6px 0; font-weight: 600; color: var(--aavni-admin-dark);"><?php echo esc_html($viewed_inquiry->name); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: var(--aavni-admin-muted); font-weight: 500;">Email:</td>
                                    <td style="padding: 6px 0;">
                                        <a href="mailto:<?php echo esc_attr($viewed_inquiry->email); ?>?subject=<?php echo rawurlencode('Re: ' . $viewed_inquiry->subject); ?>" style="color: var(--aavni-admin-terracotta); font-weight: 600; text-decoration: none;">
                                            <?php echo esc_html($viewed_inquiry->email); ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: var(--aavni-admin-muted); font-weight: 500;">Phone:</td>
                                    <td style="padding: 6px 0; font-weight: 600;">
                                        <?php if (!empty($viewed_inquiry->phone)) : ?>
                                            <a href="tel:<?php echo esc_attr($viewed_inquiry->phone); ?>" style="color: var(--aavni-admin-dark); text-decoration: none;">
                                                <?php echo esc_html($viewed_inquiry->phone); ?>
                                            </a>
                                        <?php else : ?>
                                            <span style="color: var(--aavni-admin-subtle);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: var(--aavni-admin-muted); font-weight: 500;">Submitted:</td>
                                    <td style="padding: 6px 0; color: var(--aavni-admin-muted);"><?php echo esc_html(date_i18n('d M Y, h:i A', strtotime($viewed_inquiry->created_at))); ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: var(--aavni-admin-muted); font-weight: 500;">IP Address:</td>
                                    <td style="padding: 6px 0; font-family: monospace; font-size: 12px; color: var(--aavni-admin-muted);"><?php echo esc_html($viewed_inquiry->ip_address ?: 'Unknown'); ?></td>
                                </tr>
                            </table>

                            <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--aavni-admin-border); display: flex; flex-direction: column; gap: 8px;">
                                <a href="mailto:<?php echo esc_attr($viewed_inquiry->email); ?>?subject=<?php echo rawurlencode('Re: ' . $viewed_inquiry->subject); ?>" class="button button-primary" style="background: var(--aavni-admin-terracotta); border-color: var(--aavni-admin-terracotta); text-align: center;">
                                    ✉️ Reply to Customer via Email
                                </a>
                                <?php if (!$viewed_inquiry->email_sent) : ?>
                                    <a href="<?php echo esc_url(wp_nonce_url($page_url(['aavni_action' => 'aavni_resend_inquiry_email', 'inquiry_id' => $viewed_inquiry->id]), 'aavni_inquiry_action_nonce')); ?>" class="button" style="text-align: center;">
                                        🔄 Retry Sending to Owner Email
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Table Card -->
            <div class="aavni-table-card">
                
                <!-- Action Bar & Search -->
                <div class="aavni-table-header-bar" style="display: flex; justify-content: space-between; align-items: center; padding: 18px 24px; border-bottom: 1px solid var(--aavni-admin-border); flex-wrap: wrap; gap: 14px;">
                    <!-- Filter Pills -->
                    <div style="display: flex; gap: 8px;">
                        <a href="<?php echo esc_url($page_url()); ?>" class="button <?php echo empty($status_filter) ? 'active' : ''; ?>">
                            All Inquiries (<?php echo $total_count; ?>)
                        </a>
                        <a href="<?php echo esc_url($page_url(['status' => 'unread'])); ?>" class="button <?php echo $status_filter === 'unread' ? 'active' : ''; ?>">
                            Unread (<?php echo $unread_count; ?>)
                        </a>
                        <a href="<?php echo esc_url($page_url(['status' => 'read'])); ?>" class="button <?php echo $status_filter === 'read' ? 'active' : ''; ?>">
                            Read (<?php echo $read_count; ?>)
                        </a>
                    </div>

                    <!-- Search Form -->
                    <form method="get" action="<?php echo esc_url($is_frontend ? home_url('/admin-portal/') : admin_url('admin.php')); ?>" style="display: flex; gap: 6px;">
                        <?php if ($is_frontend) : ?>
                            <input type="hidden" name="tab" value="inquiries">
                        <?php else : ?>
                            <input type="hidden" name="page" value="aavni-inquiries">
                        <?php endif; ?>
                        <?php if (!empty($status_filter)) : ?>
                            <input type="hidden" name="status" value="<?php echo esc_attr($status_filter); ?>">
                        <?php endif; ?>
                        <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search inquiries..." style="padding: 6px 12px; border-radius: 4px; border: 1px solid var(--aavni-admin-border); min-width: 220px;">
                        <button type="submit" class="button">Search</button>
                        <?php if (!empty($search)) : ?>
                            <a href="<?php echo esc_url($page_url()); ?>" class="button">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Inquiries Data Table -->
                <table class="wp-list-table widefat fixed striped" style="border: none;">
                    <thead>
                        <tr>
                            <th style="width: 70px;">Status</th>
                            <th style="width: 170px;">Customer</th>
                            <th style="width: 140px;">Contact</th>
                            <th style="width: 180px;">Subject</th>
                            <th>Message Snippet</th>
                            <th style="width: 140px;">Received</th>
                            <th style="width: 130px;">Owner Email</th>
                            <th style="width: 130px; text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($inquiries)) : ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 48px 16px; color: var(--aavni-admin-muted);">
                                    <div style="font-size: 36px; margin-bottom: 12px;">📭</div>
                                    <strong style="font-size: 16px; display: block; margin-bottom: 4px;">No Inquiries Found</strong>
                                    <span><?php echo !empty($search) ? 'No customer inquiries match your search filter.' : 'All customer messages submitted through the Contact Us page will be listed here.'; ?></span>
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($inquiries as $inq) :
                                $is_unread   = ($inq->status === 'unread');
                                $view_link   = $page_url(['view_id' => $inq->id]);
                                $toggle_link = wp_nonce_url(
                                    $page_url([
                                        'aavni_action' => ($is_unread ? 'aavni_mark_inquiry_read' : 'aavni_mark_inquiry_unread'),
                                        'inquiry_id'   => $inq->id,
                                    ]),
                                    'aavni_inquiry_action_nonce'
                                );
                                $delete_link = wp_nonce_url(
                                    $page_url([
                                        'aavni_action' => 'aavni_delete_inquiry',
                                        'inquiry_id'   => $inq->id,
                                    ]),
                                    'aavni_inquiry_action_nonce'
                                );
                            ?>
                                <tr style="<?php echo $is_unread ? 'background-color: #FFFDF9; font-weight: 600;' : ''; ?>">
                                    <td>
                                        <?php if ($is_unread) : ?>
                                            <span style="background: #ffebee; color: #c62828; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px;">NEW</span>
                                        <?php else : ?>
                                            <span style="background: #e8f5e9; color: #2e7d32; font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 4px;">READ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url($view_link); ?>" style="color: var(--aavni-admin-dark); text-decoration: none;">
                                            <strong><?php echo esc_html($inq->name); ?></strong>
                                        </a>
                                        <div style="font-size: 11px; color: var(--aavni-admin-muted);">ID #<?php echo esc_html($inq->id); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size: 13px;">
                                            <a href="mailto:<?php echo esc_attr($inq->email); ?>" style="color: var(--aavni-admin-terracotta); text-decoration: none;">
                                                <?php echo esc_html($inq->email); ?>
                                            </a>
                                        </div>
                                        <?php if (!empty($inq->phone)) : ?>
                                            <div style="font-size: 12px; color: var(--aavni-admin-muted); margin-top: 2px;">
                                                <?php echo esc_html($inq->phone); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url($view_link); ?>" style="color: var(--aavni-admin-dark); text-decoration: none;">
                                            <?php echo esc_html($inq->subject); ?>
                                        </a>
                                    </td>
                                    <td style="color: var(--aavni-admin-muted); font-size: 13px;">
                                        <?php echo esc_html(wp_trim_words($inq->message, 14, '...')); ?>
                                    </td>
                                    <td style="font-size: 12.5px; color: var(--aavni-admin-muted);">
                                        <?php echo esc_html(date_i18n('d M Y, h:i A', strtotime($inq->created_at))); ?>
                                    </td>
                                    <td>
                                        <?php if ($inq->email_sent) : ?>
                                            <span style="color: #2e7d32; font-size: 12px; font-weight: 600;" title="Dispatched to bnmalegaon@gmail.com">
                                                ✓ Sent
                                            </span>
                                        <?php else : ?>
                                            <span style="color: #e65100; font-size: 11.5px; font-weight: 600;" title="<?php echo esc_attr($inq->email_error ?: 'Pending / Offline mail server'); ?>">
                                                ⚠️ Local / Saved
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="<?php echo esc_url($view_link); ?>" class="button button-small" title="Read Complete Inquiry">
                                            View
                                        </a>
                                        <a href="<?php echo esc_url($toggle_link); ?>" class="button button-small" title="<?php echo $is_unread ? 'Mark as Read' : 'Mark as Unread'; ?>">
                                            <?php echo $is_unread ? '✓' : '↺'; ?>
                                        </a>
                                        <a href="<?php echo esc_url($delete_link); ?>" class="button button-small" style="color: #c62828;" onclick="return confirm('Are you sure you want to delete this customer inquiry?');" title="Delete Inquiry">
                                            &times;
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($total_pages > 1) : ?>
                    <div class="tablenav bottom" style="padding: 12px 24px;">
                        <div class="tablenav-pages">
                            <span class="displaying-num"><?php echo sprintf(_n('%s item', '%s items', $total_items, 'aavni'), number_format_i18n($total_items)); ?></span>
                            <?php
                            echo paginate_links([
                                'base'      => $page_url(['paged' => '%#%']),
                                'format'    => '',
                                'prev_text' => '&laquo;',
                                'next_text' => '&raquo;',
                                'total'     => $total_pages,
                                'current'   => $paged,
                            ]);
                            ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

        </div>
        <?php
    }
}
