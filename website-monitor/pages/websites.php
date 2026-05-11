<?php
if (!defined('IN_APP')) exit('Access Denied');

$websites = get_websites();
?>

<div class="page-header">
    <h2>🌐 网站管理</h2>
    <a href="?page=add_website" class="btn btn-success">+ 添加网站</a>
</div>

<?php if (empty($websites)): ?>
<div class="alert alert-info">
    暂无监测网站,请点击"添加网站"按钮开始配置。
</div>
<a href="?page=add_website" class="btn btn-success">+ 添加第一个网站</a>
<?php else: ?>
<div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>网站名称</th>
                <th>网站URL</th>
                <th>检测关键词</th>
                <th>最后检测时间</th>
                <th>状态码</th>
                <th>响应时间</th>
                <th>状态</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($websites as $website): ?>
            <tr>
                <td><?php echo $website['id']; ?></td>
                <td><strong><?php echo htmlspecialchars($website['name']); ?></strong></td>
                <td>
                    <a href="<?php echo htmlspecialchars($website['url']); ?>" target="_blank" title="<?php echo htmlspecialchars($website['url']); ?>">
                        <?php echo htmlspecialchars(mb_substr($website['url'], 0, 40)); ?>
                        <?php if (strlen($website['url']) > 40) echo '...'; ?>
                    </a>
                </td>
                <td>
                    <?php if ($website['check_keyword']): ?>
                    <code><?php echo htmlspecialchars($website['check_keyword']); ?></code>
                    <?php else: ?>
                    <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($website['last_check_time']): ?>
                    <?php echo time_ago($website['last_check_time']); ?>
                    <?php else: ?>
                    <span class="text-muted">从未检测</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($website['last_status_code']): ?>
                    <span class="status-badge <?php echo is_online($website['last_status_code']) ? 'online' : 'offline'; ?>">
                        <?php echo $website['last_status_code']; ?>
                    </span>
                    <?php else: ?>
                    <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td><?php echo format_response_time($website['last_response_time']); ?></td>
                <td>
                    <?php if ($website['status'] == 1): ?>
                    <span class="status-badge active">启用</span>
                    <?php else: ?>
                    <span class="status-badge disabled">禁用</span>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <button class="btn btn-sm btn-check" data-id="<?php echo $website['id']; ?>">检测</button>
                    <a href="?page=edit_website&id=<?php echo $website['id']; ?>" class="btn btn-sm">编辑</a>
                    <a href="?page=websites&action=delete&id=<?php echo $website['id']; ?>" 
                       class="btn btn-sm btn-danger btn-delete" 
                       data-name="<?php echo htmlspecialchars($website['name']); ?>">删除</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $website = get_website($id);
    
    if ($website) {
        if (delete_website($id)) {
            add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'delete', 'websites', $id, '删除网站: ' . $website['name']);
            echo '<script>alert("删除成功");window.location.href="?page=websites";</script>';
        } else {
            echo '<script>alert("删除失败");</script>';
        }
    }
}
?>
