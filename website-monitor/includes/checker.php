<?php
/**
 * 网站检测类
 * PHP 5.6+ 兼容版本
 */

if (!defined('IN_APP')) {
    exit('Access Denied');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

class WebsiteChecker {
    
    private $timeout = 30;
    private $max_redirects = 3;
    private $user_agent = 'PHP Website Monitor/1.0';
    
    public function __construct() {
        $this->timeout = intval(load_config('check_timeout', 30));
        $this->max_redirects = intval(load_config('max_redirects', 3));
        $this->user_agent = load_config('user_agent', 'PHP Website Monitor/1.0');
    }
    
    /**
     * 检测单个网站
     * 
     * @param array $website 网站信息数组
     * @param string $check_type 检测类型: auto/manual
     * @return array 检测结果
     */
    public function check($website, $check_type = 'auto') {
        $result = array(
            'website_id' => $website['id'],
            'website_name' => $website['name'],
            'website_url' => $website['url'],
            'check_type' => $check_type,
            'status_code' => null,
            'response_time' => null,
            'response_size' => null,
            'response_content' => null,
            'error_code' => null,
            'error_message' => null,
            'is_success' => false,
            'check_time' => date('Y-m-d H:i:s')
        );
        
        $start_time = microtime(true);
        
        try {
            // 确保URL格式正确
            $url = ensure_url_protocol($website['url']);
            
            // 检查URL格式
            if (!is_valid_url($url)) {
                throw new Exception('Invalid URL format', 'INVALID_URL');
            }
            
            // 使用cURL进行HTTP请求
            $response = $this->http_request($url);
            
            $result['status_code'] = $response['http_code'];
            $result['response_time'] = microtime(true) - $start_time;
            $result['response_size'] = strlen($response['body']);
            $result['response_content'] = substr($response['body'], 0, 1000);
            $result['is_success'] = $this->is_success_response($response['http_code'], $response['body'], $website['check_keyword']);
            
            if (!$result['is_success']) {
                if ($response['http_code'] >= 400) {
                    $result['error_code'] = 'HTTP_ERROR';
                    $result['error_message'] = "HTTP Status: {$response['http_code']} " . get_status_text($response['http_code']);
                } elseif (!empty($website['check_keyword'])) {
                    $result['error_code'] = 'KEYWORD_NOT_FOUND';
                    $result['error_message'] = "Expected keyword '{$website['check_keyword']}' not found in response";
                } else {
                    $result['error_code'] = 'UNKNOWN_ERROR';
                    $result['error_message'] = 'Unknown check failure';
                }
            }
            
        } catch (Exception $e) {
            $result['response_time'] = microtime(true) - $start_time;
            $result['error_code'] = $e->getCode() ?: 'EXCEPTION';
            $result['error_message'] = $e->getMessage();
            $result['is_success'] = false;
        }
        
        return $result;
    }
    
    /**
     * HTTP请求
     * 
     * @param string $url 请求URL
     * @param int $redirects 当前重定向次数
     * @return array 响应结果
     */
    private function http_request($url, $redirects = 0) {
        if (!function_exists('curl_init')) {
            return $this->fsockopen_request($url);
        }
        
        $ch = curl_init();
        
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT => $this->user_agent,
            CURLOPT_HEADER => true,
            CURLOPT_NOBODY => false,
            CURLOPT_HTTPHEADER => array(
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language: zh-CN,zh;q=0.9,en;q=0.8'
            )
        ));
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        
        curl_close($ch);
        
        if ($errno !== 0) {
            throw new Exception($this->get_curl_error_message($errno, $error), $errno);
        }
        
        $headers = substr($response, 0, $header_size);
        $body = substr($response, $header_size);
        
        // 处理重定向
        if ($this->is_redirect($http_code) && $redirects < $this->max_redirects) {
            $location = $this->get_redirect_location($headers);
            if ($location) {
                // 处理相对URL
                if (!preg_match('/^https?:\/\//i', $location)) {
                    $parsed_url = parse_url($url);
                    $location = $parsed_url['scheme'] . '://' . $parsed_url['host'] . $location;
                }
                return $this->http_request($location, $redirects + 1);
            }
        }
        
        return array(
            'http_code' => $http_code,
            'headers' => $headers,
            'body' => $body
        );
    }
    
    /**
     * 使用fsockopen作为备选的HTTP请求方法
     * 
     * @param string $url 请求URL
     * @return array 响应结果
     */
    private function fsockopen_request($url) {
        $parsed_url = parse_url($url);
        
        $scheme = isset($parsed_url['scheme']) ? $parsed_url['scheme'] : 'http';
        $host = isset($parsed_url['host']) ? $parsed_url['host'] : '';
        $port = isset($parsed_url['port']) ? $parsed_url['port'] : ($scheme == 'https' ? 443 : 80);
        $path = isset($parsed_url['path']) ? $parsed_url['path'] : '/';
        $query = isset($parsed_url['query']) ? '?' . $parsed_url['query'] : '';
        
        $errno = 0;
        $errstr = '';
        
        $context = stream_context_create(array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false
            )
        ));
        
        $fp = @stream_socket_client(
            ($scheme == 'https' ? 'ssl://' : 'tcp://') . $host . ':' . $port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        
        if (!$fp) {
            throw new Exception("Connection failed: {$errstr}", $errno);
        }
        
        $request = "GET {$path}{$query} HTTP/1.1\r\n";
        $request .= "Host: {$host}\r\n";
        $request .= "User-Agent: {$this->user_agent}\r\n";
        $request .= "Accept: */*\r\n";
        $request .= "Connection: Close\r\n\r\n";
        
        fwrite($fp, $request);
        
        $response = '';
        while (!feof($fp)) {
            $response .= fgets($fp, 4096);
        }
        
        fclose($fp);
        
        // 分离响应头和响应体
        list($headers, $body) = explode("\r\n\r\n", $response, 2);
        
        // 解析HTTP状态码
        preg_match('/HTTP\/\d\.\d\s+(\d+)/i', $headers, $matches);
        $http_code = isset($matches[1]) ? intval($matches[1]) : 0;
        
        return array(
            'http_code' => $http_code,
            'headers' => $headers,
            'body' => $body
        );
    }
    
    /**
     * 判断是否为重定向状态码
     */
    private function is_redirect($http_code) {
        return in_array($http_code, array(301, 302, 303, 307, 308));
    }
    
    /**
     * 从响应头中获取Location
     */
    private function get_redirect_location($headers) {
        if (preg_match('/Location:\s*([^\r\n]+)/i', $headers, $matches)) {
            return trim($matches[1]);
        }
        return null;
    }
    
    /**
     * 判断是否为成功响应
     */
    private function is_success_response($http_code, $body, $keyword = null) {
        // HTTP状态码在200-399之间
        if ($http_code < 200 || $http_code >= 400) {
            return false;
        }
        
        // 检查关键词
        if (!empty($keyword)) {
            return stripos($body, $keyword) !== false;
        }
        
        return true;
    }
    
    /**
     * 获取cURL错误信息
     */
    private function get_curl_error_message($errno, $error) {
        $error_messages = array(
            CURLE_COULDNT_RESOLVE_HOST => 'Could not resolve host',
            CURLE_COULDNT_CONNECT => 'Could not connect to host',
            CURLE_OPERATION_TIMEOUTED => 'Operation timeout',
            CURLE_SSL_CONNECT_ERROR => 'SSL/TLS handshake failed',
            CURLE_GOT_NOTHING => 'No data received',
            CURLE_ABORTED_BY_CALLBACK => 'Request aborted'
        );
        
        if (isset($error_messages[$errno])) {
            return $error_messages[$errno] . ': ' . $error;
        }
        
        return 'Unknown error: ' . $error;
    }
    
    /**
     * 批量检测所有启用的网站
     * 
     * @param string $check_type 检测类型
     * @return array 检测结果汇总
     */
    public function check_all($check_type = 'auto') {
        $websites = get_websites(1); // 只检测启用状态的网站
        $results = array(
            'total' => count($websites),
            'success' => 0,
            'failed' => 0,
            'details' => array()
        );
        
        foreach ($websites as $website) {
            $result = $this->check($website, $check_type);
            $results['details'][] = $result;
            
            if ($result['is_success']) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
            
            // 更新网站状态
            $this->update_website_status($website['id'], $result);
            
            // 记录检测日志
            $this->log_check_result($result);
            
            // 如果检测失败,发送邮件通知
            if (!$result['is_success']) {
                $this->send_failure_notification($website, $result);
            }
        }
        
        $results['execution_time'] = microtime(true) - $start_time;
        
        return $results;
    }
    
    /**
     * 更新网站状态
     */
    private function update_website_status($website_id, $result) {
        $consecutive_failures = 0;
        
        if (!$result['is_success']) {
            $website = get_website($website_id);
            $consecutive_failures = intval($website['consecutive_failures']) + 1;
        }
        
        $update_data = array(
            'last_check_time' => $result['check_time'],
            'last_status_code' => $result['status_code'],
            'last_response_time' => $result['response_time'],
            'last_error' => $result['error_message'],
            'consecutive_failures' => $consecutive_failures,
            'total_checks' => 'total_checks + 1'
        );
        
        if ($result['is_success']) {
            $update_data['successful_checks'] = 'successful_checks + 1';
        }
        
        // 直接执行SQL更新,因为包含数学运算
        $sql = "UPDATE " . DB_PREFIX . "websites SET 
                last_check_time = '" . db_escape($result['check_time']) . "',
                last_status_code = " . (is_null($result['status_code']) ? 'NULL' : intval($result['status_code'])) . ",
                last_response_time = " . (is_null($result['response_time']) ? 'NULL' : floatval($result['response_time'])) . ",
                last_error = " . ($result['error_message'] ? "'" . db_escape($result['error_message']) . "'" : 'NULL') . ",
                consecutive_failures = " . intval($consecutive_failures) . ",
                total_checks = total_checks + 1" . 
                ($result['is_success'] ? ", successful_checks = successful_checks + 1" : "") . "
                WHERE id = " . intval($website_id);
        
        db_query($sql);
    }
    
    /**
     * 记录检测结果
     */
    private function log_check_result($result) {
        return add_check_log(array(
            'website_id' => $result['website_id'],
            'status_code' => $result['status_code'],
            'response_time' => $result['response_time'],
            'response_size' => $result['response_size'],
            'response_content' => $result['response_content'],
            'error_code' => $result['error_code'],
            'error_message' => $result['error_message'],
            'check_type' => $result['check_type'],
            'check_time' => $result['check_time']
        ));
    }
    
    /**
     * 发送失败通知邮件
     */
    private function send_failure_notification($website, $result) {
        $notification_enabled = load_config('notification_enabled', 1);
        
        if ($notification_enabled != 1) {
            return false;
        }
        
        $notification_on_failure = load_config('notification_on_failure', 1);
        
        if ($notification_on_failure != 1) {
            return false;
        }
        
        // 获取SMTP配置
        $smtp_config = get_smtp_config();
        
        if (empty($smtp_config)) {
            error_log('SMTP configuration not found');
            return false;
        }
        
        if (empty($smtp_config['notify_email'])) {
            error_log('Notification email not configured');
            return false;
        }
        
        // 发送邮件通知
        require_once __DIR__ . '/mailer.php';
        $mailer = new Mailer($smtp_config);
        
        $subject = "网站监测告警 - {$website['name']}";
        $body = $this->generate_failure_email_body($website, $result);
        
        $recipients = explode(',', $smtp_config['notify_email']);
        
        foreach ($recipients as $recipient) {
            $recipient = trim($recipient);
            if (!empty($recipient)) {
                $mail_result = $mailer->send($recipient, $subject, $body);
                
                log_email_sent(
                    $website['id'],
                    $recipient,
                    $subject,
                    $body,
                    $mail_result ? 'sent' : 'failed',
                    $mail_result ? '' : $mailer->get_error()
                );
            }
        }
        
        return true;
    }
    
    /**
     * 生成失败邮件内容
     */
    private function generate_failure_email_body($website, $result) {
        $html = '<html><head><meta charset="utf-8"></head><body>';
        $html .= '<h2 style="color: #d32f2f;">⚠️ 网站监测告警</h2>';
        $html .= '<p style="font-size: 14px;">检测到您的网站出现异常情况,请及时处理。</p>';
        
        $html .= '<table style="border-collapse: collapse; width: 100%; max-width: 600px;">';
        $html .= '<tr style="background-color: #f5f5f5;"><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">网站名称</td>';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd;">' . htmlspecialchars($website['name']) . '</td></tr>';
        
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">网站URL</td>';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd;"><a href="' . htmlspecialchars($website['url']) . '">' . htmlspecialchars($website['url']) . '</a></td></tr>';
        
        $html .= '<tr style="background-color: #f5f5f5;"><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">HTTP状态码</td>';
        $status_display = $result['status_code'] ? $result['status_code'] . ' (' . get_status_text($result['status_code']) . ')' : 'N/A';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd; color: #d32f2f;">' . $status_display . '</td></tr>';
        
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">响应时间</td>';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd;">' . format_response_time($result['response_time']) . '</td></tr>';
        
        $html .= '<tr style="background-color: #f5f5f5;"><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">错误类型</td>';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd;">' . htmlspecialchars($result['error_code']) . '</td></tr>';
        
        $html .= '<tr><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">错误详情</td>';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd; color: #d32f2f;">' . htmlspecialchars($result['error_message']) . '</td></tr>';
        
        $html .= '<tr style="background-color: #f5f5f5;"><td style="padding: 10px; border: 1px solid #ddd; font-weight: bold;">检测时间</td>';
        $html .= '<td style="padding: 10px; border: 1px solid #ddd;">' . $result['check_time'] . '</td></tr>';
        
        $html .= '</table>';
        
        $html .= '<p style="font-size: 12px; color: #666; margin-top: 20px;">';
        $html .= '此邮件由网站监测系统自动发送,请勿直接回复。<br>';
        $html .= '系统地址: ' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . '<br>';
        $html .= '发送时间: ' . date('Y-m-d H:i:s');
        $html .= '</p>';
        
        $html .= '</body></html>';
        
        return $html;
    }
    
    /**
     * 检测单个网站(静态方法,便于直接调用)
     * 
     * @param int $website_id 网站ID
     * @param string $check_type 检测类型
     * @return array
     */
    public static function check_website($website_id, $check_type = 'auto') {
        $checker = new self();
        $website = get_website($website_id);
        
        if (!$website) {
            return array(
                'success' => false,
                'message' => 'Website not found'
            );
        }
        
        $result = $checker->check($website, $check_type);
        
        return array(
            'success' => true,
            'result' => $result
        );
    }
    
    /**
     * 批量检测网站(静态方法)
     * 
     * @param string $check_type 检测类型
     * @return array
     */
    public static function check_all_websites($check_type = 'auto') {
        $checker = new self();
        return $checker->check_all($check_type);
    }
}
