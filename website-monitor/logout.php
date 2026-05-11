<?php
/**
 * 用户退出登录
 */

define('IN_APP', true);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

session_start();

if (isset($_SESSION['admin_id'])) {
    add_operation_log($_SESSION['admin_id'], $_SESSION['admin_username'], 'logout', 'admin_users', $_SESSION['admin_id'], '用户退出登录');
}

do_logout();

safe_redirect('login.php');
