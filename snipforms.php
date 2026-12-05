<?php
/**
 * Plugin Name: SnipForms
 * Plugin URI: https://sahildadwal.com
 * Description: A lightweight WordPress form builder with secure AJAX submissions, email notifications, SMTP settings and submission logs.
 * Version: 1.0.0
 * Author: Sahil Dadwal
 * Author URI: https://sahildadwal.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: snipforms
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'SNIPFORMS_VERSION', '1.0.0' );
define( 'SNIPFORMS_FILE', __FILE__ );
define( 'SNIPFORMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SNIPFORMS_URL', plugin_dir_url( __FILE__ ) );

final class SnipForms {

    private static $instance = null;

    const FORMS_OPTION = 'snipforms_forms_registry';
    const LOGS_OPTION  = 'snipforms_logs';

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend_assets' ) );

        add_action( 'admin_init', array( $this, 'handle_admin_actions' ) );

        add_shortcode( 'snipforms', array( $this, 'render_form' ) );

        add_action( 'wp_ajax_snipforms_submit', array( $this, 'handle_submission' ) );
        add_action( 'wp_ajax_nopriv_snipforms_submit', array( $this, 'handle_submission' ) );

        add_action( 'wp_ajax_snipforms_test_email', array( $this, 'handle_test_email' ) );

        add_action( 'phpmailer_init', array( $this, 'configure_smtp' ) );

        add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
        add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
    }

    /* ---------------------------------------
     * DATA
     * ------------------------------------ */

    private function get_forms() {
        $forms = get_option( self::FORMS_OPTION, array() );

        return is_array( $forms ) ? $forms : array();
    }

    private function get_logs() {
        $logs = get_option( self::LOGS_OPTION, array() );

        return is_array( $logs ) ? $logs : array();
    }

    private function save_logs( $logs ) {
        update_option( self::LOGS_OPTION, array_slice( $logs, 0, 100 ) );
    }

    private function add_log( $form_title, $name, $email, $status, $message = '' ) {
        $logs = $this->get_logs();

        array_unshift(
            $logs,
            array(
                'time'   => current_time( 'mysql' ),
                'title'  => sanitize_text_field( $form_title ),
                'name'   => sanitize_text_field( $name ),
                'email'  => sanitize_email( $email ),
                'status' => sanitize_key( $status ),
                'error'  => sanitize_text_field( $message ),
            )
        );

        $this->save_logs( $logs );
    }

    private function get_form_fields() {
        return array(
            'name'    => __( 'Name', 'snipforms' ),
            'email'   => __( 'Email', 'snipforms' ),
            'subject' => __( 'Subject', 'snipforms' ),
            'phone'   => __( 'Phone', 'snipforms' ),
            'company' => __( 'Company', 'snipforms' ),
            'website' => __( 'Website', 'snipforms' ),
            'address' => __( 'Address', 'snipforms' ),
            'message' => __( 'Message', 'snipforms' ),
        );
    }

    /* ---------------------------------------
     * ADMIN MENU
     * ------------------------------------ */

    public function admin_menu() {
        add_menu_page(
            __( 'SnipForms', 'snipforms' ),
            __( 'SnipForms', 'snipforms' ),
            'manage_options',
            'snipforms',
            array( $this, 'dashboard_page' ),
            'dashicons-feedback',
            30
        );

        add_submenu_page(
            'snipforms',
            __( 'All Forms', 'snipforms' ),
            __( 'All Forms', 'snipforms' ),
            'manage_options',
            'snipforms',
            array( $this, 'dashboard_page' )
        );

        add_submenu_page(
            'snipforms',
            __( 'SMTP Settings', 'snipforms' ),
            __( 'SMTP Settings', 'snipforms' ),
            'manage_options',
            'snipforms-smtp',
            array( $this, 'smtp_page' )
        );

        add_submenu_page(
            'snipforms',
            __( 'Test Email', 'snipforms' ),
            __( 'Test Email', 'snipforms' ),
            'manage_options',
            'snipforms-test',
            array( $this, 'test_page' )
        );

        add_submenu_page(
            'snipforms',
            __( 'Submission Logs', 'snipforms' ),
            __( 'Logs & Delivery', 'snipforms' ),
            'manage_options',
            'snipforms-logs',
            array( $this, 'logs_page' )
        );
    }

    public function admin_assets( $hook ) {
        if ( false === strpos( $hook, 'snipforms' ) ) {
            return;
        }

        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'wp-color-picker' );

        wp_enqueue_style(
            'snipforms-admin',
            SNIPFORMS_URL . 'assets/css/admin.css',
            array(),
            SNIPFORMS_VERSION
        );

        wp_enqueue_script( 'jquery-ui-sortable' );
        wp_enqueue_script( 'wp-color-picker' );

        wp_enqueue_script(
            'snipforms-admin',
            SNIPFORMS_URL . 'assets/js/admin.js',
            array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ),
            SNIPFORMS_VERSION,
            true
        );
    }

    public function register_frontend_assets() {
        wp_register_style(
            'snipforms-form',
            SNIPFORMS_URL . 'assets/css/form.css',
            array(),
            SNIPFORMS_VERSION
        );

        wp_register_script(
            'snipforms-form',
            SNIPFORMS_URL . 'assets/js/form.js',
            array(),
            SNIPFORMS_VERSION,
            true
        );

        wp_localize_script(
            'snipforms-form',
            'SnipFormsData',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'messages' => array(
                    'sending' => __( 'Sending...', 'snipforms' ),
                    'error'   => __( 'Something went wrong. Please try again.', 'snipforms' ),
                ),
            )
        );
    }

    /* ---------------------------------------
     * ADMIN HEADER
     * ------------------------------------ */

    private function admin_header( $active = 'forms' ) {
        $tabs = array(
            'forms' => array(
                'label' => __( 'All Forms', 'snipforms' ),
                'url'   => admin_url( 'admin.php?page=snipforms' ),
            ),
            'smtp' => array(
                'label' => __( 'SMTP Settings', 'snipforms' ),
                'url'   => admin_url( 'admin.php?page=snipforms-smtp' ),
            ),
            'test' => array(
                'label' => __( 'Test Email', 'snipforms' ),
                'url'   => admin_url( 'admin.php?page=snipforms-test' ),
            ),
            'logs' => array(
                'label' => __( 'Logs & Delivery', 'snipforms' ),
                'url'   => admin_url( 'admin.php?page=snipforms-logs' ),
            ),
        );
        ?>
        <div class="snipforms-admin-shell">
            <header class="snipforms-header">
                <a class="snipforms-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=snipforms' ) ); ?>">
                    <span class="snipforms-brand-icon">
                        <span class="dashicons dashicons-feedback"></span>
                    </span>
                    <span>
                        <strong>SnipForms</strong>
                        <small><?php esc_html_e( 'FORM BUILDER', 'snipforms' ); ?></small>
                    </span>
                </a>

                <nav class="snipforms-navigation" aria-label="<?php esc_attr_e( 'SnipForms navigation', 'snipforms' ); ?>">
                    <?php foreach ( $tabs as $key => $tab ) : ?>
                        <a class="<?php echo esc_attr( $active === $key ? 'active' : '' ); ?>"
                           href="<?php echo esc_url( $tab['url'] ); ?>">
                            <?php echo esc_html( $tab['label'] ); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </header>
        <?php
    }

    private function admin_footer() {
        ?>
            <footer class="snipforms-footer">
                <strong>SnipForms</strong>
                <span><?php echo esc_html( 'Version ' . SNIPFORMS_VERSION ); ?></span>
            </footer>
        </div>
        <?php
    }

    /* ---------------------------------------
     * ADMIN ACTIONS
     * ------------------------------------ */

    public function handle_admin_actions() {
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_POST['snipforms_save_form'] ) ) {
            check_admin_referer( 'snipforms_save_form_action', 'snipforms_nonce' );

            $forms = $this->get_forms();

            $form_id = isset( $_POST['form_id'] )
                ? sanitize_text_field( wp_unslash( $_POST['form_id'] ) )
                : '';

            if ( empty( $form_id ) ) {
                $form_id = 'form_' . wp_generate_uuid4();
            }

            $allowed_fields = array_keys( $this->get_form_fields() );

            $submitted_fields = isset( $_POST['form_fields'] )
                ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['form_fields'] ) )
                : array();

            $fields = array_values( array_unique( array_intersect( $allowed_fields, $submitted_fields ) ) );

            foreach ( array( 'name', 'email', 'message' ) as $required_field ) {
                if ( ! in_array( $required_field, $fields, true ) ) {
                    $fields[] = $required_field;
                }
            }

            $recipient = isset( $_POST['form_recipient'] )
                ? sanitize_email( wp_unslash( $_POST['form_recipient'] ) )
                : get_option( 'admin_email' );

            if ( ! is_email( $recipient ) ) {
                $recipient = get_option( 'admin_email' );
            }

            $forms[ $form_id ] = array(
                'id'                => $form_id,
                'title'             => isset( $_POST['form_title'] ) ? sanitize_text_field( wp_unslash( $_POST['form_title'] ) ) : __( 'Untitled Form', 'snipforms' ),
                'recipient'         => $recipient,
                'fields'            => $fields,
                'button_text'       => isset( $_POST['form_button_text'] ) ? sanitize_text_field( wp_unslash( $_POST['form_button_text'] ) ) : __( 'Send Message', 'snipforms' ),
                'button_bg'         => $this->sanitize_color( wp_unslash( $_POST['form_button_bg'] ?? '#635bff' ), '#635bff' ),
                'button_text_color' => $this->sanitize_color( wp_unslash( $_POST['form_button_text_color'] ?? '#ffffff' ), '#ffffff' ),
                'button_hover_bg'   => $this->sanitize_color( wp_unslash( $_POST['form_button_hover_bg'] ?? '#5148e5' ), '#5148e5' ),
                'success_msg'       => isset( $_POST['form_success_msg'] ) ? sanitize_text_field( wp_unslash( $_POST['form_success_msg'] ) ) : __( 'Thank you! Your message has been sent.', 'snipforms' ),
            );

            update_option( self::FORMS_OPTION, $forms );

            wp_safe_redirect( admin_url( 'admin.php?page=snipforms&saved=1' ) );
            exit;
        }

        if ( isset( $_POST['snipforms_save_smtp'] ) ) {
            check_admin_referer( 'snipforms_save_smtp_action', 'snipforms_smtp_nonce' );

            update_option( 'snipforms_smtp_enabled', isset( $_POST['smtp_enabled'] ) ? 1 : 0 );
            update_option( 'snipforms_smtp_host', sanitize_text_field( wp_unslash( $_POST['smtp_host'] ?? '' ) ) );
            update_option( 'snipforms_smtp_port', absint( $_POST['smtp_port'] ?? 587 ) );

            $secure = sanitize_key( wp_unslash( $_POST['smtp_secure'] ?? 'tls' ) );

            if ( ! in_array( $secure, array( 'tls', 'ssl', 'none' ), true ) ) {
                $secure = 'tls';
            }

            update_option( 'snipforms_smtp_secure', $secure );
            update_option( 'snipforms_smtp_auth', isset( $_POST['smtp_auth'] ) ? 1 : 0 );
            update_option( 'snipforms_smtp_user', sanitize_text_field( wp_unslash( $_POST['smtp_user'] ?? '' ) ) );
            update_option( 'snipforms_smtp_from', sanitize_email( wp_unslash( $_POST['smtp_from'] ?? '' ) ) );
            update_option( 'snipforms_smtp_from_name', sanitize_text_field( wp_unslash( $_POST['smtp_from_name'] ?? '' ) ) );

            if ( ! empty( $_POST['smtp_pass'] ) ) {
                update_option( 'snipforms_smtp_pass', sanitize_text_field( wp_unslash( $_POST['smtp_pass'] ) ) );
            }

            wp_safe_redirect( admin_url( 'admin.php?page=snipforms-smtp&saved=1' ) );
            exit;
        }

        if ( isset( $_GET['action'], $_GET['form_id'] ) && 'delete' === $_GET['action'] ) {
            $form_id = sanitize_text_field( wp_unslash( $_GET['form_id'] ) );

            check_admin_referer( 'snipforms_delete_' . $form_id );

            $forms = $this->get_forms();
            unset( $forms[ $form_id ] );

            update_option( self::FORMS_OPTION, $forms );

            wp_safe_redirect( admin_url( 'admin.php?page=snipforms&deleted=1' ) );
            exit;
        }

        if ( isset( $_GET['action'] ) && 'clear_logs' === $_GET['action'] ) {
            check_admin_referer( 'snipforms_clear_logs' );

            delete_option( self::LOGS_OPTION );

            wp_safe_redirect( admin_url( 'admin.php?page=snipforms-logs&cleared=1' ) );
            exit;
        }
    }

    private function sanitize_color( $value, $fallback ) {
        if ( ! is_string( $value ) ) {
            return $fallback;
        }

        $color = sanitize_hex_color( $value );

        return $color ? $color : $fallback;
    }

    /**
     * Gets a sanitized query-string value used only for admin display.
     *
     * @param string $key     Query-string key.
     * @param string $default Default value.
     * @return string
     */
    private function get_admin_query_arg( $key, $default = '' ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query values only control admin display; no data is changed.
        if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
            return $default;
        }

        return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
    }

    /* ---------------------------------------
     * DASHBOARD
     * ------------------------------------ */

    public function dashboard_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $forms = $this->get_forms();
        $action = sanitize_key( $this->get_admin_query_arg( 'action', 'list' ) );

        $this->admin_header( 'forms' );

        if ( 'edit' === $action ) {
            $this->form_editor( $forms );
        } else {
            ?>
            <div class="snipforms-page-heading">
                <div>
                    <span class="snipforms-eyebrow"><?php esc_html_e( 'OVERVIEW', 'snipforms' ); ?></span>
                    <h1><?php esc_html_e( 'Your Forms', 'snipforms' ); ?></h1>
                    <p><?php esc_html_e( 'Create and manage your website forms.', 'snipforms' ); ?></p>
                </div>
                <a class="snipforms-button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=snipforms&action=edit' ) ); ?>">
                    + <?php esc_html_e( 'Create New Form', 'snipforms' ); ?>
                </a>
            </div>

            <?php if ( $this->get_admin_query_arg( 'saved' ) ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Form saved successfully.', 'snipforms' ); ?></p></div>
            <?php endif; ?>

            <?php if ( $this->get_admin_query_arg( 'deleted' ) ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Form deleted successfully.', 'snipforms' ); ?></p></div>
            <?php endif; ?>

            <div class="snipforms-stat-grid">
                <div class="snipforms-stat-card">
                    <span class="dashicons dashicons-feedback"></span>
                    <small><?php esc_html_e( 'Total Forms', 'snipforms' ); ?></small>
                    <strong><?php echo esc_html( count( $forms ) ); ?></strong>
                </div>
                <div class="snipforms-stat-card">
                    <span class="dashicons dashicons-email"></span>
                    <small><?php esc_html_e( 'Recent Submissions', 'snipforms' ); ?></small>
                    <strong><?php echo esc_html( count( $this->get_logs() ) ); ?></strong>
                </div>
                <div class="snipforms-stat-card">
                    <span class="dashicons dashicons-admin-site-alt3"></span>
                    <small><?php esc_html_e( 'SMTP Status', 'snipforms' ); ?></small>
                    <strong><?php echo get_option( 'snipforms_smtp_enabled' ) ? esc_html__( 'Enabled', 'snipforms' ) : esc_html__( 'Disabled', 'snipforms' ); ?></strong>
                </div>
            </div>

            <section class="snipforms-panel">
                <div class="snipforms-panel-heading">
                    <div>
                        <h2><?php esc_html_e( 'All Forms', 'snipforms' ); ?></h2>
                        <p><?php esc_html_e( 'Your saved forms and their shortcodes.', 'snipforms' ); ?></p>
                    </div>
                </div>

                <div class="snipforms-table-wrap">
                    <table class="snipforms-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Form Name', 'snipforms' ); ?></th>
                                <th><?php esc_html_e( 'Shortcode', 'snipforms' ); ?></th>
                                <th><?php esc_html_e( 'Recipient', 'snipforms' ); ?></th>
                                <th><?php esc_html_e( 'Actions', 'snipforms' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ( empty( $forms ) ) : ?>
                            <tr>
                                <td colspan="4" class="snipforms-empty">
                                    <strong><?php esc_html_e( 'No forms created yet.', 'snipforms' ); ?></strong>
                                    <p><?php esc_html_e( 'Create your first form to get started.', 'snipforms' ); ?></p>
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $forms as $form ) : ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html( $form['title'] ); ?></strong>
                                        <small><?php echo esc_html( $form['id'] ); ?></small>
                                    </td>
                                    <td><code>[snipforms id="<?php echo esc_attr( $form['id'] ); ?>"]</code></td>
                                    <td><?php echo esc_html( $form['recipient'] ); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=snipforms&action=edit&form_id=' . rawurlencode( $form['id'] ) ) ); ?>">
                                            <?php esc_html_e( 'Edit', 'snipforms' ); ?>
                                        </a>
                                        |
                                        <a class="snipforms-delete-link"
                                           href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipforms&action=delete&form_id=' . rawurlencode( $form['id'] ) ), 'snipforms_delete_' . $form['id'] ) ); ?>"
                                           onclick="return confirm('<?php echo esc_js( __( 'Delete this form?', 'snipforms' ) ); ?>');">
                                            <?php esc_html_e( 'Delete', 'snipforms' ); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php
        }

        $this->admin_footer();
    }

    /* ---------------------------------------
     * FORM EDITOR
     * ------------------------------------ */

    private function form_editor( $forms ) {
        $form_id = $this->get_admin_query_arg( 'form_id' );

        $current = isset( $forms[ $form_id ] ) ? $forms[ $form_id ] : array(
            'id'                => '',
            'title'             => __( 'Contact Form', 'snipforms' ),
            'recipient'         => get_option( 'admin_email' ),
            'fields'            => array( 'name', 'email', 'phone', 'message' ),
            'button_text'       => __( 'Send Message', 'snipforms' ),
            'button_bg'         => '#635bff',
            'button_text_color' => '#ffffff',
            'button_hover_bg'   => '#5148e5',
            'success_msg'       => __( 'Thank you! Your message has been sent.', 'snipforms' ),
        );

        $field_labels = $this->get_form_fields();
        ?>
        <div class="snipforms-page-heading">
            <div>
                <span class="snipforms-eyebrow"><?php esc_html_e( 'FORM BUILDER', 'snipforms' ); ?></span>
                <h1><?php echo $form_id ? esc_html__( 'Edit Form', 'snipforms' ) : esc_html__( 'Create New Form', 'snipforms' ); ?></h1>
            </div>
            <a class="snipforms-button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=snipforms' ) ); ?>">
                ← <?php esc_html_e( 'Back to Forms', 'snipforms' ); ?>
            </a>
        </div>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=snipforms' ) ); ?>">
            <?php wp_nonce_field( 'snipforms_save_form_action', 'snipforms_nonce' ); ?>
            <input type="hidden" name="snipforms_save_form" value="1">
            <input type="hidden" name="form_id" value="<?php echo esc_attr( $current['id'] ); ?>">

            <section class="snipforms-panel">
                <div class="snipforms-panel-heading">
                    <div>
                        <h2><?php esc_html_e( 'General Settings', 'snipforms' ); ?></h2>
                        <p><?php esc_html_e( 'Set your form name and notification recipient.', 'snipforms' ); ?></p>
                    </div>
                </div>

                <div class="snipforms-form-grid">
                    <label>
                        <?php esc_html_e( 'Form Title', 'snipforms' ); ?>
                        <input type="text" name="form_title" value="<?php echo esc_attr( $current['title'] ); ?>" required>
                    </label>
                    <label>
                        <?php esc_html_e( 'Recipient Email', 'snipforms' ); ?>
                        <input type="email" name="form_recipient" value="<?php echo esc_attr( $current['recipient'] ); ?>" required>
                    </label>
                </div>
            </section>

            <section class="snipforms-panel">
                <div class="snipforms-panel-heading">
                    <div>
                        <h2><?php esc_html_e( 'Form Fields', 'snipforms' ); ?></h2>
                        <p><?php esc_html_e( 'Select the fields you want to display.', 'snipforms' ); ?></p>
                    </div>
                </div>

                <ul id="snipforms-sortable-fields">
                    <?php foreach ( $field_labels as $key => $label ) :
                        $required = in_array( $key, array( 'name', 'email', 'message' ), true );
                        $checked  = $required || in_array( $key, $current['fields'], true );
                        ?>
                        <li class="snipforms-field-item">
                            <span class="dashicons dashicons-menu handle" aria-hidden="true"></span>
                            <label>
                                <input type="checkbox"
                                       name="form_fields[]"
                                       value="<?php echo esc_attr( $key ); ?>"
                                       <?php checked( $checked ); ?>
                                       <?php disabled( $required ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                            <?php if ( $required ) : ?>
                                <span class="snipforms-required-label"><?php esc_html_e( 'Required', 'snipforms' ); ?></span>
                                <input type="hidden" name="form_fields[]" value="<?php echo esc_attr( $key ); ?>">
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <section class="snipforms-panel">
                <div class="snipforms-panel-heading">
                    <div>
                        <h2><?php esc_html_e( 'Button Appearance', 'snipforms' ); ?></h2>
                    </div>
                </div>

                <div class="snipforms-form-grid">
                    <label>
                        <?php esc_html_e( 'Button Text', 'snipforms' ); ?>
                        <input type="text" name="form_button_text" value="<?php echo esc_attr( $current['button_text'] ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'Background Color', 'snipforms' ); ?>
                        <input type="text" class="snipforms-color-picker" name="form_button_bg" value="<?php echo esc_attr( $current['button_bg'] ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'Text Color', 'snipforms' ); ?>
                        <input type="text" class="snipforms-color-picker" name="form_button_text_color" value="<?php echo esc_attr( $current['button_text_color'] ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'Hover Background', 'snipforms' ); ?>
                        <input type="text" class="snipforms-color-picker" name="form_button_hover_bg" value="<?php echo esc_attr( $current['button_hover_bg'] ); ?>">
                    </label>
                    <label class="snipforms-full-width">
                        <?php esc_html_e( 'Success Message', 'snipforms' ); ?>
                        <input type="text" name="form_success_msg" value="<?php echo esc_attr( $current['success_msg'] ); ?>">
                    </label>
                </div>
            </section>

            <div class="snipforms-save-bar">
                <?php submit_button( __( 'Save Form', 'snipforms' ), 'primary', 'submit', false, array( 'class' => 'snipforms-save-button' ) ); ?>
            </div>
        </form>
        <?php
    }

    /* ---------------------------------------
     * SMTP SETTINGS
     * ------------------------------------ */

    public function smtp_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $this->admin_header( 'smtp' );
        ?>
        <div class="snipforms-page-heading">
            <div>
                <span class="snipforms-eyebrow"><?php esc_html_e( 'EMAIL CONFIGURATION', 'snipforms' ); ?></span>
                <h1><?php esc_html_e( 'SMTP Settings', 'snipforms' ); ?></h1>
                <p><?php esc_html_e( 'Configure outgoing email delivery.', 'snipforms' ); ?></p>
            </div>
        </div>

        <?php if ( $this->get_admin_query_arg( 'saved' ) ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'SMTP settings saved.', 'snipforms' ); ?></p></div>
        <?php endif; ?>

        <section class="snipforms-panel">
            <form method="post">
                <?php wp_nonce_field( 'snipforms_save_smtp_action', 'snipforms_smtp_nonce' ); ?>
                <input type="hidden" name="snipforms_save_smtp" value="1">

                <label class="snipforms-toggle-row">
                    <input type="checkbox" name="smtp_enabled" value="1" <?php checked( 1, get_option( 'snipforms_smtp_enabled', 0 ) ); ?>>
                    <?php esc_html_e( 'Enable Custom SMTP', 'snipforms' ); ?>
                </label>

                <div class="snipforms-form-grid">
                    <label>
                        <?php esc_html_e( 'SMTP Host', 'snipforms' ); ?>
                        <input type="text" name="smtp_host" value="<?php echo esc_attr( get_option( 'snipforms_smtp_host', '' ) ); ?>" placeholder="smtp.example.com">
                    </label>
                    <label>
                        <?php esc_html_e( 'SMTP Port', 'snipforms' ); ?>
                        <input type="number" name="smtp_port" value="<?php echo esc_attr( get_option( 'snipforms_smtp_port', 587 ) ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'Encryption', 'snipforms' ); ?>
                        <select name="smtp_secure">
                            <option value="tls" <?php selected( 'tls', get_option( 'snipforms_smtp_secure', 'tls' ) ); ?>>TLS</option>
                            <option value="ssl" <?php selected( 'ssl', get_option( 'snipforms_smtp_secure' ) ); ?>>SSL</option>
                            <option value="none" <?php selected( 'none', get_option( 'snipforms_smtp_secure' ) ); ?>>None</option>
                        </select>
                    </label>
                    <label class="snipforms-toggle-row">
                        <input type="checkbox" name="smtp_auth" value="1" <?php checked( 1, get_option( 'snipforms_smtp_auth', 1 ) ); ?>>
                        <?php esc_html_e( 'SMTP Authentication', 'snipforms' ); ?>
                    </label>
                    <label>
                        <?php esc_html_e( 'SMTP Username', 'snipforms' ); ?>
                        <input type="text" name="smtp_user" value="<?php echo esc_attr( get_option( 'snipforms_smtp_user', '' ) ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'SMTP Password', 'snipforms' ); ?>
                        <input type="password" name="smtp_pass" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( get_option( 'snipforms_smtp_pass' ) ? __( 'Saved — leave blank to keep current password', 'snipforms' ) : __( 'Enter SMTP password', 'snipforms' ) ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'From Email', 'snipforms' ); ?>
                        <input type="email" name="smtp_from" value="<?php echo esc_attr( get_option( 'snipforms_smtp_from', '' ) ); ?>">
                    </label>
                    <label>
                        <?php esc_html_e( 'From Name', 'snipforms' ); ?>
                        <input type="text" name="smtp_from_name" value="<?php echo esc_attr( get_option( 'snipforms_smtp_from_name', '' ) ); ?>">
                    </label>
                </div>

                <?php submit_button( __( 'Save SMTP Settings', 'snipforms' ), 'primary', 'submit', false, array( 'class' => 'snipforms-save-button' ) ); ?>
            </form>
        </section>
        <?php
        $this->admin_footer();
    }

    public function configure_smtp( $mailer ) {
        if ( ! get_option( 'snipforms_smtp_enabled' ) ) {
            return;
        }

        $host = get_option( 'snipforms_smtp_host', '' );

        if ( empty( $host ) ) {
            return;
        }

        $mailer->isSMTP();
        $mailer->Host       = $host;
        $mailer->Port       = absint( get_option( 'snipforms_smtp_port', 587 ) );
        $mailer->SMTPAuth   = (bool) get_option( 'snipforms_smtp_auth', 1 );
        $mailer->Username   = get_option( 'snipforms_smtp_user', '' );
        $mailer->Password   = get_option( 'snipforms_smtp_pass', '' );

        $secure = get_option( 'snipforms_smtp_secure', 'tls' );

        if ( in_array( $secure, array( 'tls', 'ssl' ), true ) ) {
            $mailer->SMTPSecure = $secure;
        }

        $from = get_option( 'snipforms_smtp_from', '' );
        $name = get_option( 'snipforms_smtp_from_name', '' );

        if ( is_email( $from ) ) {
            $mailer->From = $from;
        }

        if ( $name ) {
            $mailer->FromName = $name;
        }
    }

    /* ---------------------------------------
     * TEST EMAIL
     * ------------------------------------ */

    public function test_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $this->admin_header( 'test' );
        ?>
        <div class="snipforms-page-heading">
            <div>
                <span class="snipforms-eyebrow"><?php esc_html_e( 'EMAIL DELIVERY', 'snipforms' ); ?></span>
                <h1><?php esc_html_e( 'Test Email', 'snipforms' ); ?></h1>
            </div>
        </div>

        <section class="snipforms-panel">
            <h2><?php esc_html_e( 'Send a Test Email', 'snipforms' ); ?></h2>
            <form id="snipforms-test-form">
                <?php wp_nonce_field( 'snipforms_test_email', 'snipforms_test_nonce' ); ?>
                <label>
                    <?php esc_html_e( 'Recipient Email', 'snipforms' ); ?>
                    <input type="email" name="recipient" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" required>
                </label>
                <button type="submit" class="snipforms-button-primary" id="snipforms-test-button">
                    <?php esc_html_e( 'Send Test Email', 'snipforms' ); ?>
                </button>
                <div id="snipforms-test-result" aria-live="polite"></div>
            </form>
        </section>
        <?php
        $this->admin_footer();
    }

    public function handle_test_email() {
        check_ajax_referer( 'snipforms_test_email', 'snipforms_test_nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'snipforms' ) ), 403 );
        }

        $recipient = isset( $_POST['recipient'] )
            ? sanitize_email( wp_unslash( $_POST['recipient'] ) )
            : '';

        if ( ! is_email( $recipient ) ) {
            wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'snipforms' ) ) );
        }

        $sent = wp_mail(
            $recipient,
            __( 'SnipForms Test Email', 'snipforms' ),
            __( 'Your SnipForms email delivery test was successful.', 'snipforms' )
        );

        if ( $sent ) {
            $this->add_log( 'SMTP Test', 'Administrator', $recipient, 'success' );
            wp_send_json_success( array( 'message' => __( 'Test email sent successfully.', 'snipforms' ) ) );
        }

        $this->add_log( 'SMTP Test', 'Administrator', $recipient, 'failed', 'wp_mail returned false' );
        wp_send_json_error( array( 'message' => __( 'Email delivery failed. Check your SMTP configuration.', 'snipforms' ) ) );
    }

    /* ---------------------------------------
     * SUBMISSION LOGS
     * ------------------------------------ */

    public function logs_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $logs = $this->get_logs();

        $clear_url = wp_nonce_url(
            admin_url( 'admin.php?page=snipforms-logs&action=clear_logs' ),
            'snipforms_clear_logs'
        );

        $this->admin_header( 'logs' );
        ?>
        <div class="snipforms-page-heading">
            <div>
                <span class="snipforms-eyebrow"><?php esc_html_e( 'ACTIVITY', 'snipforms' ); ?></span>
                <h1><?php esc_html_e( 'Submission Logs', 'snipforms' ); ?></h1>
                <p><?php esc_html_e( 'Monitor form submissions and email delivery.', 'snipforms' ); ?></p>
            </div>
            <?php if ( ! empty( $logs ) ) : ?>
                <a class="snipforms-button-secondary"
                   href="<?php echo esc_url( $clear_url ); ?>"
                   onclick="return confirm('<?php echo esc_js( __( 'Clear all submission logs?', 'snipforms' ) ); ?>');">
                    <?php esc_html_e( 'Clear Logs', 'snipforms' ); ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ( $this->get_admin_query_arg( 'cleared' ) ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Logs cleared.', 'snipforms' ); ?></p></div>
        <?php endif; ?>

        <section class="snipforms-panel">
            <div class="snipforms-table-wrap">
                <table class="snipforms-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', 'snipforms' ); ?></th>
                            <th><?php esc_html_e( 'Form', 'snipforms' ); ?></th>
                            <th><?php esc_html_e( 'Name', 'snipforms' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'snipforms' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'snipforms' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ( empty( $logs ) ) : ?>
                        <tr><td colspan="5" class="snipforms-empty"><?php esc_html_e( 'No submission logs yet.', 'snipforms' ); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ( $logs as $log ) : ?>
                            <tr>
                                <td><?php echo esc_html( $log['time'] ?? '' ); ?></td>
                                <td><?php echo esc_html( $log['title'] ?? '' ); ?></td>
                                <td><?php echo esc_html( $log['name'] ?? '' ); ?></td>
                                <td><?php echo esc_html( $log['email'] ?? '' ); ?></td>
                                <td>
                                    <span class="snipforms-status-<?php echo esc_attr( sanitize_html_class( $log['status'] ?? 'unknown' ) ); ?>">
                                        <?php echo esc_html( ucfirst( $log['status'] ?? 'unknown' ) ); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php
        $this->admin_footer();
    }

    /* ---------------------------------------
     * FRONTEND FORM
     * ------------------------------------ */

    public function render_form( $atts ) {
        $atts = shortcode_atts(
            array( 'id' => '' ),
            $atts,
            'snipforms'
        );

        $forms = $this->get_forms();

        $form_id = sanitize_text_field( $atts['id'] );

        if ( empty( $form_id ) || ! isset( $forms[ $form_id ] ) ) {
            return '<p>' . esc_html__( 'SnipForms: Form not found.', 'snipforms' ) . '</p>';
        }

        $form = $forms[ $form_id ];

        wp_enqueue_style( 'snipforms-form' );
        wp_enqueue_script( 'snipforms-form' );

        ob_start();
        ?>
        <div class="snipforms-container">
            <form class="snipforms-form" method="post" data-form-id="<?php echo esc_attr( $form_id ); ?>">
                <div class="snipforms-response" role="status" aria-live="polite"></div>

                <?php wp_nonce_field( 'snipforms_frontend_submit', 'snipforms_security' ); ?>

                <input type="hidden" name="snipforms_form_id" value="<?php echo esc_attr( $form_id ); ?>">

                <div class="snipforms-honeypot" aria-hidden="true">
                    <label for="<?php echo esc_attr( $form_id . '-website-trap' ); ?>">
                        <?php esc_html_e( 'Leave this field empty', 'snipforms' ); ?>
                    </label>
                    <input type="text"
                           id="<?php echo esc_attr( $form_id . '-website-trap' ); ?>"
                           name="snipforms_website_trap"
                           value=""
                           tabindex="-1"
                           autocomplete="off">
                </div>

                <?php foreach ( $form['fields'] as $field ) : ?>
                    <?php if ( ! isset( $this->get_form_fields()[ $field ] ) ) {
                        continue;
                    } ?>

                    <div class="snipforms-field-group">
                        <?php
                        $required = in_array( $field, array( 'name', 'email', 'message' ), true );
                        $label    = $this->get_form_fields()[ $field ];
                        $input_id = $form_id . '-' . $field;
                        ?>

                        <label for="<?php echo esc_attr( $input_id ); ?>">
                            <?php echo esc_html( $label ); ?>
                            <?php if ( $required ) : ?>
                                <span class="required" aria-hidden="true">*</span>
                            <?php endif; ?>
                        </label>

                        <?php if ( 'message' === $field ) : ?>
                            <textarea id="<?php echo esc_attr( $input_id ); ?>"
                                      name="snipforms_message"
                                      rows="5"
                                      <?php echo $required ? 'required' : ''; ?>></textarea>
                        <?php elseif ( 'email' === $field ) : ?>
                            <input id="<?php echo esc_attr( $input_id ); ?>"
                                   type="email"
                                   name="snipforms_email"
                                   autocomplete="email"
                                   <?php echo $required ? 'required' : ''; ?>>
                        <?php elseif ( 'phone' === $field ) : ?>
                            <input id="<?php echo esc_attr( $input_id ); ?>"
                                   type="tel"
                                   name="snipforms_phone"
                                   autocomplete="tel">
                        <?php else : ?>
                            <?php
                            $type = 'website' === $field ? 'url' : 'text';
                            ?>
                            <input id="<?php echo esc_attr( $input_id ); ?>"
                                   type="<?php echo esc_attr( $type ); ?>"
                                   name="<?php echo esc_attr( 'snipforms_' . $field ); ?>"
                                   <?php echo $required ? 'required' : ''; ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="snipforms-submit-group">
                    <button type="submit"
                            class="snipforms-submit-btn"
                            style="<?php
                            echo esc_attr(
                                '--snipforms-button-bg:' . $form['button_bg'] .
                                ';--snipforms-button-text:' . $form['button_text_color'] .
                                ';--snipforms-button-hover:' . $form['button_hover_bg']
                            );
                            ?>">
                        <span class="snipforms-button-label"><?php echo esc_html( $form['button_text'] ); ?></span>
                    </button>
                </div>
            </form>
        </div>
        <?php

        return ob_get_clean();
    }

    /* ---------------------------------------
     * FORM SUBMISSION
     * ------------------------------------ */

    public function handle_submission() {
        check_ajax_referer( 'snipforms_frontend_submit', 'snipforms_security' );

        if ( ! empty( $_POST['snipforms_website_trap'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Submission rejected.', 'snipforms' ) ) );
        }

        $form_id = isset( $_POST['snipforms_form_id'] )
            ? sanitize_text_field( wp_unslash( $_POST['snipforms_form_id'] ) )
            : '';

        $forms = $this->get_forms();

        if ( empty( $form_id ) || ! isset( $forms[ $form_id ] ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid form.', 'snipforms' ) ) );
        }

        $form = $forms[ $form_id ];

        $name = isset( $_POST['snipforms_name'] )
            ? sanitize_text_field( wp_unslash( $_POST['snipforms_name'] ) )
            : '';

        $email = isset( $_POST['snipforms_email'] )
            ? sanitize_email( wp_unslash( $_POST['snipforms_email'] ) )
            : '';

        $message = isset( $_POST['snipforms_message'] )
            ? sanitize_textarea_field( wp_unslash( $_POST['snipforms_message'] ) )
            : '';

        if ( empty( $name ) || ! is_email( $email ) || empty( $message ) ) {
            wp_send_json_error( array( 'message' => __( 'Please complete all required fields correctly.', 'snipforms' ) ) );
        }

        /*
         * Basic rate limit.
         * The email address is hashed before being used as a transient key.
         */
        $rate_key = 'snipforms_rate_' . md5( strtolower( $email ) );

        if ( get_transient( $rate_key ) ) {
            wp_send_json_error( array( 'message' => __( 'Please wait before submitting again.', 'snipforms' ) ) );
        }

        set_transient( $rate_key, 1, MINUTE_IN_SECONDS );

        $subject = isset( $_POST['snipforms_subject'] )
            ? sanitize_text_field( wp_unslash( $_POST['snipforms_subject'] ) )
            : '';

        /* translators: %s: submitted form title. */
        $body  = sprintf( __( "New submission: %s\n\n", 'snipforms' ), $form['title'] );

        /* translators: %s: submitter's name. */
        $body .= sprintf( __( "Name: %s\n", 'snipforms' ), $name );

        /* translators: %s: submitter's email address. */
        $body .= sprintf( __( "Email: %s\n", 'snipforms' ), $email );

        if ( $subject ) {
            /* translators: %s: subject entered by the submitter. */
            $body .= sprintf( __( "Subject: %s\n", 'snipforms' ), $subject );
        }

        foreach ( array( 'phone', 'company', 'website', 'address' ) as $field ) {
            $key = 'snipforms_' . $field;

            if ( isset( $_POST[ $key ] ) ) {
                $value = 'website' === $field
                    ? esc_url_raw( wp_unslash( $_POST[ $key ] ) )
                    : sanitize_text_field( wp_unslash( $_POST[ $key ] ) );

                if ( $value ) {
                    $body .= ucfirst( $field ) . ': ' . $value . "\n";
                }
            }
        }

        $body .= "\n" . __( 'Message:', 'snipforms' ) . "\n" . $message;

        $recipient = is_email( $form['recipient'] ) ? $form['recipient'] : get_option( 'admin_email' );

        $headers = array(
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: ' . $name . ' <' . $email . '>',
        );

        $sent = wp_mail(
            $recipient,
            $subject ? $subject : sprintf(
                /* translators: %s: submitted form title. */
                __( 'New Submission: %s', 'snipforms' ),
                $form['title']
            ),
            $body,
            $headers
        );

        if ( $sent ) {
            $this->add_log( $form['title'], $name, $email, 'success' );

            wp_send_json_success(
                array(
                    'message' => $form['success_msg'],
                )
            );
        }

        $this->add_log( $form['title'], $name, $email, 'failed', 'Email delivery failed.' );

        wp_send_json_error(
            array(
                'message' => __( 'Email could not be sent. Please try again later.', 'snipforms' ),
            )
        );
    }

    /* ---------------------------------------
     * WORDPRESS PRIVACY EXPORTER
     * ------------------------------------ */

    public function register_exporter( $exporters ) {
        $exporters['snipforms'] = array(
            'exporter_friendly_name' => __( 'SnipForms Submissions', 'snipforms' ),
            'callback'               => array( $this, 'privacy_exporter' ),
        );

        return $exporters;
    }

    public function privacy_exporter( $email_address, $page = 1 ) {
        $logs = $this->get_logs();
        $data = array();

        foreach ( $logs as $index => $log ) {
            if ( strtolower( $log['email'] ?? '' ) !== strtolower( $email_address ) ) {
                continue;
            }

            $data[] = array(
                'group_id'    => 'snipforms_submissions',
                'group_label' => __( 'SnipForms Submissions', 'snipforms' ),
                'item_id'     => 'snipforms-' . absint( $index ),
                'data'        => array(
                    array(
                        'name'  => __( 'Name', 'snipforms' ),
                        'value' => $log['name'] ?? '',
                    ),
                    array(
                        'name'  => __( 'Email', 'snipforms' ),
                        'value' => $log['email'] ?? '',
                    ),
                    array(
                        'name'  => __( 'Form', 'snipforms' ),
                        'value' => $log['title'] ?? '',
                    ),
                    array(
                        'name'  => __( 'Date', 'snipforms' ),
                        'value' => $log['time'] ?? '',
                    ),
                ),
            );
        }

        return array(
            'data' => $data,
            'done' => true,
        );
    }

    /* ---------------------------------------
     * WORDPRESS PRIVACY ERASER
     * ------------------------------------ */

    public function register_eraser( $erasers ) {
        $erasers['snipforms'] = array(
            'eraser_friendly_name' => __( 'SnipForms Submissions', 'snipforms' ),
            'callback'              => array( $this, 'privacy_eraser' ),
        );

        return $erasers;
    }

    public function privacy_eraser( $email_address, $page = 1 ) {
        $logs = $this->get_logs();
        $remaining = array();
        $items_removed = false;

        foreach ( $logs as $log ) {
            if ( strtolower( $log['email'] ?? '' ) === strtolower( $email_address ) ) {
                $items_removed = true;
                continue;
            }

            $remaining[] = $log;
        }

        $this->save_logs( $remaining );

        return array(
            'items_removed'  => $items_removed,
            'items_retained' => false,
            'messages'       => array(),
            'done'           => true,
        );
    }
}

SnipForms::instance();
