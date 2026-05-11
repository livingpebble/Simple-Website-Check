<?php
if (!defined('IN_APP')) exit('Access Denied');

$error_message = '';
$success_message = '';

$smtp_config = get_smtp_config();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $smtp_host = isset($_POST['smtp_host']) ? trim($_POST['smtp_host']) : '';
    $smtp_port = isset($_POST['smtp_port']) ? intval($_POST['smtp_port']) : 25;
    $smtp_username = isset($_POST['smtp_username']) ? trim($_POST['smtp_username']) : '';
    $smtp_password = isset($_POST['smtp_password']) ? $_POST['smtp_password'] : '';
    $smtp_secure = isset($_POST['smtp_secure']) ? trim($_POST['smtp_secure']) : '';
    $from_email = isset($_POST['from_email']) ? trim($_POST['from_email']) : '';
    $from_name = isset($_POST['from_name']) ? trim($_POST['from_name']) : '';
    $notify_email = isset($_POST['notify_email']) ? trim($_POST['notify_email']) : '';
    $enabled = isset($_POST['enabled']) ? intval($_POST['enabled']) : 1;
    
    if (empty($smtp_host)) {
        $error_message = '请输入SMTP服务器地址';
    } elseif (empty($smtp_username)) {
        $error_message = '请输入SMTP用户名';
    } elseif (empty($smtp_password)) {
        $error_message = '请输入SMTP密码';
    } elseif (empty($from_email)) {
        $error_message = '请输入发件人邮箱';
    } elseif (empty($notify_email)) {
        $error_message = '请输入通知邮箱';
    } else {
        $data = array(
            'smtp_host' => $smtp_host,
            'smtp_port' => $smtp_port,
            'smtp_username' => $smtp_username,
            'smtp_password' => $smtp_password,
            'smtp_secure' => $smtp_secure ?: null,
            'from_email' => $from_email,
            'from_name' => $from_name ?: null,
            'notify_email' => $notify_email,
            'enabled' => $enabled
        );
        
        if (save_smtp_config($data)) {
            add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'update', 'smtp_config', 0, '更新SMTP配置');
            $success_message = 'SMTP配置保存成功!';
            $smtp_config = get_smtp_config();
        } else {
            $error_message = '配置保存失败,请重试';
        }
    }
}
?>

<div class="page-header">
    <h2>📧 邮件配置</h2>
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
        <h3>📤 SMTP服务器配置</h3>
    </div>
    <form method="POST" action="?page=smtp_config">
        <div class="form-group">
            <label for="smtp_host">SMTP服务器地址 <span style="color: red;">*</span></label>
            <input type="text" id="smtp_host" name="smtp_host" required placeholder="例如: smtp.gmail.com 或 smtp.qq.com" value="<?php echo htmlspecialchars($smtp_config['smtp_host'] ?? ''); ?>">
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="smtp_port">SMTP端口 <span style="color: red;">*</span></label>
                <input type="number" id="smtp_port" name="smtp_port" required placeholder="25" value="<?php echo intval($smtp_config['smtp_port'] ?? 25); ?>">
                <p class="help-text">常用端口: 25(SMTP), 465(SSL), 587(TLS)</p>
            </div>
            
            <div class="form-group">
                <label for="smtp_secure">加密方式</label>
                <select id="smtp_secure" name="smtp_secure">
                    <option value="">无</option>
                    <option value="ssl" <?php echo (isset($smtp_config['smtp_secure']) && $smtp_config['smtp_secure'] == 'ssl') ? 'selected' : ''; ?>>SSL</option>
                    <option value="tls" <?php echo (isset($smtp_config['smtp_secure']) && $smtp_config['smtp_secure'] == 'tls') ? 'selected' : ''; ?>>TLS</option>
                </select>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="smtp_username">SMTP用户名 <span style="color: red;">*</span></label>
                <input type="text" id="smtp_username" name="smtp_username" required placeholder="your-email@example.com" value="<?php echo htmlspecialchars($smtp_config['smtp_username'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="smtp_password">SMTP密码 <span style="color: red;">*</span></label>
                <input type="password" id="smtp_password" name="smtp_password" required placeholder="输入SMTP密码" value="<?php echo htmlspecialchars($smtp_config['smtp_password'] ?? ''); ?>">
                <p class="help-text">QQ邮箱需要使用授权码,不是登录密码</p>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="from_email">发件人邮箱 <span style="color: red;">*</span></label>
                <input type="email" id="from_email" name="from_email" required placeholder="noreply@example.com" value="<?php echo htmlspecialchars($smtp_config['from_email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="from_name">发件人名称</label>
                <input type="text" id="from_name" name="from_name" placeholder="网站监测系统" value="<?php echo htmlspecialchars($smtp_config['from_name'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="notify_email">告警通知邮箱 <span style="color: red;">*</span></label>
            <input type="email" id="notify_email" name="notify_email" required placeholder="admin@example.com" value="<?php echo htmlspecialchars($smtp_config['notify_email'] ?? ''); ?>">
            <p class="help-text">接收网站异常告警的邮箱地址,多个邮箱用逗号分隔</p>
        </div>
        
        <div class="form-group">
            <label>
                <input type="checkbox" name="enabled" value="1" <?php echo (!isset($smtp_config['enabled']) || $smtp_config['enabled'] == 1) ? 'checked' : ''; ?>>
                启用邮件通知功能
            </label>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-success btn-lg">💾 保存配置</button>
        </div>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>🧪 测试邮件发送</h3>
    </div>
    <div class="form-group">
        <label for="test_email">测试邮箱地址</label>
        <div style="display: flex; gap: 10px; align-items: center;">
            <input type="email" id="test_email" placeholder="输入测试邮箱地址" style="flex: 1;" value="<?php echo htmlspecialchars($smtp_config['notify_email'] ?? ''); ?>">
            <button class="btn btn-test-mail">📧 发送测试邮件</button>
        </div>
        <p class="help-text">点击按钮发送测试邮件到指定邮箱,验证SMTP配置是否正确</p>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>📚 常用邮箱SMTP配置参考</h3>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>邮箱服务</th>
                    <th>SMTP服务器</th>
                    <th>端口(SSL)</th>
                    <th>端口(TLS)</th>
                    <th>备注</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>QQ邮箱</strong></td>
                    <td><code>smtp.qq.com</code></td>
                    <td>465</td>
                    <td>587</td>
                    <td>需要开启SMTP服务并使用授权码</td>
                </tr>
                <tr>
                    <td><strong>163邮箱</strong></td>
                    <td><code>smtp.163.com</code></td>
                    <td>465</td>
                    <td>587</td>
                    <td>需要开启SMTP服务</td>
                </tr>
                <tr>
                    <td><strong>Gmail</strong></td>
                    <td><code>smtp.gmail.com</code></td>
                    <td>465</td>
                    <td>587</td>
                    <td>需要开启"允许不够安全的应用"</td>
                </tr>
                <tr>
                    <td><strong>企业邮箱</strong></td>
                    <td><code>smtp.exmail.qq.com</code></td>
                    <td>465</td>
                    <td>587</td>
                    <td>腾讯企业邮</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
