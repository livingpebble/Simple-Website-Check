<?php
/**
 * 邮件发送类
 * PHP 5.6+ 兼容版本,支持SMTP发送邮件
 */

if (!defined('IN_APP')) {
    exit('Access Denied');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

class Mailer {
    
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $smtp_secure;
    private $from_email;
    private $from_name;
    private $reply_email;
    private $last_error = '';
    
    public function __construct($config = array()) {
        if (!empty($config)) {
            $this->smtp_host = $config['smtp_host'];
            $this->smtp_port = isset($config['smtp_port']) ? intval($config['smtp_port']) : 25;
            $this->smtp_username = $config['smtp_username'];
            $this->smtp_password = $config['smtp_password'];
            $this->smtp_secure = isset($config['smtp_secure']) ? strtolower($config['smtp_secure']) : null;
            $this->from_email = $config['from_email'];
            $this->from_name = isset($config['from_name']) ? $config['from_name'] : '';
            $this->reply_email = isset($config['reply_email']) ? $config['reply_email'] : $config['from_email'];
        }
    }
    
    /**
     * 发送邮件
     * 
     * @param string|array $to 收件人邮箱,多个用逗号分隔或数组
     * @param string $subject 邮件主题
     * @param string $body 邮件正文(支持HTML)
     * @param bool $is_html 是否为HTML邮件
     * @return bool
     */
    public function send($to, $subject, $body, $is_html = true) {
        if (empty($this->smtp_host)) {
            $this->last_error = 'SMTP configuration is empty';
            return false;
        }
        
        if (empty($to)) {
            $this->last_error = 'Recipient email is empty';
            return false;
        }
        
        if (empty($subject)) {
            $this->last_error = 'Email subject is empty';
            return false;
        }
        
        if (is_array($to)) {
            $to = implode(',', $to);
        }
        
        $to = str_replace("\r\n", ',', $to);
        $to = str_replace("\n", ',', $to);
        $to = explode(',', $to);
        $to = array_map('trim', $to);
        $to = array_filter($to);
        
        if (empty($to)) {
            $this->last_error = 'No valid recipient email';
            return false;
        }
        
        $to = $to[0];
        
        $errno = 0;
        $errstr = '';
        
        $protocol = ($this->smtp_secure == 'ssl') ? 'ssl' : 'tcp';
        $host = ($this->smtp_secure == 'ssl') ? 'ssl://' . $this->smtp_host : $this->smtp_host;
        
        $socket = @stream_socket_client(
            $host . ':' . $this->smtp_port,
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT
        );
        
        if (!$socket) {
            $this->last_error = "Connection failed: {$errstr} ({$errno})";
            return false;
        }
        
        stream_set_timeout($socket, 30);
        
        $response = $this->read_response($socket);
        if (!$this->is_success_code($response)) {
            $this->last_error = 'Failed to connect to SMTP server: ' . $response;
            fclose($socket);
            return false;
        }
        
        $local_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        
        $this->send_command($socket, "HELO {$local_host}\r\n");
        $response = $this->read_response($socket);
        
        if (!$this->is_success_code($response)) {
            $this->last_error = 'SMTP HELO command failed: ' . $response;
            fclose($socket);
            return false;
        }
        
        if ($this->smtp_secure == 'tls') {
            $this->send_command($socket, "STARTTLS\r\n");
            $response = $this->read_response($socket);
            
            if (!$this->is_success_code($response)) {
                $this->last_error = 'STARTTLS command failed: ' . $response;
                fclose($socket);
                return false;
            }
            
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            
            $this->send_command($socket, "HELO {$local_host}\r\n");
            $response = $this->read_response($socket);
            
            if (!$this->is_success_code($response)) {
                $this->last_error = 'SMTP HELO after TLS failed: ' . $response;
                fclose($socket);
                return false;
            }
        }
        
        if (!empty($this->smtp_username) && !empty($this->smtp_password)) {
            $this->send_command($socket, "AUTH LOGIN\r\n");
            $response = $this->read_response($socket);
            
            if (!$this->is_success_code($response)) {
                $this->last_error = 'SMTP AUTH LOGIN failed: ' . $response;
                fclose($socket);
                return false;
            }
            
            $this->send_command($socket, base64_encode($this->smtp_username) . "\r\n");
            $response = $this->read_response($socket);
            
            if (!$this->is_success_code($response)) {
                $this->last_error = 'SMTP username authentication failed: ' . $response;
                fclose($socket);
                return false;
            }
            
            $this->send_command($socket, base64_encode($this->smtp_password) . "\r\n");
            $response = $this->read_response($socket);
            
            if (!$this->is_success_code($response)) {
                $this->last_error = 'SMTP password authentication failed: ' . $response;
                fclose($socket);
                return false;
            }
        }
        
        $from_email = $this->from_email;
        $this->send_command($socket, "MAIL FROM:<{$from_email}>\r\n");
        $response = $this->read_response($socket);
        
        if (!$this->is_success_code($response)) {
            $this->last_error = 'SMTP MAIL FROM command failed: ' . $response;
            fclose($socket);
            return false;
        }
        
        $this->send_command($socket, "RCPT TO:<{$to}>\r\n");
        $response = $this->read_response($socket);
        
        if (!$this->is_success_code($response)) {
            $this->last_error = 'SMTP RCPT TO command failed: ' . $response;
            fclose($socket);
            return false;
        }
        
        $this->send_command($socket, "DATA\r\n");
        $response = $this->read_response($socket);
        
        if (!$this->is_success_code($response)) {
            $this->last_error = 'SMTP DATA command failed: ' . $response;
            fclose($socket);
            return false;
        }
        
        $subject = $this->encode_header($subject);
        $from_name = $this->encode_header($this->from_name);
        
        $headers = array();
        $headers[] = "From: {$from_name} <{$from_email}>";
        $headers[] = "Reply-To: {$this->reply_email}";
        $headers[] = "To: {$to}";
        $headers[] = "Subject: {$subject}";
        $headers[] = "MIME-Version: 1.0";
        
        if ($is_html) {
            $headers[] = "Content-Type: text/html; charset=UTF-8";
        } else {
            $headers[] = "Content-Type: text/plain; charset=UTF-8";
        }
        
        $headers[] = "X-Mailer: PHP Website Monitor";
        $headers[] = "Date: " . date('r');
        
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n";
        
        $this->send_command($socket, $message);
        $response = $this->read_response($socket);
        
        fclose($socket);
        
        if (!$this->is_success_code($response)) {
            $this->last_error = 'SMTP message sending failed: ' . $response;
            return false;
        }
        
        return true;
    }
    
    /**
     * 发送命令
     */
    private function send_command($socket, $command) {
        fwrite($socket, $command);
    }
    
    /**
     * 读取服务器响应
     */
    private function read_response($socket) {
        $response = '';
        while (!feof($socket)) {
            $line = fgets($socket, 512);
            $response .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $response;
    }
    
    /**
     * 判断响应码是否为成功
     */
    private function is_success_code($response) {
        return preg_match('/^[23]\d{2}/', $response);
    }
    
    /**
     * 编码邮件头
     */
    private function encode_header($str) {
        if (preg_match('/[^\x20-\x7E]/', $str)) {
            $str = '=?UTF-8?B?' . base64_encode($str) . '?=';
        }
        return $str;
    }
    
    /**
     * 获取最后错误信息
     */
    public function get_error() {
        return $this->last_error;
    }
    
    /**
     * 测试SMTP连接
     */
    public function test_connection() {
        $errno = 0;
        $errstr = '';
        
        $host = ($this->smtp_secure == 'ssl' ? 'ssl://' : '') . $this->smtp_host;
        
        $socket = @stream_socket_client(
            $host . ':' . $this->smtp_port,
            $errno,
            $errstr,
            10,
            STREAM_CLIENT_CONNECT
        );
        
        if (!$socket) {
            $this->last_error = "Connection failed: {$errstr} ({$errno})";
            return false;
        }
        
        stream_set_timeout($socket, 5);
        
        $response = $this->read_response($socket);
        fclose($socket);
        
        if (!$this->is_success_code($response)) {
            $this->last_error = 'Failed to connect to SMTP server: ' . $response;
            return false;
        }
        
        return true;
    }
    
    /**
     * 发送测试邮件
     */
    public function send_test_email($to) {
        $site_name = load_config('site_name', '网站监测系统');
        
        $subject = "{$site_name} - 邮件配置测试";
        
        $body = '<html><head><meta charset="utf-8"></head><body>';
        $body .= '<h2>邮件配置测试成功!</h2>';
        $body .= '<p>如果您收到这封邮件,说明SMTP邮件配置正确。</p>';
        $body .= '<p>配置信息:</p>';
        $body .= '<ul>';
        $body .= '<li>SMTP服务器: ' . htmlspecialchars($this->smtp_host) . '</li>';
        $body .= '<li>SMTP端口: ' . htmlspecialchars($this->smtp_port) . '</li>';
        $body .= '<li>加密方式: ' . htmlspecialchars($this->smtp_secure ?: '无') . '</li>';
        $body .= '<li>发件人: ' . htmlspecialchars($this->from_email) . '</li>';
        $body .= '<li>发送时间: ' . date('Y-m-d H:i:s') . '</li>';
        $body .= '</ul>';
        $body .= '</body></html>';
        
        return $this->send($to, $subject, $body);
    }
}
