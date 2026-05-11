<?php
if (!defined('IN_APP')) exit('Access Denied');

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site_name = isset($_POST['site_name']) ? trim($_POST['site_name']) : '网站监测系统';
    $check_timeout = isset($_POST['check_timeout']) ? intval($_POST['check_timeout']) : 30;
    $check_interval = isset($_POST['check_interval']) ? intval($_POST['check_interval']) : 5;
    $notification_enabled = isset($_POST['notification_enabled']) ? intval($_POST['notification_enabled']) : 1;
    $notification_on_failure = isset($_POST['notification_on_failure']) ? intval($_POST['notification_on_failure']) : 1;
    $log_retention_days = isset($_POST['log_retention_days']) ? intval($_POST['log_retention_days']) : 30;
    $auto_cleanup_logs = isset($_POST['auto_cleanup_logs']) ? intval($_POST['auto_cleanup_logs']) : 1;
    
    $configs = array(
        'site_name' => $site_name,
        'check_timeout' => $check_timeout,
        'check_interval' => $check_interval,
        'notification_enabled' => $notification_enabled,
        'notification_on_failure' => $notification_on_failure,
        'log_retention_days' => $log_retention_days,
        'auto_cleanup_logs' => $auto_cleanup_logs
    );
    
    foreach ($configs as $key => $value) {
        save_config($key, $value);
    }
    
    add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'update', 'settings', 0, '更新系统设置');
    $success_message = '系统设置保存成功!';
}

$cron_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/pages/cron.php';
?>

<div class="page-header">
    <h2>⚙️ 系统设置</h2>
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
        <h3>🌐 基本设置</h3>
    </div>
    <form method="POST" action="?page=settings">
        <div class="form-group">
            <label for="site_name">网站名称</label>
            <input type="text" id="site_name" name="site_name" placeholder="网站监测系统" value="<?php echo htmlspecialchars(load_config('site_name', '网站监测系统')); ?>">
        </div>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>🔍 检测设置</h3>
    </div>
    <form method="POST" action="?page=settings">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="check_timeout">检测超时时间 (秒)</label>
                <input type="number" id="check_timeout" name="check_timeout" min="5" max="120" value="<?php echo intval(load_config('check_timeout', 30)); ?>">
                <p class="help-text">网站检测超时时间,范围: 5-120秒</p>
            </div>
            
            <div class="form-group">
                <label for="check_interval">检测间隔 (分钟)</label>
                <input type="number" id="check_interval" name="check_interval" min="0" max="1440" value="<?php echo intval(load_config('check_interval', 5)); ?>">
                <p class="help-text">自动检测的间隔时间,0表示禁用</p>
            </div>
        </div>
        
        <button type="submit" class="btn btn-success">💾 保存设置</button>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>🔔 通知设置</h3>
    </div>
    <form method="POST" action="?page=settings">
        <div class="form-group">
            <label>
                <input type="checkbox" name="notification_enabled" value="1" <?php echo load_config('notification_enabled', 1) == 1 ? 'checked' : ''; ?>>
                启用邮件通知功能
            </label>
        </div>
        
        <div class="form-group">
            <label>
                <input type="checkbox" name="notification_on_failure" value="1" <?php echo load_config('notification_on_failure', 1) == 1 ? 'checked' : ''; ?>>
                检测失败时发送邮件通知
            </label>
        </div>
        
        <button type="submit" class="btn btn-success">💾 保存设置</button>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>📋 日志设置</h3>
    </div>
    <form method="POST" action="?page=settings">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label for="log_retention_days">日志保留天数</label>
                <input type="number" id="log_retention_days" name="log_retention_days" min="0" max="365" value="<?php echo intval(load_config('log_retention_days', 30)); ?>">
                <p class="help-text">检测日志保留天数,0表示永久保留</p>
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="auto_cleanup_logs" value="1" <?php echo load_config('auto_cleanup_logs', 1) == 1 ? 'checked' : ''; ?>>
                    自动清理过期日志
                </label>
            </div>
        </div>
        
        <button type="submit" class="btn btn-success">💾 保存设置</button>
    </form>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>⏰ 定时任务配置</h3>
    </div>
    <div class="form-group">
        <label>宝塔面板定时任务访问链接:</label>
        <div style="display: flex; gap: 10px; align-items: center;">
            <input type="text" value="<?php echo htmlspecialchars($cron_url); ?>" readonly style="flex: 1; background: #f9f9f9;">
            <button class="btn btn-sm" onclick="copyUrl()">复制链接</button>
        </div>
        <p class="help-text">将此链接添加到宝塔面板的定时任务,选择"访问URL"类型。</p>
    </div>
    
    <div class="form-group">
        <h4>配置步骤:</h4>
        <ol style="margin-left: 20px; line-height: 2;">
            <li>登录宝塔面板</li>
            <li>进入"计划任务"菜单</li>
            <li>添加新任务,选择任务类型为"访问URL"</li>
            <li>在URL输入框中粘贴上面的链接</li>
            <li>设置执行周期(建议5分钟或更短)</li>
            <li>保存任务即可</li>
        </ol>
    </div>
</div>

<script>
function copyUrl() {
    var copyText = document.querySelector('input[readonly]');
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    alert("链接已复制到剪贴板!");
}
</script>
