<?php
/**
 * 公共函数库
 * PHP 5.6+ 兼容版本
 */

if (!defined('IN_APP')) {
    exit('Access Denied');
}

require_once __DIR__ . '/../config/database.php';

/**
 * 加载配置文件
 */
function load_config($key, $default = null) {
    static $configs = array();
    
    if (empty($configs)) {
        $sql = "SELECT setting_key, setting_value FROM " . DB_PREFIX . "settings WHERE autoload = 1";
        $rows = db_get_all($sql);
        
        foreach ($rows as $row) {
            $configs[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    return isset($configs[$key]) ? $configs[$key] : $default;
}

/**
 * 保存配置
 */
function save_config($key, $value) {
    $exists = db_get_one("SELECT id FROM " . DB_PREFIX . "settings WHERE setting_key = '" . db_escape($key) . "'");
    
    if ($exists) {
        return db_update(DB_PREFIX . 'settings', array('setting_value' => $value), "setting_key = '" . db_escape($key) . "'");
    } else {
        return db_insert(DB_PREFIX . 'settings', array(
            'setting_key' => $key,
            'setting_value' => $value
        )) !== false;
    }
}

/**
 * 获取SMTP配置
 */
function get_smtp_config() {
    $config = db_get_one("SELECT * FROM " . DB_PREFIX . "smtp_config WHERE enabled = 1 LIMIT 1");
    return $config ? $config : array();
}

/**
 * 保存SMTP配置
 */
function save_smtp_config($data) {
    $exists = db_get_one("SELECT id FROM " . DB_PREFIX . "smtp_config LIMIT 1");
    
    if ($exists) {
        return db_update(DB_PREFIX . 'smtp_config', $data, 'id = ' . intval($exists['id']));
    } else {
        return db_insert(DB_PREFIX . 'smtp_config', $data) !== false;
    }
}

/**
 * 获取网站列表
 */
function get_websites($status = null) {
    $where = '1=1';
    
    if ($status !== null) {
        $where .= " AND status = " . intval($status);
    }
    
    $sql = "SELECT * FROM " . DB_PREFIX . "websites WHERE {$where} ORDER BY id DESC";
    return db_get_all($sql);
}

/**
 * 获取单个网站信息
 */
function get_website($id) {
    $sql = "SELECT * FROM " . DB_PREFIX . "websites WHERE id = " . intval($id);
    return db_get_one($sql);
}

/**
 * 添加网站
 */
function add_website($data) {
    return db_insert(DB_PREFIX . 'websites', $data) !== false;
}

/**
 * 更新网站
 */
function update_website($id, $data) {
    return db_update(DB_PREFIX . 'websites', $data, 'id = ' . intval($id));
}

/**
 * 删除网站
 */
function delete_website($id) {
    return db_delete(DB_PREFIX . 'websites', 'id = ' . intval($id));
}

/**
 * 获取网站检测记录
 */
function get_check_logs($website_id = null, $limit = 100, $offset = 0) {
    $where = '1=1';
    
    if ($website_id !== null) {
        $where .= " AND cl.website_id = " . intval($website_id);
    }
    
    $sql = "SELECT cl.*, w.name as website_name, w.url as website_url 
            FROM " . DB_PREFIX . "check_logs cl 
            LEFT JOIN " . DB_PREFIX . "websites w ON cl.website_id = w.id 
            WHERE {$where} 
            ORDER BY cl.check_time DESC 
            LIMIT " . intval($limit) . " OFFSET " . intval($offset);
    return db_get_all($sql);
}

/**
 * 记录检测日志
 */
function add_check_log($data) {
    return db_insert(DB_PREFIX . 'check_logs', $data) !== false;
}

/**
 * 获取网站统计信息
 */
function get_website_stats() {
    $sql = "SELECT 
                COUNT(*) as total_websites,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active_websites,
                SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as inactive_websites,
                SUM(CASE WHEN last_status_code >= 200 AND last_status_code < 400 THEN 1 ELSE 0 END) as online_websites,
                SUM(CASE WHEN last_status_code IS NULL OR last_status_code = 0 OR last_status_code >= 400 THEN 1 ELSE 0 END) as offline_websites,
                AVG(last_response_time) as avg_response_time
            FROM " . DB_PREFIX . "websites";
    return db_get_one($sql);
}

/**
 * 记录操作日志
 */
function add_operation_log($user_id, $username, $action, $target_type = '', $target_id = 0, $description = '') {
    return db_insert(DB_PREFIX . 'operation_logs', array(
        'user_id' => $user_id,
        'username' => $username,
        'action' => $action,
        'target_type' => $target_type,
        'target_id' => $target_id,
        'description' => $description,
        'ip_address' => get_client_ip(),
        'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''
    )) !== false;
}

/**
 * 获取客户端IP地址
 */
function get_client_ip() {
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    } elseif (isset($_SERVER['HTTP_CLIENT_IP']) && !empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['REMOTE_ADDR']) && !empty($_SERVER['REMOTE_ADDR'])) {
        return $_SERVER['REMOTE_ADDR'];
    }
    return 'unknown';
}

/**
 * 用户认证 - 验证登录
 */
function check_login() {
    if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
        return false;
    }
    
    if ($_SESSION['admin_id'] <= 0 || empty($_SESSION['admin_username'])) {
        return false;
    }
    
    return true;
}

