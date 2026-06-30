<?php
if (!defined('ABSPATH')) exit;

// Register setting field inside WordPress core options registry
add_action('admin_init', 'fmc_register_settings');
function fmc_register_settings() {
    register_setting('fixmycode_settings_group', 'fmc_gemini_api_key', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => ''
    ]);
}

add_action('admin_menu', 'fmc_register_admin_dashboard');
function fmc_register_admin_dashboard() {
    add_menu_page(
        'FixMyCode Ledger', 
        'FixMyCode', 
        'manage_options', 
        'fixmycode-ledger', 
        'fmc_render_ledger_view', 
        'dashicons-shield', 
        58
    );
}

// AJAX hook for deleting a log entry manually
add_action('wp_ajax_fmc_delete_log', 'fmc_delete_log_handler');
function fmc_delete_log_handler() {
    check_ajax_referer('fmc_security_nonce', 'security');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Unauthorized permissions.');
    }

    global $wpdb;
    $table_name = $wpdb->prefix . 'fixmycode_logs';
    $log_id = intval($_POST['log_id']);

    $deleted = $wpdb->delete($table_name, ['id' => $log_id], ['%d']);

    if ($deleted !== false) {
        wp_send_json_success('Log entry securely cleared.');
    } else {
        wp_send_json_error('Database failure while clearing row.');
    }
}

