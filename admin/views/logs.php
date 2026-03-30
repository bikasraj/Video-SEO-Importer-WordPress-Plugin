<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="vsi-admin-wrap">
    <div class="vsi-header">
        <div class="vsi-header-inner">
            <div class="vsi-logo">
                <span class="dashicons dashicons-list-view"></span>
                <h1>Import Logs</h1>
            </div>
            <a href="<?php echo admin_url('admin.php?page=vsi-import'); ?>" class="vsi-btn-primary">+ New Import</a>
        </div>
    </div>

    <div class="vsi-content">
        <?php if ( empty( $logs ) ) : ?>
            <div class="vsi-empty-state">
                <span class="vsi-empty-icon">📋</span>
                <p>Abhi tak koi import nahi hua.</p>
                <a href="<?php echo admin_url('admin.php?page=vsi-import'); ?>" class="vsi-btn-primary">Pehla Import Shuru Karo</a>
            </div>
        <?php else : ?>
            <div class="vsi-table-wrap">
                <table class="vsi-table vsi-log-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Success</th>
                            <th>Failed</th>
                            <th>Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $logs as $log ) : ?>
                            <tr>
                                <td><?php echo (int) $log->id; ?></td>
                                <td><strong><?php echo esc_html( $log->filename ); ?></strong></td>
                                <td><?php echo esc_html( $log->import_date ); ?></td>
                                <td><?php echo (int) $log->total_rows; ?></td>
                                <td><span class="vsi-badge-success"><?php echo (int) $log->success_count; ?></span></td>
                                <td><span class="vsi-badge-fail"><?php echo (int) $log->fail_count; ?></span></td>
                                <td><span class="vsi-status-badge vsi-status-<?php echo esc_attr( $log->status ); ?>"><?php echo esc_html( $log->status ); ?></span></td>
                                <td>
                                    <button class="vsi-btn-sm vsi-toggle-log" data-id="<?php echo (int) $log->id; ?>">
                                        View Log
                                    </button>
                                </td>
                            </tr>
                            <tr class="vsi-log-detail" id="vsi-log-<?php echo (int) $log->id; ?>" style="display:none;">
                                <td colspan="8">
                                    <div class="vsi-log-entries">
                                        <?php
                                        $entries = json_decode( $log->log_data, true );
                                        if ( $entries ) :
                                            foreach ( $entries as $entry ) :
                                                $cls = $entry['status'] === 'success' ? 'vsi-log-ok' : 'vsi-log-err';
                                        ?>
                                            <div class="vsi-log-entry <?php echo $cls; ?>">
                                                <span>Row <?php echo (int) $entry['row']; ?>:</span>
                                                <strong><?php echo esc_html( $entry['msg'] ); ?></strong>
                                                <?php if ( ! empty( $entry['url'] ) ) : ?>
                                                    — <a href="<?php echo esc_url( $entry['url'] ); ?>" target="_blank"><?php echo esc_html( $entry['title'] ); ?></a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.querySelectorAll('.vsi-toggle-log').forEach(function(btn){
    btn.addEventListener('click', function(){
        var id = this.getAttribute('data-id');
        var row = document.getElementById('vsi-log-' + id);
        if (row.style.display === 'none') { row.style.display = ''; this.textContent = 'Hide Log'; }
        else { row.style.display = 'none'; this.textContent = 'View Log'; }
    });
});
</script>