/**
 * 获取当前登录用户信息
 */
function get_current_user() {
    if (!check_login()) {
        return null;
    }
    
    $sql = "SELECT id, username, nickname, email FROM " . DB_PREFIX . "admin_users WHERE id = " . intval($_SESSION['admin_id']) . " AND status = 1";
    return db_get_one($sql);
}

/**
 * 用户登录
 */
function do_login($username, $password) {
    $username = trim($username);
    $password = trim($password);
    
    if (empty($username) || empty($password)) {
        return array('success' => false, 'message' => '用户名和密码不能为空');
    }
    
    $sql = "SELECT * FROM " . DB_PREFIX . "admin_users WHERE username = '" . db_escape($username) . "' AND status = 1";
    $user = db_get_one($sql);
    
    if (!$user) {
        return array('success' => false, 'message' => '用户不存在或已被禁用');
    }
    
    // 验证密码 (MD5加密)
    $password_hash = md5($password);
    if ($password_hash !== $user['password']) {
        return array('success' => false, 'message' => '密码错误');
    }
    
    // 更新登录信息
    db_update(DB_PREFIX . 'admin_users', array(
        'last_login_time' => date('Y-m-d H:i:s'),
        'last_login_ip' => get_client_ip(),
        'login_count' => $user['login_count'] + 1
    ), 'id = ' . intval($user['id']));
    
    // 设置Session
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_nickname'] = $user['nickname'];
    $_SESSION['login_time'] = time();
    
    return array('success' => true, 'message' => '登录成功', 'user' => $user);
}

/**
 * 用户登出
 */
function do_logout() {
    session_unset();
    session_destroy();
    return true;
}

/**
 * 修改密码
 */
function change_password($user_id, $old_password, $new_password) {
    $user = db_get_one("SELECT password FROM " . DB_PREFIX . "admin_users WHERE id = " . intval($user_id));
    
    if (!$user) {
        return array('success' => false, 'message' => '用户不存在');
    }
    
    if (md5($old_password) !== $user['password']) {
        return array('success' => false, 'message' => '原密码错误');
    }
    
    if (strlen($new_password) < 6) {
        return array('success' => false, 'message' => '新密码长度不能少于6位');
    }
    
    $result = db_update(DB_PREFIX . 'admin_users', array(
        'password' => md5($new_password)
    ), 'id = ' . intval($user_id));
    
    if ($result) {
        return array('success' => true, 'message' => '密码修改成功');
    } else {
        return array('success' => false, 'message' => '密码修改失败');
    }
}

/**
 * 格式化时间
 */
function format_datetime($datetime, $format = 'Y-m-d H:i:s') {
    if (empty($datetime) || $datetime == '0000-00-00 00:00:00') {
        return '-';
    }
    
    if (is_numeric($datetime)) {
        return date($format, $datetime);
    }
    
    return date($format, strtotime($datetime));
}

/**
 * 相对时间显示
 */
function time_ago($datetime) {
    if (empty($datetime) || $datetime == '0000-00-00 00:00:00') {
        return '从未';
    }
    
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 0) {
        return '未来';
    } elseif ($diff < 60) {
        return $diff . '秒前';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . '分钟前';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . '小时前';
    } elseif ($diff < 2592000) {
        return floor($diff / 86400) . '天前';
    } else {
        return format_datetime($datetime, 'Y-m-d');
    }
}

/**
 * 格式化响应时间
 */
function format_response_time($seconds) {
    if ($seconds === null || $seconds === '') {
        return '-';
    }
    
    if ($seconds < 1) {
        return round($seconds * 1000, 2) . ' ms';
    } else {
        return round($seconds, 3) . ' 秒';
    }
}

/**
 * 获取HTTP状态码描述
 */