function fmc_render_ledger_view() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'fixmycode_logs';
    $logs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY id DESC LIMIT 20");
    
    $saved_key = get_option('fmc_gemini_api_key', '');
    $security_nonce = wp_create_nonce('fmc_security_nonce');
    ?>
    <div class="wrap">
        <h1>🔧 FixMyCode // Autonomous Infrastructure Ledger</h1>
        <p>Review systemic failures caught via runtime interceptors and safely deploy atomic engine mutations.</p>
        
        <div class="card" style="margin-top: 20px; max-width: 800px; padding: 15px 20px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px;">
            <h2 style="margin-top: 0;">🔑 Gemini AI API Configuration</h2>
            <form method="post" action="options.php">
                <?php settings_fields('fixmycode_settings_group'); ?>
                <input type="password" 
                       name="fmc_gemini_api_key" 
                       value="<?php echo esc_attr($saved_key); ?>" 
                       class="regular-text" 
                       placeholder="AQ..." 
                       style="font-family: monospace; width: 100%; max-width: 450px; margin-bottom: 10px;" />
                <br />
                <?php submit_button('Save API Configuration Key', 'button-secondary', 'submit', false); ?>
            </form>
        </div>

        <table class="wp-list-table widefat fixed striping" style="margin-top: 30px;">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Runtime Error Diagnostics</th>
                    <th>Target Source Context File</th>
                    <th style="width: 100px;">Status</th>
                    <th style="width: 220px;">Operations</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5">No structural runtime errors have been recorded into logs. Your stack is healthy.</td></tr>
                <?php else: foreach ($logs as $log): 
                    $patch = json_decode((string)$log->ai_response, true);
                    $badge_colors = array('green' => '#46b450', 'yellow' => '#ffb900', 'red' => '#dc3232');
                    $safety_color = (isset($patch['patch_safety_status']) && isset($badge_colors[$patch['patch_safety_status']])) ? $badge_colors[$patch['patch_safety_status']] : '#72777c';
                ?>
                    <tr id="log-row-<?php echo $log->id; ?>" class="main-log-row">
                        <td><strong>#<?php echo esc_html($log->id); ?></strong></td>
                        <td><code><?php echo esc_html($log->error_message); ?></code></td>
                        <td><code><?php echo esc_html(basename($log->file_path)); ?>:<?php echo esc_html($log->line_number); ?></code></td>
                        <td>
                            <span class="badge" style="background: <?php echo $log->status === 'patched' ? '#46b450' : '#23282d'; ?>; color:#fff; padding: 3px 8px; border-radius: 3px; font-size:11px;">
                                <?php echo esc_html(strtoupper($log->status)); ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px; align-items: center;">
                                <?php if ($log->status === 'pending'): ?>
                                    <button class="button button-primary open-diff-toggle" data-target="diff-row-<?php echo $log->id; ?>">Analyze Patch</button>
                                <?php else: ?>
                                    <button class="button" disabled>Resolved</button>
                                <?php endif; ?>
                                
                                <button class="button fmc-clear-action" 
                                        data-id="<?php echo $log->id; ?>" 
                                        data-nonce="<?php echo $security_nonce; ?>"
                                        style="color: #dc3232; border-color: #ccd0d4;">
                                    Clear
                                </button>
                            </div>
                        </td>
                    </tr>
                    
                    <?php if (!empty($patch) && isset($patch['vulnerable_code'])): ?>
                        <tr id="diff-row-<?php echo $log->id; ?>" class="diff-view-panel diff-row-for-<?php echo $log->id; ?>" style="display: none; background: #f6f7f7;">
                            <td colspan="5" style="padding: 20px;">
                                <div style="background:#fff; border:1px solid #ccd0d4; padding:15px; border-radius:4px;">
                                    <h4 style="margin-top:0;">🧠 AI Root-Cause Diagnostic Analysis:</h4>
                                    <p><em><?php echo esc_html(isset($patch['bug_analysis']) ? $patch['bug_analysis'] : 'No structural breakdown returned.'); ?></em></p>
                                    <p>Evaluation Risk Tier: <strong style="color: <?php echo $safety_color; ?>;"><?php echo esc_html(strtoupper(isset($patch['patch_safety_status']) ? $patch['patch_safety_status'] : 'UNKNOWN')); ?></strong></p>
                                    
                                    <div style="display:flex; gap:20px; margin: 15px 0;">
                                        <div style="flex:1;">
                                            <strong style="color:#dc3232;">❌ Vulnerable Code (To Be Stricken)</strong>
                                            <pre style="background:#fbeae5; padding:10px; border-left:4px solid #dc3232; overflow-x:auto;"><code><?php echo esc_html($patch['vulnerable_code']); ?></code></pre>
                                        </div>
                                        <div style="flex:1;">
                                            <strong style="color:#46b450;">✅ Remediation Patch (To Be Swapped In)</strong>
                                            <pre style="background:#ecf7ed; padding:10px; border-left:4px solid #46b450; overflow-x:auto;"><code><?php echo esc_html(isset($patch['remediation_patch']) ? $patch['remediation_patch'] : ''); ?></code></pre>
                                        </div>
                                    </div>
                                    
                                    <button class="button button-hero fmc-deploy-action" 
                                            data-id="<?php echo $log->id; ?>" 
                                            data-nonce="<?php echo $security_nonce; ?>"
                                            style="background:#46b450; border-color:#46b450; color:#fff; text-shadow:none;">
                                        Deploy Atomic One-Click Patch
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <script type="text/javascript">
    document.querySelectorAll('.open-diff-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const panel = document.getElementById(targetId);
            if(panel) {
                panel.style.display = panel.style.display === 'none' ? 'table-row' : 'none';
            }
        });
    });

    // JavaScript logic to process immediate log deletion
    document.querySelectorAll('.fmc-clear-action').forEach(btn => {
        btn.addEventListener('click', function() {
            if(!confirm('Are you sure you want to remove this log entry from your dashboard view?')) return;
            
            const logId = this.getAttribute('data-id');
            const nonce = this.getAttribute('data-nonce');
            const mainRow = document.getElementById('log-row-' + logId);
            const diffRows = document.querySelectorAll('.diff-row-for-' + logId);

            const formData = new FormData();
            formData.append('action', 'fmc_delete_log');
            formData.append('log_id', logId);
            formData.append('security', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    // Visually remove the rows with an animated transition effect
                    if(mainRow) mainRow.style.transition = 'all 0.4s ease';
                    if(mainRow) mainRow.style.opacity = '0';
                    setTimeout(() => {
                        if(mainRow) mainRow.remove();
                        diffRows.forEach(row => row.remove());
                    }, 400);
                } else {
                    alert('Error clearing log: ' + data.data);
                }
            }).catch(err => alert('AJAX interface network layer disruption error.'));
        });
    });

    document.querySelectorAll('.fmc-deploy-action').forEach(btn => {
        btn.addEventListener('click', function() {
            const logId = this.getAttribute('data-id');
            const nonce = this.getAttribute('data-nonce');
            const actionBtn = this;

            actionBtn.disabled = true;
            actionBtn.innerText = 'Deploying Runtime Mutation Patch...';

            const formData = new FormData();
            formData.append('action', 'fmc_apply_patch');
            formData.append('log_id', logId);
            formData.append('security', nonce);

            fetch(ajaxurl, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    alert('Success: ' + data.data);
                    window.location.reload();
                } else {
                    alert('Deployment Failed: ' + data.data);
                    actionBtn.disabled = false;
                    actionBtn.innerText = 'Deploy One-Click Patch';
                }
            }).catch(err => {
                alert('AJAX interface network layer disruption error.');
                actionBtn.disabled = false;
            });
        });
    });
    </script>
    <?php
}