<?php
if (!defined('IN_APP')) exit('Access Denied');

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

$website_id = isset($_GET['website_id']) ? intval($_GET['website_id']) : null;
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$where = '1=1';
if ($website_id) {
    $where .= " AND cl.website_id = " . intval($website_id);
}
if ($start_date) {
    $where .= " AND cl.check_time >= '" . db_escape($start_date) . "'";
}
if ($end_date) {
    $where .= " AND cl.check_time <= '" . db_escape($end_date) . "'";
}

$total_sql = "SELECT COUNT(*) as total FROM " . DB_PREFIX . "check_logs cl WHERE {$where}";
$total_result = db_get_one($total_sql);
$total = $total_result ? $total_result['total'] : 0;

$sql = "SELECT cl.*, w.name as website_name, w.url as website_url 
        FROM " . DB_PREFIX . "check_logs cl 
        LEFT JOIN " . DB_PREFIX . "websites w ON cl.website_id = w.id 
        WHERE {$where} 
        ORDER BY cl.check_time DESC 
        LIMIT {$per_page} OFFSET {$offset}";

$logs = db_get_all($sql);
$websites = get_websites();

$total_pages = ceil($total / $per_page);
?>

<div class="page-header">
    <h2>📋 检测记录</h2>
    <button class="btn btn-sm btn-danger" onclick="cleanupLogs()">🗑️ 清理旧日志</button>
</div>

<div class="card">
    <div class="card-header">
        <h3>🔍 筛选条件</h3>
    </div>
    <form method="GET" action="">
        <input type="hidden" name="page" value="check_logs">
        <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>网站</label>
                <select name="website_id" style="width: 200px;">
                    <option value="">全部网站</option>
                    <?php foreach ($websites as $site): ?>
                    <option value="<?php echo $site['id']; ?>" <?php echo $website_id == $site['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($site['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label>开始日期</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" style="width: 150px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label>结束日期</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" style="width: 150px;">
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <button type="submit" class="btn">🔍 搜索</button>
                <a href="?page=check_logs" class="btn btn-secondary">重置</a>
            </div>
        </div>
    </form>
</div>

<?php if (empty($logs)): ?>
<div class="alert alert-info">
    暂无检测记录
</div>
<?php else: ?>
<div class="card">
    <p class="text-muted" style="margin-bottom: 15px;">
        共找到 <?php echo $total; ?> 条记录
    </p>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>网站</th>
                    <th>状态码</th>
                    <th>响应时间</th>
                    <th>响应大小</th>
                    <th>错误信息</th>
                    <th>检测时间</th>
                    <th>类型</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($log['website_name']); ?></strong>
                        <br><small><a href="<?php echo htmlspecialchars($log['website_url']); ?>" target="_blank"><?php echo htmlspecialchars(mb_substr($log['website_url'], 0, 30)); ?>...</a></small>
                    </td>
                    <td>
                        <?php if ($log['status_code']): ?>
                        <span class="status-badge <?php echo is_online($log['status_code']) ? 'online' : 'offline'; ?>">
                            <?php echo $log['status_code']; ?>
                        </span>
                        <?php else: ?>
                        <span class="status-badge offline">失败</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo format_response_time($log['response_time']); ?></td>
                    <td>
                        <?php if ($log['response_size']): ?>
                        <?php echo number_format($log['response_size']); ?> 字节
                        <?php else: ?>
                        -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($log['error_message']): ?>
                        <span class="text-danger" title="<?php echo htmlspecialchars($log['error_message']); ?>">
                            <?php echo htmlspecialchars(mb_substr($log['error_message'], 0, 30)); ?>
                            <?php if (strlen($log['error_message']) > 30) echo '...'; ?>
                        </span>
                        <?php else: ?>
                        <span class="text-success">正常</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo format_datetime($log['check_time']); ?></strong>
                        <br><small class="text-muted"><?php echo time_ago($log['check_time']); ?></small>
                    </td>
                    <td>
                        <?php if ($log['check_type'] == 'auto'): ?>
                        <span class="status-badge info">自动</span>
                        <?php else: ?>
                        <span class="status-badge warning">手动</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <div class="pagination-info">
            显示 <?php echo (($page - 1) * $per_page + 1); ?> - <?php echo min($page * $per_page, $total); ?> 条,共 <?php echo $total; ?> 条
        </div>
        <div class="pagination-links">
            <?php if ($page > 1): ?>
            <a href="?page=check_logs&page=<?php echo $page - 1; ?>&website_id=<?php echo $website_id; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">上一页</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <?php if ($i == $page): ?>
            <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?page=check_logs&page=<?php echo $i; ?>&website_id=<?php echo $website_id; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <a href="?page=check_logs&page=<?php echo $page + 1; ?>&website_id=<?php echo $website_id; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">下一页</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
function cleanupLogs() {
    var days = prompt('请输入要保留的天数(0表示全部删除):', '30');
    if (days === null) return;
    
    if (confirm('确定要清理 ' + days + ' 天之前的日志吗?此操作不可恢复。')) {
        window.location.href = '?page=check_logs&action=cleanup&days=' + days;
    }
}

<?php
if (isset($_GET['action']) && $_GET['action'] === 'cleanup') {
    $days = isset($_GET['days']) ? intval($_GET['days']) : 30;
    
    if ($days == 0) {
        db_query("DELETE FROM " . DB_PREFIX . "check_logs");
        $deleted = mysqli_affected_rows(get_database());
    } else {
        $before_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        db_query("DELETE FROM " . DB_PREFIX . "check_logs WHERE check_time < '" . db_escape($before_date) . "'");
        $deleted = mysqli_affected_rows(get_database());
    }
    
    add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'cleanup', 'check_logs', 0, '清理了 ' . $deleted . ' 条检测日志');
    
    echo "alert('已清理 {$deleted} 条日志');";
    echo "window.location.href='?page=check_logs';";
}
?>
</script>
