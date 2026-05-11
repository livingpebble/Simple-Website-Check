<?php
/**
 * 网站检测API接口
 * 支持单个网站检测和批量检测
 * PHP 5.6+ 兼容版本
 */

define('IN_APP', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/checker.php';

header('Content-Type: application/json; charset=utf-8');

$response = array(
    'success' => false,
    'message' => '',
    'data' => array()
);

try {
    $website_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($website_id > 0) {
        $result = WebsiteChecker::check_website($website_id, 'manual');
        
        if ($result['success']) {
            $response['success'] = true;
            $response['message'] = 'Website check completed';
            $response['data'] = $result['result'];
        } else {
            $response['success'] = false;
            $response['message'] = $result['message'];
        }
        
    } else {
        $results = WebsiteChecker::check_all_websites('manual');
        
        $response['success'] = true;
        $response['message'] = 'All websites checked';
        $response['data'] = array(
            'total' => $results['total'],
            'success' => $results['success'],
            'failed' => $results['failed'],
            'execution_time' => $results['execution_time']
        );
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Check failed: ' . $e->getMessage();
    $response['data']['error_code'] = $e->getCode();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
