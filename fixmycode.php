<?php
/**
 * Plugin Name: FixMyCode - Autonomous WP Error Resolver
 * Description: Intercepts PHP fatal errors, generates structured AI fixes using Gemini, and allows one-click hot-patching.
 * Version: 1.0.0
 * Author: Tushar Tyagi
 */

if (!defined('ABSPATH')) exit;

define('FIXMYCODE_BACKUP_DIR', WP_CONTENT_DIR . '/uploads/fixmycode-backups/');

// Register database ledger activation
register_activation_hook(__FILE__, 'fmc_setup_database_ledger');

function fmc_setup_database_ledger() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'fixmycode_logs';
    $charset_collate = $wpdb->get_charset_collate();

    // CRITICAL FIX: dbDelta is incredibly picky. It requires:
    // 1. Each field on its own line.
    // 2. Exactly TWO spaces between PRIMARY KEY and its definition field.
    // 3. No backticks or apostrophes around column names.
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        error_message text NOT NULL,
        file_path text NOT NULL,
        line_number int(11) NOT NULL,
        file_hash varchar(64) NOT NULL,
        code_context text NOT NULL,
        ai_response text DEFAULT NULL,
        status varchar(20) DEFAULT 'pending' NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    if (file_exists(ABSPATH . 'wp-admin/includes/upgrade.php')) {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

// Low-Level Early Hook Runtime Interception
register_shutdown_function('fmc_shutdown_interceptor');

function fmc_shutdown_interceptor() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        // Prevent looping interceptors if the dashboard itself fails
        if (strpos($error['file'], 'fixmycode') === false) {
            fmc_process_runtime_crash($error['message'], $error['file'], $error['line']);
        }
    }
}

function fmc_process_runtime_crash($message, $file, $line) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'fixmycode_logs';

    if (!file_exists($file)) return;

    $lines = file($file);
    $start = max(0, $line - 16);
    $length = min(count($lines) - $start, 31);
    $context_array = array_slice($lines, $start, $length);
    $code_context = implode("", $context_array);
    $file_hash = hash_file('sha256', $file);

    $wpdb->insert($table_name, [
        'error_message' => $message,
        'file_path'     => $file,
        'line_number'   => $line,
        'file_hash'     => $file_hash,
        'code_context'  => $code_context,
        'status'        => 'pending'
    ]);
    $log_id = $wpdb->insert_id;

    if (file_exists(plugin_dir_path(__FILE__) . 'gemini-handler.php')) {
        require_once plugin_dir_path(__FILE__) . 'gemini-handler.php';
        $ai_payload = fmc_fetch_gemini_patch($message, $file, $line, $code_context);

        if ($ai_payload) {
            $wpdb->update($table_name, ['ai_response' => $ai_payload], ['id' => $log_id]);
        }
    }

    if (wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        wp_send_json_error(['error' => 'FixMyCode intercepted a critical failure.', 'log_id' => $log_id]);
    }
}

// Load Administration Component safely
add_action('plugins_loaded', 'fmc_load_admin_dashboard');
function fmc_load_admin_dashboard() {
    if (is_admin() && file_exists(plugin_dir_path(__FILE__) . 'admin-dashboard.php')) {
        require_once plugin_dir_path(__FILE__) . 'admin-dashboard.php';
    }
}

// One-Click Patch Deployment Endpoint
add_action('wp_ajax_fmc_apply_patch', 'fmc_handle_patch_deployment');
function fmc_handle_patch_deployment() {
    check_ajax_referer('fmc_security_nonce', 'security');
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized permissions level.');
    }

    global $wpdb;
    $log_id = intval($_POST['log_id']);
    $table_name = $wpdb->prefix . 'fixmycode_logs';
    $log = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $log_id));

    if (!$log || empty($log->ai_response)) {
        wp_send_json_error('Log registry entry or patch payload not found.');
    }

    $patch_data = json_decode($log->ai_response, true);
    $file = $log->file_path;

    if (!is_writable($file)) {
        wp_send_json_error('Target file is locked or file permission properties restrict updates.');
    }

    if (hash_file('sha256', $file) !== $log->file_hash) {
        wp_send_json_error('Security Warning: Target file footprint changed since crash footprint capture.');
    }

    $file_content = file_get_contents($file);
    $vulnerable = $patch_data['vulnerable_code'];
    $remediation = $patch_data['remediation_patch'];

    if (strpos($file_content, $vulnerable) === false) {
        wp_send_json_error('Target vulnerable code snippet footprint could not be found within raw source file.');
    }

    if (!file_exists(FIXMYCODE_BACKUP_DIR)) {
        wp_mkdir_p(FIXMYCODE_BACKUP_DIR);
    }
    $backup_file = FIXMYCODE_BACKUP_DIR . basename($file) . '-' . time() . '.bak';
    copy($file, $backup_file);

    $updated_content = str_replace($vulnerable, $remediation, $file_content);
    if (file_put_contents($file, $updated_content) !== false) {
        $wpdb->update($table_name, ['status' => 'patched'], ['id' => $log_id]);
        wp_send_json_success('Codebase Hot-Patch safely mutated and deployed via Atomic Stream.');
    } else {
        wp_send_json_error('Failed updating structural content onto physical media storage stream.');
    }
}