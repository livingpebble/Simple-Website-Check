<?php
if (!defined('IN_APP')) exit('Access Denied');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$website = get_website($id);

if (!$website) {
    echo '<script>alert("网站不存在");window.location.href="?page=websites";</script>';
    exit;
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $url = isset($_POST['url']) ? trim($_POST['url']) : '';
    $check_keyword = isset($_POST['check_keyword']) ? trim($_POST['check_keyword']) : '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    
    if (empty($name)) {
        $error_message = '请输入网站名称';
    } elseif (empty($url)) {
        $error_message = '请输入网站URL';
    } else {
        $url = ensure_url_protocol($url);
        
        if (!is_valid_url($url)) {
            $error_message = '请输入有效的网站URL';
        } else {
            $data = array(
                'name' => $name,
                'url' => $url,
                'check_keyword' => $check_keyword ?: null,
                'status' => $status
            );
            
            if (update_website($id, $data)) {
                add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'update', 'websites', $id, '更新网站: ' . $name);
                $success_message = '网站更新成功!';
                echo '<script>alert("网站更新成功!");window.location.href="?page=websites";</script>';
            } else {
                $error_message = '网站更新失败,请重试';
            }
        }
    }
}
?>

<div class="page-header">
    <h2>✏️ 编辑网站</h2>
    <a href="?page=websites" class="btn">返回列表</a>
</div>

<?php if ($error_message): ?>
<div class="alert alert-danger">
    ⚠️ <?php echo htmlspecialchars($error_message); ?>
</div>
<?php endif; ?>

<?php if ($success_message): ?>
<div class="alert alert-success">
    ✅ <?php echo htmlspecialchars($success_message); ?>
</div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="?page=edit_website&id=<?php echo $id; ?>">
        <div class="form-group">
            <label for="name">网站名称 <span style="color: red;">*</span></label>
            <input type="text" id="name" name="name" required placeholder="例如: 我的网站" value="<?php echo htmlspecialchars($website['name']); ?>">
        </div>
        
        <div class="form-group">
            <label for="url">网站URL <span style="color: red;">*</span></label>
            <input type="url" id="url" name="url" required placeholder="例如: https://www.example.com" value="<?php echo htmlspecialchars($website['url']); ?>">
        </div>
        
        <div class="form-group">
            <label for="check_keyword">检测关键词 (可选)</label>
            <input type="text" id="check_keyword" name="check_keyword" placeholder="例如: 登录成功" value="<?php echo htmlspecialchars($website['check_keyword'] ?: ''); ?>">
            <p class="help-text">如果设置了关键词,系统会检查网页内容是否包含该关键词</p>
        </div>
        
        <div class="form-group">
            <label for="status">状态</label>
            <select id="status" name="status">
                <option value="1" <?php echo $website['status'] == 1 ? 'selected' : ''; ?>>启用监测</option>
                <option value="0" <?php echo $website['status'] == 0 ? 'selected' : ''; ?>>禁用监测</option>
            </select>
        </div>
        
        <div class="form-group">
            <h4>📊 检测统计</h4>
            <div class="stats-grid" style="margin-top: 15px;">
                <div class="stat-card">
                    <h3>总检测次数</h3>
                    <div class="number"><?php echo $website['total_checks']; ?></div>
                </div>
                <div class="stat-card success">
                    <h3>成功次数</h3>
                    <div class="number"><?php echo $website['successful_checks']; ?></div>
                </div>
                <div class="stat-card danger">
                    <h3>连续失败</h3>
                    <div class="number"><?php echo $website['consecutive_failures']; ?></div>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-success btn-lg">💾 保存修改</button>
            <a href="?page=websites" class="btn btn-secondary">取消</a>
        </div>
    </form>
</div>
