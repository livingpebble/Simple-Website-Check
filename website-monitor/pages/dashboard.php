<?php
if (!defined('IN_APP')) exit('Access Denied');

$site_name = load_config('site_name', '网站监测系统');
$cron_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/pages/cron.php';
?>

<div class="page-header">
    <h2>📊 数据概览</h2>
    <button class="btn btn-success btn-check-all" onclick="return false;">🚀 立即检测所有网站</button>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <h3>总网站数</h3>
        <div class="number"><?php echo intval($stats['total_websites']); ?></div>
        <div class="label">已配置监测网站</div>
    </div>
    
    <div class="stat-card success">
        <h3>在线网站</h3>
        <div class="number"><?php echo intval($stats['online_websites']); ?></div>
        <div class="label">正常响应</div>
    </div>
    
    <div class="stat-card danger">
        <h3>离线网站</h3>
        <div class="number"><?php echo intval($stats['offline_websites']); ?></div>
        <div class="label">异常或未检测</div>
    </div>
    
    <div class="stat-card info">
        <h3>平均响应时间</h3>
        <div class="number"><?php echo format_response_time($stats['avg_response_time']); ?></div>
        <div class="label">所有网站平均</div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>📋 定时任务配置</h3>
    </div>
    <div class="form-group">
        <label>宝塔面板定时任务访问链接:</label>
        <div style="display: flex; gap: 10px; align-items: center;">
            <input type="text" id="cron_url" value="<?php echo htmlspecialchars($cron_url); ?>" readonly style="flex: 1; background: #f9f9f9;">
            <button class="btn btn-sm" onclick="copyCronUrl()">复制链接</button>
        </div>
        <p class="help-text">将此链接添加到宝塔面板的定时任务,选择"访问URL"类型,设置执行周期(建议5分钟)。</p>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">
        <h3>🔔 最近检测记录</h3>
        <a href="?page=check_logs" class="btn btn-sm">查看更多</a>
    </div>
    
    <?php if (empty($recent_logs)): ?>
    <p class="text-muted text-center">暂无检测记录</p>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>网站名称</th>
                    <th>网站URL</th>
                    <th>状态码</th>
                    <th>响应时间</th>
                    <th>检测时间</th>
                    <th>状态</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_logs as $log): ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['website_name']); ?></td>
                    <td><a href="<?php echo htmlspecialchars($log['website_url']); ?>" target="_blank"><?php echo htmlspecialchars($log['website_url']); ?></a></td>
                    <td>
                        <?php if ($log['status_code']): ?>
                        <span class="status-badge <?php echo $log['status_code'] >= 200 && $log['status_code'] < 400 ? 'online' : 'offline'; ?>">
                            <?php echo $log['status_code']; ?>
                        </span>
                        <?php else: ?>
                        <span class="status-badge offline">失败</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo format_response_time($log['response_time']); ?></td>
                    <td><?php echo time_ago($log['check_time']); ?></td>
                    <td>
                        <?php if ($log['status_code'] && $log['status_code'] >= 200 && $log['status_code'] < 400): ?>
                        <span class="status-badge online">在线</span>
                        <?php else: ?>
                        <span class="status-badge offline">离线</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function copyCronUrl() {
    var copyText = document.getElementById("cron_url");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    document.execCommand("copy");
    alert("链接已复制到剪贴板!");
}
</script>
