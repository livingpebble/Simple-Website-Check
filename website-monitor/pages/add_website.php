<?php
if (!defined('IN_APP')) exit('Access Denied');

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
            
            if (add_website($data)) {
                $website_id = db_get_one("SELECT LAST_INSERT_ID() as id");
                add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'add', 'websites', $website_id['id'], '添加网站: ' . $name);
                $success_message = '网站添加成功!';
                echo '<script>alert("网站添加成功!");window.location.href="?page=websites";</script>';
            } else {
                $error_message = '网站添加失败,请重试';
            }
        }
    }
}
?>

<div class="page-header">
    <h2>➕ 添加网站</h2>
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
    <form method="POST" action="?page=add_website">
        <div class="form-group">
            <label for="name">网站名称 <span style="color: red;">*</span></label>
            <input type="text" id="name" name="name" required placeholder="例如: 我的网站" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            <p class="help-text">为网站设置一个容易识别的名称</p>
        </div>
        
        <div class="form-group">
            <label for="url">网站URL <span style="color: red;">*</span></label>
            <input type="url" id="url" name="url" required placeholder="例如: https://www.example.com" value="<?php echo isset($_POST['url']) ? htmlspecialchars($_POST['url']) : ''; ?>">
            <p class="help-text">输入要监测的网站地址,支持HTTP和HTTPS</p>
        </div>
        
        <div class="form-group">
            <label for="check_keyword">检测关键词 (可选)</label>
            <input type="text" id="check_keyword" name="check_keyword" placeholder="例如: 登录成功" value="<?php echo isset($_POST['check_keyword']) ? htmlspecialchars($_POST['check_keyword']) : ''; ?>">
            <p class="help-text">如果设置了关键词,系统会检查网页内容是否包含该关键词</p>
        </div>
        
        <div class="form-group">
            <label for="status">状态</label>
            <select id="status" name="status">
                <option value="1" <?php echo (!isset($_POST['status']) || $_POST['status'] == 1) ? 'selected' : ''; ?>>启用监测</option>
                <option value="0" <?php echo (isset($_POST['status']) && $_POST['status'] == 0) ? 'selected' : ''; ?>>禁用监测</option>
            </select>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-success btn-lg">💾 保存网站</button>
            <a href="?page=websites" class="btn btn-secondary">取消</a>
        </div>
    </form>
</div>
