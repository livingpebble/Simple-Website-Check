<?php
/**
 * 定时任务执行入口
 * 用于宝塔面板定时任务GET访问
 * PHP 5.6+ 兼容版本
 */

define('IN_APP', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/checker.php';

header('Content-Type: application/json; charset=utf-8');

$start_time = microtime(true);

try {
    check_and_cleanup_logs();
    
    $results = WebsiteChecker::check_all_websites('auto');
    
    $execution_time = microtime(true) - $start_time;
    
    $response = array(
        'success' => true,
        'message' => 'Website check completed',
        'timestamp' => date('Y-m-d H:i:s'),
        'execution_time' => round($execution_time, 3),
        'total_websites' => $results['total'],
        'successful_checks' => $results['success'],
        'failed_checks' => $results['failed'],
        'details' => array()
    );
    
    foreach ($results['details'] as $detail) {
        $response['details'][] = array(
            'website_id' => $detail['website_id'],
            'website_name' => $detail['website_name'],
            'website_url' => $detail['website_url'],
            'status_code' => $detail['status_code'],
            'response_time' => $detail['response_time'],
            'is_success' => $detail['is_success'],
            'error_message' => $detail['error_message']
        );
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    $execution_time = microtime(true) - $start_time;
    
    $response = array(
        'success' => false,
        'message' => 'Check execution failed: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s'),
        'execution_time' => round($execution_time, 3),
        'error_code' => $e->getCode()
    );
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    
    error_log('Website monitor cron error: ' . $e->getMessage());
}
