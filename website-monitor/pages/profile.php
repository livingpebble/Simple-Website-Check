<?php
if (!defined('IN_APP')) exit('Access Denied');

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'update_profile') {
        $nickname = isset($_POST['nickname']) ? trim($_POST['nickname']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        
        $data = array(
            'nickname' => $nickname ?: null,
            'email' => $email ?: null
        );
        
        if (db_update(DB_PREFIX . 'admin_users', $data, 'id = ' . intval($_SESSION['admin_id']))) {
            $_SESSION['admin_nickname'] = $nickname;
            $success_message = '个人信息更新成功!';
        } else {
            $error_message = '个人信息更新失败';
        }
        
    } elseif ($action === 'change_password') {
        $old_password = isset($_POST['old_password']) ? $_POST['old_password'] : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        
        if (empty($old_password)) {
            $error_message = '请输入原密码';
        } elseif (empty($new_password)) {
            $error_message = '请输入新密码';
        } elseif ($new_password !== $confirm_password) {
            $error_message = '两次输入的新密码不一致';
        } elseif (strlen($new_password) < 6) {
            $error_message = '新密码长度不能少于6位';
        } else {
            $result = change_password($_SESSION['admin_id'], $old_password, $new_password);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
        }
    }
}

$user = get_current_user();
?>

<div class="page-header">
    <h2>👤 个人设置</h2>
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
    <div class="card-header">
        <h3>👤 基本信息</h3>
    </div>
    <form method="POST" action="?page=profile">
        <input type="hidden" name="action" value="update_profile">
        <div class="form-group">
            <label for="username">用户名</label>
            <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
            <p class="help-text">用户名不可修改</p>
        </div>
        
        <div class="form-group">
            <label for="nickname">昵称</label>
            <input type="text" id="nickname" name="nickname" placeholder="输入昵称" value="<?php echo htmlspecialchars($user['nickname'] ?: ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="email">邮箱</label>
            <input type="email" id="email" name="email" placeholder="输入邮箱" value="<?php echo htmlspecialchars($user['email'] ?: ''); ?>">
        </div>
        
        <button type="submit" class="btn btn-success">💾 保存修改</button>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>🔐 修改密码</h3>
    </div>
    <form method="POST" action="?page=profile">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
            <label for="old_password">原密码</label>
            <input type="password" id="old_password" name="old_password" required placeholder="输入原密码">
        </div>
        
        <div class="form-group">
            <label for="new_password">新密码</label>
            <input type="password" id="new_password" name="new_password" required placeholder="输入新密码(至少6位)">
        </div>
        
        <div class="form-group">
            <label for="confirm_password">确认新密码</label>
            <input type="password" id="confirm_password" name="confirm_password" required placeholder="再次输入新密码">
        </div>
        
        <button type="submit" class="btn btn-success">🔒 修改密码</button>
    </form>
</div>
