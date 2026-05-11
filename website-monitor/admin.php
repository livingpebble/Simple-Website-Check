<?php
/**
 * 管理后台入口文件
 * PHP 5.6+ 兼容版本
 */

define('IN_APP', true);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

session_start();

if (!check_login()) {
    safe_redirect('login.php');
}

$site_name = load_config('site_name', '网站监测系统');
$current_user = get_current_user();

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

$allowed_pages = array(
    'dashboard',
    'websites',
    'add_website',
    'edit_website',
    'check_logs',
    'smtp_config',
    'settings',
    'profile',
    'operations'
);

if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

$page_file = __DIR__ . '/pages/' . $page . '.php';

if (!file_exists($page_file)) {
    $page = 'dashboard';
    $page_file = __DIR__ . '/pages/' . $page . '.php';
}

$stats = get_website_stats();
$recent_logs = get_check_logs(null, 20);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($site_name); ?> - 管理后台</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f5f5f5;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .header-right a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .header-right a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .sidebar {
            width: 250px;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-right: 20px;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 15px;
            color: #333;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover {
            background: #f0f0f0;
            color: #667eea;
        }
        
        .sidebar-menu a.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .main-content {
            flex: 1;
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .page-header h2 {
            font-size: 24px;
            color: #333;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .stat-card.success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            box-shadow: 0 4px 15px rgba(17, 153, 142, 0.3);
        }
        
        .stat-card.danger {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            box-shadow: 0 4px 15px rgba(235, 51, 73, 0.3);
        }
        
        .stat-card.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            box-shadow: 0 4px 15px rgba(240, 147, 251, 0.3);
        }
        
        .stat-card h3 {
            font-size: 14px;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th,
        table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        table th {
            background: #f9f9f9;
            font-weight: 600;
            color: #333;
        }
        
        table tr:hover {
            background: #f9f9f9;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: transform 0.2s;
            font-size: 14px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-badge.online {
            background: #e6f7e6;
            color: #28a745;
        }
        
        .status-badge.offline {
            background: #fee;
            color: #dc3545;
        }
        
        .status-badge.unknown {
            background: #f0f0f0;
            color: #666;
        }
        
        .actions {
            display: flex;
            gap: 5px;
        }
        
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                margin-right: 0;
                margin-bottom: 20px;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?php echo htmlspecialchars($site_name); ?></h1>
        <div class="header-right">
            <span>欢迎, <?php echo htmlspecialchars($current_user['nickname'] ?: $current_user['username']); ?></span>
            <a href="?page=profile">个人设置</a>
            <a href="logout.php">退出登录</a>
        </div>
    </div>
    
    <div class="container">
        <div class="sidebar">
            <ul class="sidebar-menu">
                <li>
                    <a href="?page=dashboard" class="<?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                        📊 数据概览
                    </a>
                </li>
                <li>
                    <a href="?page=websites" class="<?php echo $page === 'websites' || $page === 'add_website' || $page === 'edit_website' ? 'active' : ''; ?>">
                        🌐 网站管理
                    </a>
                </li>
                <li>
                    <a href="?page=check_logs" class="<?php echo $page === 'check_logs' ? 'active' : ''; ?>">
                        📋 检测记录
                    </a>
                </li>
                <li>
                    <a href="?page=smtp_config" class="<?php echo $page === 'smtp_config' ? 'active' : ''; ?>">
                        📧 邮件配置
                    </a>
                </li>
                <li>
                    <a href="?page=settings" class="<?php echo $page === 'settings' ? 'active' : ''; ?>">
                        ⚙️ 系统设置
                    </a>
                </li>
                <li>
                    <a href="?page=operations" class="<?php echo $page === 'operations' ? 'active' : ''; ?>">
                        📝 操作日志
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="main-content">
            <?php include($page_file); ?>
        </div>
    </div>
    
    <script src="js/main.js"></script>
</body>
</html>
