<?php
/**
 * 数据库安装向导
 * 访问此文件进行数据库初始化
 */

define('IN_APP', true);

require_once __DIR__ . '/config/database.php';

$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 2) {
    $db_host = isset($_POST['db_host']) ? trim($_POST['db_host']) : 'localhost';
    $db_port = isset($_POST['db_port']) ? trim($_POST['db_port']) : '3306';
    $db_name = isset($_POST['db_name']) ? trim($_POST['db_name']) : 'website_monitor';
    $db_user = isset($_POST['db_user']) ? trim($_POST['db_user']) : 'root';
    $db_pass = isset($_POST['db_pass']) ? $_POST['db_pass'] : '';
    
    $config_content = "<?php
/**
 * 数据库配置文件
 */

if (!defined('IN_APP')) {
    exit('Access Denied');
}

define('DB_HOST', '{$db_host}');
define('DB_PORT', '{$db_port}');
define('DB_NAME', '{$db_name}');
define('DB_USER', '{$db_user}');
define('DB_PASS', '{$db_pass}');
define('DB_PREFIX', '');
define('DB_CHARSET', 'utf8mb4');
define('DB_DEBUG', false);
define('DB_TIMEOUT', 5);

/**
 * 获取数据库连接(单例模式)
 */
function &get_database() {
    static \$db = null;
    
    if (\$db === null) {
        \$db = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        
        if (!\$db) {
            if (DB_DEBUG) {
                die('数据库连接失败: ' . mysqli_connect_error());
            } else {
                die('数据库连接失败,请检查配置文件');
            }
        }
        
        mysqli_set_charset(\$db, DB_CHARSET);
    }
    
    return \$db;
}

/**
 * 执行SQL查询
 */
function db_query(\$sql, \$return_last_id = false) {
    \$db = get_database();
    \$result = mysqli_query(\$db, \$sql);
    
    if (!\$result) {
        if (DB_DEBUG) {
            error_log('SQL Error: ' . mysqli_error(\$db) . ' - SQL: ' . \$sql);
        }
        return false;
    }
    
    if (\$return_last_id) {
        return mysqli_insert_id(\$db);
    }
    
    return \$result;
}

/**
 * 获取单条记录
 */
function db_get_one(\$sql) {
    \$result = db_query(\$sql);
    
    if (!\$result) {
        return null;
    }
    
    \$row = mysqli_fetch_assoc(\$result);
    mysqli_free_result(\$result);
    
    return \$row;
}

/**
 * 获取所有记录
 */
function db_get_all(\$sql) {
    \$result = db_query(\$sql);
    
    if (!\$result) {
        return array();
    }
    
    \$rows = array();
    while (\$row = mysqli_fetch_assoc(\$result)) {
        \$rows[] = \$row;
    }
    mysqli_free_result(\$result);
    
    return \$rows;
}

/**
 * 插入数据
 */
function db_insert(\$table, \$data) {
    \$fields = array();
    \$values = array();
    
    foreach (\$data as \$key => \$value) {
        \$fields[] = '\`\$key\`';
        
        if (\$value === null) {
            \$values[] = 'NULL';
        } elseif (is_int(\$value) || is_float(\$value)) {
            \$values[] = \$value;
        } else {
            \$values[] = \"'\" . db_escape(\$value) . \"'\";
        }
    }
    
    \$sql = \"INSERT INTO \`{\$table}\` (\" . implode(', ', \$fields) . \") VALUES (\" . implode(', ', \$values) . \")\";
    
    return db_query(\$sql, true);
}

/**
 * 更新数据
 */
function db_update(\$table, \$data, \$where) {
    \$sets = array();
    
    foreach (\$data as \$key => \$value) {
        if (\$value === null) {
            \$sets[] = \"\`{\$key}\` = NULL\";
        } elseif (is_int(\$value) || is_float(\$value)) {
            \$sets[] = \"\`{\$key}\` = \" . \$value;
        } else {
            \$sets[] = \"\`{\$key}\` = '\" . db_escape(\$value) . \"'\";
        }
    }
    
    \$where_sql = '';
    if (is_array(\$where)) {
        \$conditions = array();
        foreach (\$where as \$key => \$value) {
            if (\$value === null) {
                \$conditions[] = \"\`{\$key}\` IS NULL\";
            } elseif (is_int(\$value) || is_float(\$value)) {
                \$conditions[] = \"\`{\$key}\` = \" . \$value;
            } else {
                \$conditions[] = \"\`{\$key}\` = '\" . db_escape(\$value) . \"'\";
            }
        }
        \$where_sql = implode(' AND ', \$conditions);
    } else {
        \$where_sql = \$where;
    }
    
    \$sql = \"UPDATE \`{\$table}\` SET \" . implode(', ', \$sets) . \" WHERE \" . \$where_sql;
    
    return db_query(\$sql) !== false;
}

/**
 * 删除数据
 */
function db_delete(\$table, \$where) {
    \$where_sql = '';
    if (is_array(\$where)) {
        \$conditions = array();
        foreach (\$where as \$key => \$value) {
            if (\$value === null) {
                \$conditions[] = \"\`{\$key}\` IS NULL\";
            } elseif (is_int(\$value) || is_float(\$value)) {
                \$conditions[] = \"\`{\$key}\` = \" . \$value;
            } else {
                \$conditions[] = \"\`{\$key}\` = '\" . db_escape(\$value) . \"'\";
            }
        }
        \$where_sql = implode(' AND ', \$conditions);
    } else {
        \$where_sql = \$where;
    }
    
    \$sql = \"DELETE FROM \`{\$table}\` WHERE \" . \$where_sql;
    
    return db_query(\$sql) !== false;
}

/**
 * 转义字符串
 */
function db_escape(\$str) {
    \$db = get_database();
    return mysqli_real_escape_string(\$db, \$str);
}

/**
 * 获取记录总数
 */
function db_count(\$table, \$where = '1=1') {
    \$sql = \"SELECT COUNT(*) AS total FROM \`{\$table}\` WHERE {\$where}\";
    \$row = db_get_one(\$sql);
    return \$row ? intval(\$row['total']) : 0;
}

/**
 * 获取最后执行的SQL错误
 */
function db_error() {
    \$db = get_database();
    return mysqli_error(\$db);
}
";
    
    $result = file_put_contents(__DIR__ . '/config/database.php', $config_content);
    
    if ($result) {
        $step = 3;
    } else {
        $error = '配置文件写入失败，请检查目录权限';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 3) {
    $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, '', DB_PORT);
    
    if (!$conn) {
        $error = '数据库连接失败: ' . mysqli_connect_error();
    } else {
        $sql_content = file_get_contents(__DIR__ . '/sql/install.sql');
        
        $sqls = explode(';', $sql_content);
        
        mysqli_query($conn, "SET NAMES utf8mb4");
        
        $create_db_sql = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        if (!mysqli_query($conn, $create_db_sql)) {
            $error = '创建数据库失败: ' . mysqli_error($conn);
        } else {
            mysqli_select_db($conn, DB_NAME);
            
            $success_tables = 0;
            $failed_tables = array();
            
            $table_patterns = array(
                'admin_users', 'websites', 'check_logs', 'smtp_config',
                'settings', 'email_logs', 'operation_logs'
            );
            
            foreach ($table_patterns as $table) {
                $pattern = '/DROP TABLE IF EXISTS [`"\']?' . $table . '[`"\']?;/i';
                $matched = false;
                
                foreach ($sqls as $sql) {
                    $sql = trim($sql);
                    if (preg_match($pattern, $sql)) {
                        if (mysqli_query($conn, $sql)) {
                            $success_tables++;
                        } else {
                            $failed_tables[] = $table;
                        }
                        $matched = true;
                        break;
                    }
                }
                
                if (!$matched) {
                    $create_sql = '';
                    foreach ($sqls as $sql) {
                        $sql = trim($sql);
                        if (stripos($sql, 'CREATE TABLE') !== false && stripos($sql, $table) !== false) {
                            $create_sql = $sql;
                            break;
                        }
                    }
                    
                    if ($create_sql && mysqli_query($conn, $create_sql)) {
                        $success_tables++;
                    } elseif ($create_sql) {
                        $failed_tables[] = $table;
                    }
                }
            }
            
            foreach ($sqls as $sql) {
                $sql = trim($sql);
                if (!empty($sql) && stripos($sql, 'INSERT INTO') !== false && stripos($sql, 'admin_users') !== false) {
                    mysqli_query($conn, $sql);
                }
                if (!empty($sql) && stripos($sql, 'INSERT INTO') !== false && stripos($sql, 'settings') !== false) {
                    mysqli_query($conn, $sql);
                }
            }
            
            if (empty($error)) {
                $step = 4;
                $success = '数据库安装成功！已创建 ' . $success_tables . ' 个数据表';
            } else {
                $error = '部分数据表创建失败: ' . implode(', ', $failed_tables);
            }
        }
        
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库安装向导 - 网站监测系统</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .installer {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 600px;
        }
        .installer h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        .installer p {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
        }
        .step {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .step-item {
            flex: 1;
            text-align: center;
            padding: 15px;
            background: #f0f0f0;
            color: #999;
            border-radius: 5px;
            margin: 0 5px;
        }
        .step-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .step-item.completed {
            background: #28a745;
            color: white;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }
        .alert-success {
            background: #e6f7e6;
            color: #28a745;
            border-left: 4px solid #28a745;
        }
        .info {
            background: #e6f7ff;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #007bff;
        }
        .info h3 {
            margin-bottom: 10px;
            color: #007bff;
        }
        .info ul {
            margin-left: 20px;
            line-height: 1.8;
        }
    </style>
</head>
<body>
    <div class="installer">
        <h1>🔧 数据库安装向导</h1>
        <p>网站监测系统 - 初始化配置</p>
        
        <div class="step">
            <div class="step-item <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">1. 环境检测</div>
            <div class="step-item <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">2. 数据库配置</div>
            <div class="step-item <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">3. 安装数据库</div>
            <div class="step-item <?php echo $step >= 4 ? 'active' : ''; ?>">4. 完成</div>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
        <div class="info">
            <h3>📋 安装前检查</h3>
            <ul>
                <li>✅ PHP版本: <?php echo PHP_VERSION; ?></li>
                <li>✅ MySQLi扩展: <?php echo extension_loaded('mysqli') ? '已安装' : '未安装'; ?></li>
                <li>✅ cURL扩展: <?php echo extension_loaded('curl') ? '已安装' : '未安装'; ?></li>
                <li>✅ config目录可写: <?php echo is_writable(__DIR__ . '/config') ? '是' : '否'; ?></li>
            </ul>
            <p style="margin-top: 15px; color: #666;">所有检查项通过后，点击下方按钮继续安装。</p>
        </div>
        
        <form method="GET">
            <input type="hidden" name="step" value="2">
            <button type="submit" class="btn">下一步: 配置数据库 →</button>
        </form>
        <?php endif; ?>
        
        <?php if ($step == 2): ?>
        <form method="POST">
            <div class="form-group">
                <label>数据库主机</label>
                <input type="text" name="db_host" value="localhost" required>
            </div>
            
            <div class="form-group">
                <label>数据库端口</label>
                <input type="text" name="db_port" value="3306" required>
            </div>
            
            <div class="form-group">
                <label>数据库名称</label>
                <input type="text" name="db_name" value="website_monitor" required>
            </div>
            
            <div class="form-group">
                <label>数据库用户名</label>
                <input type="text" name="db_user" value="root" required>
            </div>
            
            <div class="form-group">
                <label>数据库密码</label>
                <input type="password" name="db_pass" placeholder="输入数据库密码">
            </div>
            
            <button type="submit" class="btn">保存配置并继续 →</button>
        </form>
        <?php endif; ?>
        
        <?php if ($step == 3): ?>
        <div class="info">
            <h3>🔄 正在安装...</h3>
            <p>正在创建数据库和数据表，请稍候...</p>
        </div>
        
        <form method="POST">
            <button type="submit" class="btn">开始安装数据库 →</button>
        </form>
        <?php endif; ?>
        
        <?php if ($step == 4): ?>
        <div class="alert alert-success">
            <h3>🎉 安装完成!</h3>
            <p>数据库安装成功，现在可以开始使用系统了。</p>
        </div>
        
        <div class="info">
            <h3>📋 后续步骤</h3>
            <ul>
                <li>1. 访问 <a href="login.php">登录页面</a></li>
                <li>2. 使用默认账户登录: <strong>admin / admin123</strong></li>
                <li>3. 首次登录后请立即修改密码</li>
                <li>4. 配置SMTP邮件服务</li>
                <li>5. 添加要监测的网站</li>
                <li>6. 配置宝塔面板定时任务</li>
            </ul>
        </div>
        
        <a href="login.php" class="btn">前往登录页面 →</a>
        <?php endif; ?>
    </div>
</body>
</html>
