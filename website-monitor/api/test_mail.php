<?php
/**
 * 测试邮件发送API接口
 * PHP 5.6+ 兼容版本
 */

define('IN_APP', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

header('Content-Type: application/json; charset=utf-8');

$response = array(
    'success' => false,
    'message' => '',
    'data' => array()
);

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method', 405);
    }
    
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    if (empty($email)) {
        throw new Exception('Email address is required', 400);
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format', 400);
    }
    
    $smtp_config = get_smtp_config();
    
    if (empty($smtp_config)) {
        throw new Exception('SMTP configuration not found', 404);
    }
    
    if (empty($smtp_config['smtp_host']) || empty($smtp_config['smtp_username']) || empty($smtp_config['smtp_password'])) {
        throw new Exception('SMTP configuration is incomplete', 400);
    }
    
    $mailer = new Mailer($smtp_config);
    
    if ($mailer->send_test_email($email)) {
        $response['success'] = true;
        $response['message'] = 'Test email sent successfully';
        
        log_email_sent(0, $email, 'SMTP Configuration Test', 'Test email sent successfully', 'sent', '');
        
    } else {
        throw new Exception('Failed to send test email: ' . $mailer->get_error(), 500);
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
    $response['data']['error_code'] = $e->getCode();
    
    if ($e->getCode() !== 400 && $e->getCode() !== 404) {
        error_log('Test mail API error: ' . $e->getMessage());
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