function get_status_text($status_code) {
    $status_codes = array(
        200 => 'OK',
        201 => 'Created',
        204 => 'No Content',
        301 => 'Moved Permanently',
        302 => 'Found',
        304 => 'Not Modified',
        400 => 'Bad Request',
        401 => 'Unauthorized',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        408 => 'Request Timeout',
        429 => 'Too Many Requests',
        500 => 'Internal Server Error',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout'
    );
    
    return isset($status_codes[$status_code]) ? $status_codes[$status_code] : 'Unknown';
}

/**
 * 判断网站是否在线
 */
function is_online($status_code) {
    return $status_code !== null && $status_code >= 200 && $status_code < 400;
}

/**
 * 获取状态颜色
 */
function get_status_color($status_code) {
    if ($status_code === null || $status_code === 0) {
        return 'red';
    } elseif ($status_code >= 200 && $status_code < 300) {
        return 'green';
    } elseif ($status_code >= 300 && $status_code < 400) {
        return 'blue';
    } elseif ($status_code >= 400 && $status_code < 500) {
        return 'orange';
    } else {
        return 'red';
    }
}

/**
 * 清理过期日志
 */
function cleanup_old_logs($days = 30) {
    if ($days <= 0) {
        return 0;
    }
    
    $before_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
    $sql = "DELETE FROM " . DB_PREFIX . "check_logs WHERE check_time < '" . db_escape($before_date) . "'";
    
    db_query($sql);
    return mysqli_affected_rows(get_database());
}

/**
 * JSON响应输出
 */
function json_response($success, $message = '', $data = array()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => $success,
        'message' => $message,
        'data' => $data
    ));
    exit;
}

/**
 * 检查是否需要清理旧日志
 */
function check_and_cleanup_logs() {
    if (load_config('auto_cleanup_logs', 0) == 1) {
        $retention_days = intval(load_config('log_retention_days', 30));
        cleanup_old_logs($retention_days);
    }
}

/**
 * 记录邮件发送日志
 */
function log_email_sent($website_id, $recipient_email, $subject, $body, $status, $error = '') {
    return db_insert(DB_PREFIX . 'email_logs', array(
        'website_id' => $website_id,
        'recipient_email' => $recipient_email,
        'subject' => $subject,
        'body' => $body,
        'status' => $status,
        'error_message' => $error,
        'sent_at' => $status == 'sent' ? date('Y-m-d H:i:s') : null
    )) !== false;
}

/**
 * 验证URL格式
 */
function is_valid_url($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * 添加协议头
 */
function ensure_url_protocol($url) {
    $url = trim($url);
    
    if (empty($url)) {
        return '';
    }
    
    if (!preg_match('/^https?:\/\//i', $url)) {
        $url = 'http://' . $url;
    }
    
    return $url;
}

/**
 * 安全重定向
 */
function safe_redirect($url) {
    if (headers_sent()) {
        echo '<script>window.location.href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
    } else {
        header('Location: ' . $url);
    }
    exit;
}

/**
 * XSS过滤
 */
function xss_filter($str) {
    if (is_array($str)) {
        foreach ($str as $key => $value) {
            $str[$key] = xss_filter($value);
        }
        return $str;
    }
    
    $str = htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    return $str;
}

/**
 * 分页函数
 */
function pagination($total, $page, $per_page, $base_url) {
    $total_pages = ceil($total / $per_page);
    $page = max(1, min($page, $total_pages));
    
    $html = '<div class="pagination">';
    
    if ($total_pages <= 1) {
        $html .= '<span class="page-info">共 ' . $total . ' 条记录</span>';
        $html .= '</div>';
        return $html;
    }
    
    $html .= '<span class="page-info">共 ' . $total . ' 条记录，第 ' . $page . '/' . $total_pages . ' 页</span>';
    $html .= '<div class="page-links">';
    
    // 首页
    if ($page > 1) {
        $html .= '<a href="' . $base_url . '&page=1">首页</a>';
        $html .= '<a href="' . $base_url . '&page=' . ($page - 1) . '">上一页</a>';
    }
    
    // 页码
    $start = max(1, $page - 2);
    $end = min($total_pages, $page + 2);
    
    if ($start > 1) {
        $html .= '<span class="ellipsis">...</span>';
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $page) {
            $html .= '<span class="current">' . $i . '</span>';
        } else {
            $html .= '<a href="' . $base_url . '&page=' . $i . '">' . $i . '</a>';
        }
    }
    
    if ($end < $total_pages) {
        $html .= '<span class="ellipsis">...</span>';
    }
    
    // 尾页
    if ($page < $total_pages) {
        $html .= '<a href="' . $base_url . '&page=' . ($page + 1) . '">下一页</a>';
        $html .= '<a href="' . $base_url . '&page=' . $total_pages . '">尾页</a>';
    }
    
    $html .= '</div></div>';
    
    return $html;
}
