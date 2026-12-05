<?php
/**
 * Plugin Name: SnipForms
 * Plugin URI:  https://sahildadwal.com
 * Description: Ultimate professional multi-form builder with exact SnipHub SaaS dashboard design, 100% full width layout, submission logs, custom button styling, global country flags, and SMTP configuration.
 * Version:     3.6.0
 * Author:      Sahil Dadwal
 * Author URI:  https://sahildadwal.com
 * License:     GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SNIPFORMS_VERSION', '3.6.0' );
define( 'SNIPFORMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SNIPFORMS_URL', plugin_dir_url( __FILE__ ) );

class SnipForms {

    private static $instance = null;

    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
        add_action( 'admin_init', [ $this, 'handle_form_actions' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
        
        // Shortcodes & Blocks
        add_shortcode( 'snipforms', [ $this, 'render_shortcode' ] );
        add_action( 'init', [ $this, 'register_block' ] );

        // AJAX Submissions & Test Email
        add_action( 'wp_ajax_snipforms_submit', [ $this, 'handle_submission' ] );
        add_action( 'wp_ajax_nopriv_snipforms_submit', [ $this, 'handle_submission' ] );
        add_action( 'wp_ajax_snipforms_test_email', [ $this, 'handle_test_email' ] );
        
        // SMTP Hook
        add_action( 'phpmailer_init', [ $this, 'configure_smtp' ] );
    }

    public function add_admin_menu() {
        add_menu_page(
            'SnipForms',
            'SnipForms',
            'manage_options',
            'snipforms',
            [ $this, 'dashboard_page_html' ],
            'dashicons-feedback',
            30
        );

        add_submenu_page(
            'snipforms',
            'All Forms',
            'All Forms',
            'manage_options',
            'snipforms',
            [ $this, 'dashboard_page_html' ]
        );

        add_submenu_page(
            'snipforms',
            'SMTP Settings',
            'SMTP Settings',
            'manage_options',
            'snipforms-smtp',
            [ $this, 'smtp_page_html' ]
        );

        add_submenu_page(
            'snipforms',
            'Test Email',
            'Test Email',
            'manage_options',
            'snipforms-test',
            [ $this, 'test_email_page_html' ]
        );

        add_submenu_page(
            'snipforms',
            'Submission Logs',
            'Logs & Delivery',
            'manage_options',
            'snipforms-logs',
            [ $this, 'logs_page_html' ]
        );

        add_submenu_page(
            'snipforms',
            'Other Plugins',
            'Other Plugins',
            'manage_options',
            'snipforms-plugins',
            [ $this, 'plugins_page_html' ]
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'snipforms' ) === false ) {
            return;
        }
        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        wp_add_inline_style( 'common', '
            .snipforms-admin-wrap { max-width: 100% !important; margin: 20px 25px 20px 0 !important; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
            .snipforms-top-bar { background: #fff; border: 1px solid #ccd0d5; border-radius: 6px; padding: 15px 25px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); width: 100%; box-sizing: border-box; }
            .snipforms-logo-area { font-size: 20px; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 10px; text-decoration: none; }
            .snipforms-nav-tabs { display: flex; gap: 12px; align-items: center; }
            .snipforms-nav-tabs a { text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: 500; font-size: 14px; color: #334155; background: #f1f5f9; transition: all 0.2s; }
            .snipforms-nav-tabs a:hover, .snipforms-nav-tabs a.active { background: #e2e8f0; color: #0f172a; }
            .snipforms-nav-tabs a.snipforms-btn-primary { background: #10b981; color: #fff; font-weight: 600; }
            .snipforms-nav-tabs a.snipforms-btn-primary:hover { background: #059669; color: #fff; }

            .snipforms-content-card { background: #fff; border: 1px solid #ccd0d5; border-radius: 6px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); width: 100%; box-sizing: border-box; }
            #snipforms-sortable-fields { max-width: 550px; margin: 0; padding: 0; list-style: none; }
            .snipforms-field-item { background: #f8fafc; border: 1px solid #cbd5e1; padding: 12px 16px; margin-bottom: 8px; border-radius: 6px; display: flex; align-items: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04); cursor: grab; }
            .snipforms-field-item:active { cursor: grabbing; }
            .snipforms-field-item .dashicons { margin-right: 12px; color: #64748b; }
            .snipforms-badge-success { background: #ecfdf5; color: #065f46; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 12px; display: inline-block; border: 1px solid #a7f3d0; }
            .snipforms-badge-failed { background: #fef2f2; color: #991b1b; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 12px; display: inline-block; border: 1px solid #fecaca; }
            .snipforms-footer { text-align: center; margin-top: 40px; color: #64748b; font-size: 13px; width: 100%; }
            .snipforms-footer strong { color: #0f172a; }
        ' );
    }

    private function render_admin_header( $current_tab = 'forms' ) {
        $dash_url = admin_url( 'admin.php?page=snipforms' );
        $new_url  = admin_url( 'admin.php?page=snipforms&action=edit' );
        $smtp_url = admin_url( 'admin.php?page=snipforms-smtp' );
        $test_url = admin_url( 'admin.php?page=snipforms-test' );
        $logs_url = admin_url( 'admin.php?page=snipforms-logs' );
        $plug_url = admin_url( 'admin.php?page=snipforms-plugins' );
        ?>
        <div class="snipforms-top-bar">
            <a href="<?php echo esc_url( $dash_url ); ?>" class="snipforms-logo-area">
                <span class="dashicons dashicons-feedback" style="color: #2563eb; font-size: 24px;"></span> SnipForms
            </a>
            <div class="snipforms-nav-tabs">
                <a href="<?php echo esc_url( $dash_url ); ?>" class="<?php echo $current_tab === 'forms' ? 'active' : ''; ?>">All Forms</a>
                <a href="<?php echo esc_url( $smtp_url ); ?>" class="<?php echo $current_tab === 'smtp' ? 'active' : ''; ?>">SMTP Settings</a>
                <a href="<?php echo esc_url( $test_url ); ?>" class="<?php echo $current_tab === 'test' ? 'active' : ''; ?>">Test Email</a>
                <a href="<?php echo esc_url( $logs_url ); ?>" class="<?php echo $current_tab === 'logs' ? 'active' : ''; ?>">Logs</a>
                <a href="<?php echo esc_url( $plug_url ); ?>" class="<?php echo $current_tab === 'plugins' ? 'active' : ''; ?>">Other Plugins</a>
                <a href="<?php echo esc_url( $new_url ); ?>" class="snipforms-btn-primary">+ Add New</a>
            </div>
        </div>
        <?php
    }

    private function render_admin_footer() {
        ?>
        <div class="snipforms-footer">
            <strong>SnipForms</strong> · Professional Contact Form Builder<br>
            Engineered with ❤️ by <strong>Sahil Dadwal</strong><br>
            Engineered for <span style="color: #10b981; font-weight: 600;">Clean Code, Speed, and Zero Bloat</span>.
        </div>
        <?php
    }

    private function get_forms() {
        return get_option( 'snipforms_forms_registry', [] );
    }

    private function save_forms( $forms ) {
        update_option( 'snipforms_forms_registry', $forms );
    }

    private function log_submission( $form_title, $name, $email, $status, $error_msg = '' ) {
        $logs = get_option( 'snipforms_logs', [] );
        array_unshift( $logs, [
            'time'   => current_time( 'mysql' ),
            'title'  => $form_title,
            'name'   => $name,
            'email'  => $email,
            'status' => $status,
            'error'  => $error_msg
        ] );
        if ( count( $logs ) > 100 ) {
            array_pop( $logs );
        }
        update_option( 'snipforms_logs', $logs );
    }

    public function handle_form_actions() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_GET['action'] ) && $_GET['action'] === 'clear_logs' && check_admin_referer( 'snipforms_clear_logs_nonce' ) ) {
            delete_option( 'snipforms_logs' );
            wp_redirect( admin_url( 'admin.php?page=snipforms-logs&cleared=true' ) );
            exit;
        }

        if ( isset( $_POST['snipforms_save_smtp'] ) && check_admin_referer( 'snipforms_smtp_nonce', 'snipforms_smtp_security' ) ) {
            update_option( 'snipforms_smtp_enabled', intval( $_POST['smtp_enabled'] ?? 0 ) );
            update_option( 'snipforms_smtp_host', sanitize_text_field( $_POST['smtp_host'] ?? '' ) );
            update_option( 'snipforms_smtp_port', intval( $_POST['smtp_port'] ?? 587 ) );
            update_option( 'snipforms_smtp_secure', sanitize_text_field( $_POST['smtp_secure'] ?? 'tls' ) );
            update_option( 'snipforms_smtp_auth', intval( $_POST['smtp_auth'] ?? 0 ) );
            update_option( 'snipforms_smtp_user', sanitize_text_field( $_POST['smtp_user'] ?? '' ) );
            update_option( 'snipforms_smtp_pass', sanitize_text_field( $_POST['smtp_pass'] ?? '' ) );
            update_option( 'snipforms_smtp_from', sanitize_email( $_POST['smtp_from'] ?? '' ) );
            update_option( 'snipforms_smtp_from_name', sanitize_text_field( $_POST['smtp_from_name'] ?? '' ) );
            wp_redirect( admin_url( 'admin.php?page=snipforms-smtp&saved=true' ) );
            exit;
        }

        if ( isset( $_GET['action'] ) && $_GET['action'] === 'delete' && isset( $_GET['form_id'] ) ) {
            $form_id = sanitize_text_field( $_GET['form_id'] );
            $forms = $this->get_forms();
            if ( isset( $forms[$form_id] ) ) {
                unset( $forms[$form_id] );
                $this->save_forms( $forms );
            }
            wp_redirect( admin_url( 'admin.php?page=snipforms&deleted=true' ) );
            exit;
        }

        if ( isset( $_POST['snipforms_save_form'] ) && check_admin_referer( 'snipforms_form_nonce', 'snipforms_form_security' ) ) {
            $forms = $this->get_forms();
            $form_id = sanitize_text_field( $_POST['form_id'] );
            if ( empty( $form_id ) ) {
                $form_id = 'form_' . uniqid();
            }

            $fields = isset( $_POST['form_fields'] ) ? array_map( 'sanitize_text_field', $_POST['form_fields'] ) : [ 'name', 'email', 'message' ];

            $forms[$form_id] = [
                'id'            => $form_id,
                'title'         => sanitize_text_field( $_POST['form_title'] ?? 'Untitled Form' ),
                'recipient'     => sanitize_email( $_POST['form_recipient'] ?? get_option( 'admin_email' ) ),
                'fields'        => $fields,
                'button_text'   => sanitize_text_field( $_POST['form_button_text'] ?? 'Send Message' ),
                'button_bg'     => sanitize_text_field( $_POST['form_button_bg'] ?? '#2563eb' ),
                'button_text_color' => sanitize_text_field( $_POST['form_button_text_color'] ?? '#ffffff' ),
                'button_hover_bg'   => sanitize_text_field( $_POST['form_button_hover_bg'] ?? '#1d4ed8' ),
                'success_msg'   => sanitize_text_field( $_POST['form_success_msg'] ?? 'Thank you! Your message has been sent successfully.' ),
            ];

            $this->save_forms( $forms );
            wp_redirect( admin_url( 'admin.php?page=snipforms&saved=true' ) );
            exit;
        }
    }

    public function dashboard_page_html() {
        $action = $_GET['action'] ?? 'list';
        $forms = $this->get_forms();
        ?>
        <div class="wrap snipforms-admin-wrap">
            <?php $this->render_admin_header( 'forms' ); ?>
            
            <?php if ( $action === 'list' ) : ?>
                <?php if ( isset( $_GET['saved'] ) ) : ?>
                    <div class="notice notice-success is-dismissible" style="border-left-color: #10b981;"><p>Form saved successfully.</p></div>
                <?php endif; ?>
                <?php if ( isset( $_GET['deleted'] ) ) : ?>
                    <div class="notice notice-success is-dismissible"><p>Form deleted successfully.</p></div>
                <?php endif; ?>

                <div class="snipforms-content-card">
                    <h2 style="margin-top:0; font-size: 16px; color: #1e293b;">All Contact Forms</h2>
                    <table class="wp-list-table widefat fixed striped" style="border: none; margin-top: 15px;">
                        <thead>
                            <tr>
                                <th style="font-weight: 600; color: #475569;">Form Title</th>
                                <th style="font-weight: 600; color: #475569;">Shortcode</th>
                                <th style="font-weight: 600; color: #475569;">Recipient Email</th>
                                <th style="font-weight: 600; color: #475569;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty( $forms ) ) : ?>
                                <tr><td colspan="4" style="text-align: center; padding: 30px; color: #64748b;">No forms created yet. Click <a href="<?php echo admin_url( 'admin.php?page=snipforms&action=edit' ); ?>">Add New</a> to get started.</td></tr>
                            <?php else : ?>
                                <?php foreach ( $forms as $form ) : ?>
                                    <tr>
                                        <td style="padding: 14px 10px;"><strong><a href="<?php echo admin_url( 'admin.php?page=snipforms&action=edit&form_id=' . esc_attr( $form['id'] ) ); ?>" style="color: #2563eb; text-decoration: none;"><?php echo esc_html( $form['title'] ); ?></a></strong></td>
                                        <td style="padding: 14px 10px;"><code style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; color: #334155;">[snipforms id="<?php echo esc_attr( $form['id'] ); ?>"]</code></td>
                                        <td style="padding: 14px 10px; color: #475569;"><?php echo esc_html( $form['recipient'] ); ?></td>
                                        <td style="padding: 14px 10px;">
                                            <a href="<?php echo admin_url( 'admin.php?page=snipforms&action=edit&form_id=' . esc_attr( $form['id'] ) ); ?>" style="color: #2563eb; text-decoration: none; font-weight: 500;">Edit</a> | 
                                            <a href="<?php echo admin_url( 'admin.php?page=snipforms&action=delete&form_id=' . esc_attr( $form['id'] ) ); ?>" onclick="return confirm('Are you sure you want to delete this form?');" style="color: #ef4444; text-decoration: none; font-weight: 500;">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ( $action === 'edit' ) : 
                $form_id = $_GET['form_id'] ?? '';
                $current = $forms[$form_id] ?? [
                    'id'          => '',
                    'title'       => 'Free Consultation Form',
                    'recipient'   => get_option( 'admin_email' ),
                    'fields'      => [ 'name', 'email', 'phone', 'message' ],
                    'button_text' => 'Send Message',
                    'button_bg'   => '#2563eb',
                    'button_text_color' => '#ffffff',
                    'button_hover_bg'   => '#1d4ed8',
                    'success_msg' => 'Thank you! Your message has been sent successfully.'
                ];
                
                $master_fields = [
                    'name'    => 'Name (Required)',
                    'email'   => 'Email (Required)',
                    'subject' => 'Subject',
                    'phone'   => 'Phone Number (with Global Country Flags & Codes)',
                    'company' => 'Company Name',
                    'website' => 'Website URL',
                    'address' => 'Address',
                    'message' => 'Message (Required)'
                ];
                $active_fields = $current['fields'];
                foreach( array_keys( $master_fields ) as $mf ) {
                    if ( ! in_array( $mf, $active_fields ) && ( $mf === 'name' || $mf === 'email' || $mf === 'message' ) ) {
                        $active_fields[] = $mf;
                    }
                }
                $sorted_fields = [];
                foreach( $active_fields as $af ) {
                    if ( isset( $master_fields[$af] ) ) {
                        $sorted_fields[$af] = $master_fields[$af];
                    }
                }
                foreach( $master_fields as $mk => $mv ) {
                    if ( ! isset( $sorted_fields[$mk] ) ) {
                        $sorted_fields[$mk] = $mv;
                    }
                }
                ?>
                <div class="snipforms-content-card">
                    <h2 style="margin-top: 0; font-size: 18px; color: #1e293b;"><?php echo empty( $form_id ) ? 'Create New Form' : 'Edit Form: ' . esc_html( $current['title'] ); ?></h2>
                    <form method="POST" action="<?php echo admin_url( 'admin.php?page=snipforms' ); ?>">
                        <?php wp_nonce_field( 'snipforms_form_nonce', 'snipforms_form_security' ); ?>
                        <input type="hidden" name="form_id" value="<?php echo esc_attr( $current['id'] ); ?>">
                        <input type="hidden" name="snipforms_save_form" value="1">

                        <table class="form-table">
                            <tr>
                                <th style="width: 240px;"><label for="form_title" style="font-weight: 600;">Form Title</label></th>
                                <td><input type="text" id="form_title" name="form_title" value="<?php echo esc_attr( $current['title'] ); ?>" class="regular-text" required style="border-radius: 6px; border-color: #cbd5e1;"></td>
                            </tr>
                            <tr>
                                <th><label for="form_recipient" style="font-weight: 600;">Recipient Email</label></th>
                                <td><input type="email" id="form_recipient" name="form_recipient" value="<?php echo esc_attr( $current['recipient'] ); ?>" class="regular-text" required style="border-radius: 6px; border-color: #cbd5e1;"></td>
                            </tr>
                            <tr>
                                <th><label style="font-weight: 600;">Drag & Drop Fields Organizer</label></th>
                                <td>
                                    <p class="description" style="margin-bottom: 10px;">Drag rows up or down to reorder fields on your frontend form layout.</p>
                                    <ul id="snipforms-sortable-fields">
                                        <?php foreach( $sorted_fields as $f_key => $f_label ) : 
                                            $is_active = in_array( $f_key, $current['fields'] );
                                            $is_locked = ( $f_key === 'name' || $f_key === 'email' || $f_key === 'message' );
                                        ?>
                                            <li class="snipforms-field-item">
                                                <span class="dashicons dashicons-menu handle"></span>
                                                <label style="cursor: pointer; width: 100%; display: flex; align-items: center; font-weight: 500; color: #334155;">
                                                    <input type="checkbox" name="form_fields[]" value="<?php echo esc_attr( $f_key ); ?>" <?php checked( true, $is_active ); ?> <?php echo $is_locked ? 'onclick="return false;" checked' : ''; ?> style="margin-right: 10px; width: 16px; height: 16px;">
                                                    <?php echo esc_html( $f_label ); ?> <?php echo $is_locked ? '<span style="color:#ef4444; margin-left: 6px; font-size: 12px;">(Required)</span>' : ''; ?>
                                                </label>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            </tr>
                            <tr>
                                <th><label for="form_button_text" style="font-weight: 600;">Submit Button Text (Rename)</label></th>
                                <td><input type="text" id="form_button_text" name="form_button_text" value="<?php echo esc_attr( $current['button_text'] ); ?>" class="regular-text" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                            </tr>
                            <tr>
                                <th><label style="font-weight: 600;">Button Background Color</label></th>
                                <td><input type="text" name="form_button_bg" value="<?php echo esc_attr( $current['button_bg'] ); ?>" class="snipforms-color-picker"></td>
                            </tr>
                            <tr>
                                <th><label style="font-weight: 600;">Button Text Color</label></th>
                                <td><input type="text" name="form_button_text_color" value="<?php echo esc_attr( $current['button_text_color'] ); ?>" class="snipforms-color-picker"></td>
                            </tr>
                            <tr>
                                <th><label style="font-weight: 600;">Button Hover Background Color</label></th>
                                <td><input type="text" name="form_button_hover_bg" value="<?php echo esc_attr( $current['button_hover_bg'] ); ?>" class="snipforms-color-picker"></td>
                            </tr>
                            <tr>
                                <th><label for="form_success_msg" style="font-weight: 600;">Success Notification Message</label></th>
                                <td><input type="text" id="form_success_msg" name="form_success_msg" value="<?php echo esc_attr( $current['success_msg'] ); ?>" class="regular-text" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                            </tr>
                        </table>
                        <?php submit_button( 'Save Form Configuration', 'primary', 'submit', true, [ 'style' => 'background: #10b981; border-color: #10b981; border-radius: 6px; padding: 6px 20px; font-weight: 600;' ] ); ?>
                    </form>
                </div>
                <script>
                jQuery(document).ready(function($) {
                    $('#snipforms-sortable-fields').sortable({ handle: '.handle' });
                    $('.snipforms-color-picker').wpColorPicker();
                });
                </script>
            <?php endif; ?>
            <?php $this->render_admin_footer(); ?>
        </div>
        <?php
    }

    public function smtp_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap snipforms-admin-wrap">
            <?php $this->render_admin_header( 'smtp' ); ?>
            <?php if ( isset( $_GET['saved'] ) ) : ?>
                <div class="notice notice-success is-dismissible" style="border-left-color: #10b981;"><p>SMTP Settings saved successfully.</p></div>
            <?php endif; ?>
            <div class="snipforms-content-card">
                <h2 style="margin-top:0; font-size: 18px; color: #1e293b;">SMTP Configuration Panel</h2>
                <form method="POST" action="<?php echo admin_url( 'admin.php?page=snipforms-smtp' ); ?>">
                    <?php wp_nonce_field( 'snipforms_smtp_nonce', 'snipforms_smtp_security' ); ?>
                    <input type="hidden" name="snipforms_save_smtp" value="1">
                    
                    <table class="form-table">
                        <tr>
                            <th style="width: 240px;"><label style="font-weight: 600;">Enable Custom SMTP</label></th>
                            <td><label><input type="checkbox" name="smtp_enabled" value="1" <?php checked( 1, get_option( 'snipforms_smtp_enabled', 0 ) ); ?> style="width: 16px; height: 16px; margin-right: 8px;"> Route outgoing form emails through an external SMTP provider</label></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">SMTP Host</label></th>
                            <td><input type="text" name="smtp_host" value="<?php echo esc_attr( get_option( 'snipforms_smtp_host' ) ); ?>" class="regular-text" placeholder="smtp.mailgun.org / smtp.gmail.com" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">SMTP Port</label></th>
                            <td><input type="number" name="smtp_port" value="<?php echo esc_attr( get_option( 'snipforms_smtp_port', 587 ) ); ?>" class="small-text" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">Encryption Type</label></th>
                            <td>
                                <select name="smtp_secure" style="border-radius: 6px; border-color: #cbd5e1; padding: 4px 10px;">
                                    <option value="tls" <?php selected( 'tls', get_option( 'snipforms_smtp_secure' ) ); ?>>TLS</option>
                                    <option value="ssl" <?php selected( 'ssl', get_option( 'snipforms_smtp_secure' ) ); ?>>SSL</option>
                                    <option value="none" <?php selected( 'none', get_option( 'snipforms_smtp_secure' ) ); ?>>None</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">Authentication</label></th>
                            <td><label><input type="checkbox" name="smtp_auth" value="1" <?php checked( 1, get_option( 'snipforms_smtp_auth', 1 ) ); ?> style="width: 16px; height: 16px; margin-right: 8px;"> Server requires authentication</label></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">SMTP Username</label></th>
                            <td><input type="text" name="smtp_user" value="<?php echo esc_attr( get_option( 'snipforms_smtp_user' ) ); ?>" class="regular-text" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">SMTP Password</label></th>
                            <td><input type="password" name="smtp_pass" value="<?php echo esc_attr( get_option( 'snipforms_smtp_pass' ) ); ?>" class="regular-text" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">From Email Address</label></th>
                            <td><input type="email" name="smtp_from" value="<?php echo esc_attr( get_option( 'snipforms_smtp_from' ) ); ?>" class="regular-text" placeholder="noreply@yoursite.com" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                        </tr>
                        <tr>
                            <th><label style="font-weight: 600;">From Name</label></th>
                            <td><input type="text" name="smtp_from_name" value="<?php echo esc_attr( get_option( 'snipforms_smtp_from_name' ) ); ?>" class="regular-text" placeholder="Your Brand Name" style="border-radius: 6px; border-color: #cbd5e1;"></td>
                        </tr>
                    </table>
                    <?php submit_button( 'Save SMTP Settings', 'primary', 'submit', true, [ 'style' => 'background: #10b981; border-color: #10b981; border-radius: 6px; padding: 6px 20px; font-weight: 600;' ] ); ?>
                </form>
            </div>
            <?php $this->render_admin_footer(); ?>
        </div>
        <?php
    }

    public function test_email_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap snipforms-admin-wrap">
            <?php $this->render_admin_header( 'test' ); ?>
            <div class="snipforms-content-card">
                <h2 style="margin-top:0; font-size: 18px; color: #1e293b;">Test Email Delivery</h2>
                <p style="color: #475569;">Send a live test email to verify that your WordPress mail delivery and custom SMTP server configuration are operating perfectly.</p>
                <div id="snipforms-test-response" style="margin-bottom: 20px; display:none; padding: 14px; border-radius: 6px; font-weight: 500;"></div>
                <form id="snipforms-test-form">
                    <?php wp_nonce_field( 'snipforms_test_nonce', 'snipforms_test_security' ); ?>
                    <table class="form-table">
                        <tr>
                            <th style="width: 240px;"><label for="test_recipient" style="font-weight: 600;">Recipient Email Address</label></th>
                            <td>
                                <input type="email" id="test_recipient" name="test_recipient" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" class="regular-text" required style="border-radius: 6px; border-color: #cbd5e1;" />
                            </td>
                        </tr>
                    </table>
                    <?php submit_button( 'Send Test Email', 'primary', 'submit_test', true, [ 'id' => 'snipforms-test-btn', 'style' => 'background: #10b981; border-color: #10b981; border-radius: 6px; padding: 6px 20px; font-weight: 600;' ] ); ?>
                </form>
            </div>
            <?php $this->render_admin_footer(); ?>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const testForm = document.getElementById('snipforms-test-form');
            if(!testForm) return;
            const respBox = document.getElementById('snipforms-test-response');
            const testBtn = document.getElementById('snipforms-test-btn');

            testForm.addEventListener('submit', function(e) {
                e.preventDefault();
                respBox.style.display = 'none';
                testBtn.disabled = true;
                testBtn.value = 'Sending...';

                const formData = new FormData(testForm);
                formData.append('action', 'snipforms_test_email');

                fetch(ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    testBtn.disabled = false;
                    testBtn.value = 'Send Test Email';
                    respBox.style.display = 'block';
                    if(res.success) {
                        respBox.style.background = '#ecfdf5';
                        respBox.style.color = '#065f46';
                        respBox.style.border = '1px solid #a7f3d0';
                        respBox.textContent = res.data.message;
                    } else {
                        respBox.style.background = '#fef2f2';
                        respBox.style.color = '#991b1b';
                        respBox.style.border = '1px solid #fecaca';
                        respBox.textContent = res.data.message || 'Test email failed.';
                    }
                })
                .catch(() => {
                    testBtn.disabled = false;
                    testBtn.value = 'Send Test Email';
                    respBox.style.display = 'block';
                    respBox.style.background = '#fef2f2';
                    respBox.style.color = '#991b1b';
                    respBox.textContent = 'Network or server error.';
                });
            });
        });
        </script>
        <?php
    }

    public function logs_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $logs = get_option( 'snipforms_logs', [] );
        $clear_url = wp_nonce_url( admin_url( 'admin.php?page=snipforms-logs&action=clear_logs' ), 'snipforms_clear_logs_nonce' );
        ?>
        <div class="wrap snipforms-admin-wrap">
            <?php $this->render_admin_header( 'logs' ); ?>
            
            <div class="snipforms-content-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h2 style="margin:0; font-size: 18px; color: #1e293b;">Submission & Delivery Logs</h2>
                    <?php if ( ! empty( $logs ) ) : ?>
                        <a href="<?php echo esc_url( $clear_url ); ?>" onclick="return confirm('Are you sure you want to clear all logs?');" style="background: #ef4444; color: #fff; text-decoration: none; padding: 6px 14px; border-radius: 6px; font-weight: 600; font-size: 13px;">Clear All Logs</a>
                    <?php endif; ?>
                </div>

                <?php if ( isset( $_GET['cleared'] ) ) : ?>
                    <div class="notice notice-success is-dismissible" style="border-left-color: #10b981;"><p>All logs cleared successfully.</p></div>
                <?php endif; ?>

                <p style="color: #475569;">Monitor the status of every form submission and check whether email delivery was successful or failed.</p>
                <table class="wp-list-table widefat fixed striped" style="border: none; margin-top: 15px;">
                    <thead>
                        <tr>
                            <th style="width: 160px; font-weight: 600; color: #475569;">Timestamp</th>
                            <th style="font-weight: 600; color: #475569;">Form Title</th>
                            <th style="font-weight: 600; color: #475569;">Submitter Name</th>
                            <th style="font-weight: 600; color: #475569;">Submitter Email</th>
                            <th style="width: 120px; font-weight: 600; color: #475569;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $logs ) ) : ?>
                            <tr><td colspan="5" style="text-align: center; padding: 30px; color: #64748b;">No submission logs recorded yet.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $logs as $log ) : ?>
                                <tr>
                                    <td style="padding: 12px 10px; color: #475569;"><?php echo esc_html( $log['time'] ); ?></td>
                                    <td style="padding: 12px 10px; font-weight: 500; color: #1e293b;"><?php echo esc_html( $log['title'] ); ?></td>
                                    <td style="padding: 12px 10px; color: #334155;"><?php echo esc_html( $log['name'] ); ?></td>
                                    <td style="padding: 12px 10px; color: #334155;"><?php echo esc_html( $log['email'] ); ?></td>
                                    <td style="padding: 12px 10px;">
                                        <?php if ( $log['status'] === 'Success' ) : ?>
                                            <span class="snipforms-badge-success">Delivered</span>
                                        <?php else : ?>
                                            <span class="snipforms-badge-failed" title="<?php echo esc_attr( $log['error'] ); ?>">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php $this->render_admin_footer(); ?>
        </div>
        <?php
    }

    public function plugins_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap snipforms-admin-wrap">
            <?php $this->render_admin_header( 'plugins' ); ?>
            <div class="snipforms-content-card">
                <h2 style="margin-top:0; font-size: 18px; color: #1e293b;">More Plugins by Sahil Dadwal</h2>
                <p style="color: #475569;">Explore our other ultra-lightweight, high-performance developer tools built for WordPress and WooCommerce.</p>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 25px;">
                    <div style="border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; background: #f8fafc;">
                        <h3 style="margin-top:0; color: #0f172a; font-size: 16px;">⚡ SnipHub Code Snippet Manager</h3>
                        <p style="color: #475569; font-size: 14px;">Lightweight file-based code snippet manager with live syntax protection, zero database overhead, and instant crash recovery.</p>
                        <a href="https://sahildadwal.com" target="_blank" class="button button-secondary">Learn More</a>
                    </div>
                </div>
            </div>
            <?php $this->render_admin_footer(); ?>
        </div>
        <?php
    }

    public function handle_test_email() {
        check_ajax_referer( 'snipforms_test_nonce', 'snipforms_test_security' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized action.' ] );
        }

        $to = sanitize_email( $_POST['test_recipient'] ?? get_option( 'admin_email' ) );
        if ( ! is_email( $to ) ) {
            wp_send_json_error( [ 'message' => 'Invalid email address.' ] );
        }

        $subject = 'SnipForms SMTP Test Email';
        $message = 'Hello! This is a test email sent successfully from your SnipForms SMTP setup on ' . home_url();
        $sent = wp_mail( $to, $subject, $message );

        if ( $sent ) {
            $this->log_submission( 'SMTP Test Email', 'Administrator', $to, 'Success' );
            wp_send_json_success( [ 'message' => 'Test email successfully sent to ' . $to . '! Check your inbox.' ] );
        } else {
            $this->log_submission( 'SMTP Test Email', 'Administrator', $to, 'Failed', 'wp_mail returned false' );
            wp_send_json_error( [ 'message' => 'Failed to send test email. Please check your SMTP settings and server mail logs.' ] );
        }
    }

    public function configure_smtp( $phpmailer ) {
        if ( ! get_option( 'snipforms_smtp_enabled' ) ) {
            return;
        }
        $phpmailer->isSMTP();
        $phpmailer->Host       = get_option( 'snipforms_smtp_host' );
        $phpmailer->Port       = intval( get_option( 'snipforms_smtp_port', 587 ) );
        $phpmailer->SMTPAuth   = (bool) get_option( 'snipforms_smtp_auth', true );
        $phpmailer->Username   = get_option( 'snipforms_smtp_user' );
        $phpmailer->Password   = get_option( 'snipforms_smtp_pass' );
        $secure = get_option( 'snipforms_smtp_secure', 'tls' );
        if ( 'none' !== $secure ) {
            $phpmailer->SMTPSecure = $secure;
        }
        $from_email = get_option( 'snipforms_smtp_from' );
        if ( ! empty( $from_email ) ) {
            $phpmailer->From = $from_email;
        }
        $from_name = get_option( 'snipforms_smtp_from_name' );
        if ( ! empty( $from_name ) ) {
            $phpmailer->FromName = $from_name;
        }
    }

    public function register_block() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }
        register_block_type( 'snipforms/contact-form', [
            'render_callback' => [ $this, 'render_shortcode' ]
        ] );
    }

    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( [ 'id' => '' ], $atts, 'snipforms' );
        $forms = $this->get_forms();
        
        if ( empty( $atts['id'] ) || ! isset( $forms[$atts['id']] ) ) {
            if ( ! empty( $forms ) ) {
                $form = reset( $forms );
            } else {
                return '<p style="color:red;">SnipForms Error: Please configure a form in the SnipForms Dashboard.</p>';
            }
        } else {
            $form = $forms[$atts['id']];
        }

        $token = time();
        $fields = $form['fields'] ?? [ 'name', 'email', 'phone', 'message' ];
        
        $btn_bg = $form['button_bg'] ?? '#2563eb';
        $btn_text_color = $form['button_text_color'] ?? '#ffffff';
        $btn_hover_bg = $form['button_hover_bg'] ?? '#1d4ed8';

        $countries = [
            ['IN', '🇮🇳', '+91', 'India'],
            ['US', '🇺🇸', '+1', 'United States'],
            ['GB', '🇬🇧', '+44', 'United Kingdom'],
            ['CA', '🇨🇦', '+1', 'Canada'],
            ['AU', '🇦🇺', '+61', 'Australia'],
            ['AE', '🇦🇪', '+971', 'UAE'],
            ['DE', '🇩🇪', '+49', 'Germany'],
            ['FR', '🇫🇷', '+33', 'France'],
            ['JP', '🇯🇵', '+81', 'Japan'],
            ['CN', '🇨🇳', '+86', 'China'],
            ['IT', '🇮🇹', '+39', 'Italy'],
            ['ES', '🇪🇸', '+34', 'Spain'],
            ['BR', '🇧🇷', '+55', 'Brazil'],
            ['SG', '🇸🇬', '+65', 'Singapore'],
            ['SA', '🇸🇦', '+966', 'Saudi Arabia'],
            ['PK', '🇵🇰', '+92', 'Pakistan'],
            ['BD', '🇧🇩', '+880', 'Bangladesh'],
            ['LK', '🇱🇰', '+94', 'Sri Lanka'],
            ['NP', '🇳🇵', '+977', 'Nepal'],
            ['ZA', '🇿🇦', '+27', 'South Africa']
        ];

        ob_start();
        ?>
        <style>
            .snipforms-container { 
                max-width: 100%; 
                margin: 0 auto; 
                font-family: inherit; 
                box-sizing: border-box; 
            }
            .snipforms-container * { 
                box-sizing: border-box; 
            }
            .snipforms-form .snipforms-field-group { 
                margin-bottom: 22px; 
            }
            .snipforms-form label { 
                display: block; 
                margin-bottom: 8px; 
                font-weight: 600; 
                font-size: 14px; 
                color: inherit;
            }
            .snipforms-form label .required { 
                color: #ef4444; 
            }
            .snipforms-form input[type="text"], 
            .snipforms-form input[type="email"], 
            .snipforms-form input[type="tel"], 
            .snipforms-form input[type="url"], 
            .snipforms-form textarea, 
            .snipforms-form select {
                width: 100%; 
                min-height: 48px;
                padding: 12px 16px; 
                border: 1px solid #cbd5e1; 
                border-radius: 8px; 
                font-size: 15px; 
                background: #ffffff; 
                color: #1e293b; 
                line-height: 1.5;
                transition: border-color 0.2s, box-shadow 0.2s;
            }
            .snipforms-form textarea {
                min-height: 120px;
                resize: vertical;
            }
            .snipforms-form input:focus,
            .snipforms-form textarea:focus,
            .snipforms-form select:focus {
                border-color: <?php echo esc_attr( $btn_bg ); ?>;
                outline: none;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            }

            .snipforms-phone-wrapper { 
                display: flex; 
                gap: 10px; 
                width: 100%; 
            }
            .snipforms-country-select { 
                width: 145px !important; 
                flex-shrink: 0; 
                cursor: pointer;
                background-color: #f8fafc;
            }
            .snipforms-phone-input { 
                flex-grow: 1; 
                min-width: 0; 
            }

            .snipforms-submit-btn-<?php echo esc_attr( $form['id'] ); ?> {
                display: block; 
                width: 100%; 
                min-height: 50px;
                background-color: <?php echo esc_attr( $btn_bg ); ?>;
                color: <?php echo esc_attr( $btn_text_color ); ?>; 
                border: none; 
                padding: 14px 24px; 
                font-size: 16px; 
                font-weight: 600; 
                border-radius: 8px; 
                cursor: pointer; 
                text-align: center;
                transition: background-color 0.2s ease, transform 0.1s ease;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            }
            .snipforms-submit-btn-<?php echo esc_attr( $form['id'] ); ?>:hover {
                background-color: <?php echo esc_attr( $btn_hover_bg ); ?>;
            }
            .snipforms-submit-btn-<?php echo esc_attr( $form['id'] ); ?>:active {
                transform: scale(0.99);
            }
            .snipforms-submit-btn-<?php echo esc_attr( $form['id'] ); ?>:disabled {
                opacity: 0.7;
                cursor: not-allowed;
            }

            .snipforms-response { 
                padding: 14px 18px; 
                margin-bottom: 22px; 
                border-radius: 8px; 
                font-size: 14px; 
                display: none; 
            }
            .snipforms-response.snipforms-success { 
                display: block; 
                background: #ecfdf5; 
                color: #065f46; 
                border: 1px solid #a7f3d0; 
            }
            .snipforms-response.snipforms-error { 
                display: block; 
                background: #fef2f2; 
                color: #991b1b; 
                border: 1px solid #fecaca; 
            }
        </style>

        <div class="snipforms-container">
            <form id="snipforms-form-<?php echo esc_attr( $form['id'] ); ?>" class="snipforms-form" method="post">
                <div class="snipforms-response" aria-live="polite"></div>
                
                <div class="snipforms-hp" style="display:none !important;" aria-hidden="true">
                    <input type="text" name="snipforms_website_trap" value="" autocomplete="off" tabindex="-1" />
                    <input type="hidden" name="snipforms_time_token" value="<?php echo esc_attr( $token ); ?>" />
                    <input type="hidden" name="snipforms_form_id" value="<?php echo esc_attr( $form['id'] ); ?>" />
                </div>
                
                <?php wp_nonce_field( 'snipforms_nonce', 'snipforms_security' ); ?>

                <?php foreach( $fields as $field ) : 
                    switch( $field ) :
                        case 'name':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Your Name <span class="required">*</span></label>
                                <input type="text" name="snipforms_name" placeholder="John Doe" required />
                            </div>
                            <?php
                            break;
                        case 'email':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Email Address <span class="required">*</span></label>
                                <input type="email" name="snipforms_email" placeholder="john@example.com" required />
                            </div>
                            <?php
                            break;
                        case 'subject':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Subject</label>
                                <input type="text" name="snipforms_subject" placeholder="Inquiry Subject" />
                            </div>
                            <?php
                            break;
                        case 'phone':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Phone Number</label>
                                <div class="snipforms-phone-wrapper">
                                    <select name="snipforms_country_code" class="snipforms-country-select">
                                        <?php foreach( $countries as $c ) : ?>
                                            <option value="<?php echo esc_attr( $c[2] ); ?>" <?php selected( $c[0], 'IN' ); ?>><?php echo esc_html( $c[1] . ' ' . $c[2] ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="tel" name="snipforms_phone" class="snipforms-phone-input" placeholder="8360646120" />
                                </div>
                            </div>
                            <?php
                            break;
                        case 'company':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Company Name</label>
                                <input type="text" name="snipforms_company" placeholder="Company Ltd." />
                            </div>
                            <?php
                            break;
                        case 'website':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Website URL</label>
                                <input type="url" name="snipforms_website" placeholder="https://example.com" />
                            </div>
                            <?php
                            break;
                        case 'address':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Address</label>
                                <input type="text" name="snipforms_address" placeholder="Street, City" />
                            </div>
                            <?php
                            break;
                        case 'message':
                            ?>
                            <div class="snipforms-field-group">
                                <label>Your Message <span class="required">*</span></label>
                                <textarea name="snipforms_message" rows="5" placeholder="How can we help you?" required></textarea>
                            </div>
                            <?php
                            break;
                    endswitch;
                endforeach; ?>

                <div class="snipforms-submit-group">
                    <button type="submit" class="snipforms-submit-btn-<?php echo esc_attr( $form['id'] ); ?>">
                        <span class="btn-text"><?php echo esc_html( $form['button_text'] ); ?></span>
                        <span class="btn-spinner" style="display:none;">Sending...</span>
                    </button>
                </div>
            </form>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('snipforms-form-<?php echo esc_attr( $form['id'] ); ?>');
            if (!form) return;
            const responseBox = form.querySelector('.snipforms-response');
            const submitBtn = form.querySelector('.snipforms-submit-btn-<?php echo esc_attr( $form['id'] ); ?>');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnSpinner = submitBtn.querySelector('.btn-spinner');

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                responseBox.className = 'snipforms-response';
                responseBox.textContent = '';
                submitBtn.disabled = true;
                btnText.style.display = 'none';
                btnSpinner.style.display = 'inline-block';

                const formData = new FormData(form);
                formData.append('action', 'snipforms_submit');

                fetch('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(result => {
                    submitBtn.disabled = false;
                    btnText.style.display = 'inline-block';
                    btnSpinner.style.display = 'none';
                    if (result.success) {
                        responseBox.classList.add('snipforms-success');
                        responseBox.textContent = result.data.message;
                        form.reset();
                    } else {
                        responseBox.classList.add('snipforms-error');
                        responseBox.textContent = result.data.message || 'An error occurred.';
                    }
                })
                .catch(() => {
                    submitBtn.disabled = false;
                    btnText.style.display = 'inline-block';
                    btnSpinner.style.display = 'none';
                    responseBox.classList.add('snipforms-error');
                    responseBox.textContent = 'Connection error. Please try again.';
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }

    public function handle_submission() {
        if ( ! isset( $_POST['snipforms_security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipforms_security'] ) ), 'snipforms_nonce' ) ) {
            wp_send_json_error( [ 'message' => 'Security check failed. Please refresh and try again.' ] );
        }

        if ( ! empty( $_POST['snipforms_website_trap'] ) ) {
            wp_send_json_error( [ 'message' => 'Spam detected.' ] );
        }

        $time_token = isset( $_POST['snipforms_time_token'] ) ? intval( $_POST['snipforms_time_token'] ) : 0;
        if ( ! $time_token || ( time() - $time_token < 3 ) ) {
            wp_send_json_error( [ 'message' => 'Submission too fast. Please take your time.' ] );
        }

        $form_id = sanitize_text_field( $_POST['snipforms_form_id'] ?? '' );
        $forms = $this->get_forms();
        $form = $forms[$form_id] ?? reset( $forms );
        $form_title = $form['title'] ?? 'Contact Form';
        $recipient = $form['recipient'] ?? get_option( 'admin_email' );
        $success_msg = $form['success_msg'] ?? 'Thank you! Your message has been sent successfully.';

        $name    = sanitize_text_field( wp_unslash( $_POST['snipforms_name'] ?? '' ) );
        $email   = sanitize_email( wp_unslash( $_POST['snipforms_email'] ?? '' ) );
        $message = sanitize_textarea_field( wp_unslash( $_POST['snipforms_message'] ?? '' ) );

        if ( empty( $name ) || empty( $email ) || empty( $message ) || ! is_email( $email ) ) {
            $this->log_submission( $form_title, $name ?: 'Unknown', $email ?: 'Unknown', 'Failed', 'Missing or invalid required fields' );
            wp_send_json_error( [ 'message' => 'Please fill in all required fields with valid information.' ] );
        }

        $subject_field = sanitize_text_field( wp_unslash( $_POST['snipforms_subject'] ?? '' ) );
        $email_subject = ! empty( $subject_field ) ? $subject_field : 'New Submission: ' . $form_title;

        $body = "New message received from form: " . $form_title . "\n\n";
        $body .= "Name: {$name}\n";
        $body .= "Email: {$email}\n";

        if ( ! empty( $subject_field ) ) {
            $body .= "Subject: {$subject_field}\n";
        }
        if ( ! empty( $_POST['snipforms_phone'] ) ) {
            $country_code = sanitize_text_field( wp_unslash( $_POST['snipforms_country_code'] ?? '+91' ) );
            $phone_num = sanitize_text_field( wp_unslash( $_POST['snipforms_phone'] ) );
            $body .= "Phone: {$country_code} {$phone_num}\n";
        }
        if ( ! empty( $_POST['snipforms_company'] ) ) {
            $body .= "Company: " . sanitize_text_field( wp_unslash( $_POST['snipforms_company'] ) ) . "\n";
        }
        if ( ! empty( $_POST['snipforms_website'] ) ) {
            $body .= "Website: " . esc_url_raw( wp_unslash( $_POST['snipforms_website'] ) ) . "\n";
        }
        if ( ! empty( $_POST['snipforms_address'] ) ) {
            $body .= "Address: " . sanitize_text_field( wp_unslash( $_POST['snipforms_address'] ) ) . "\n";
        }

        $body .= "\nMessage:\n{$message}\n";

        $headers = [ 'Content-Type: text/plain; charset=UTF-8', "Reply-To: {$name} <{$email}>" ];
        $sent = wp_mail( $recipient, $email_subject, $body, $headers );

        if ( $sent ) {
            $this->log_submission( $form_title, $name, $email, 'Success' );
            wp_send_json_success( [ 'message' => $success_msg ] );
        } else {
            $this->log_submission( $form_title, $name, $email, 'Failed', 'wp_mail transmission failed' );
            wp_send_json_error( [ 'message' => 'Failed to send message. Please verify your SMTP configuration.' ] );
        }
    }
}

SnipForms::instance();