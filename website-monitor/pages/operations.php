<?php
if (!defined('IN_APP')) exit('Access Denied');

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

$total_sql = "SELECT COUNT(*) as total FROM " . DB_PREFIX . "operation_logs";
$total_result = db_get_one($total_sql);
$total = $total_result ? $total_result['total'] : 0;

$sql = "SELECT * FROM " . DB_PREFIX . "operation_logs ORDER BY created_at DESC LIMIT {$per_page} OFFSET {$offset}";
$logs = db_get_all($sql);

$total_pages = ceil($total / $per_page);
?>

<div class="page-header">
    <h2>📝 操作日志</h2>
</div>

<?php if (empty($logs)): ?>
<div class="alert alert-info">
    暂无操作日志
</div>
<?php else: ?>
<div class="card">
    <p class="text-muted" style="margin-bottom: 15px;">
        共 <?php echo $total; ?> 条操作记录
    </p>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户名</th>
                    <th>操作类型</th>
                    <th>操作对象</th>
                    <th>操作描述</th>
                    <th>IP地址</th>
                    <th>操作时间</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($log['username']); ?></strong></td>
                    <td>
                        <span class="status-badge info"><?php echo htmlspecialchars($log['action']); ?></span>
                    </td>
                    <td>
                        <?php if ($log['target_type']): ?>
                        <code><?php echo htmlspecialchars($log['target_type']); ?></code>
                        <?php if ($log['target_id']): ?>
                        #<?php echo $log['target_id']; ?>
                        <?php endif; ?>
                        <?php else: ?>
                        -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($log['description']): ?>
                        <?php echo htmlspecialchars($log['description']); ?>
                        <?php else: ?>
                        -
                        <?php endif; ?>
                    </td>
                    <td><code><?php echo htmlspecialchars($log['ip_address']); ?></code></td>
                    <td>
                        <strong><?php echo format_datetime($log['created_at']); ?></strong>
                        <br><small class="text-muted"><?php echo time_ago($log['created_at']); ?></small>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <div class="pagination-info">
            显示 <?php echo (($page - 1) * $per_page + 1); ?> - <?php echo min($page * $per_page, $total); ?> 条
        </div>
        <div class="pagination-links">
            <?php if ($page > 1): ?>
            <a href="?page=operations&page=<?php echo $page - 1; ?>">上一页</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <?php if ($i == $page): ?>
            <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?page=operations&page=<?php echo $i; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <a href="?page=operations&page=<?php echo $page + 1; ?>">下一页</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
