-- ============================================
-- 网站监测程序数据库安装脚本
-- 适用于 MySQL 5.7+
-- ============================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- 创建数据库
-- ----------------------------
DROP DATABASE IF EXISTS `website_monitor`;
CREATE DATABASE `website_monitor` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `website_monitor`;

-- ----------------------------
-- 表1: 管理员用户表 (admin_users)
-- ----------------------------
DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '用户ID',
    `username` VARCHAR(50) NOT NULL COMMENT '用户名',
    `password` VARCHAR(64) NOT NULL COMMENT '密码(MD5加密)',
    `nickname` VARCHAR(100) DEFAULT NULL COMMENT '昵称',
    `email` VARCHAR(200) DEFAULT NULL COMMENT '邮箱',
    `last_login_time` DATETIME DEFAULT NULL COMMENT '最后登录时间',
    `last_login_ip` VARCHAR(50) DEFAULT NULL COMMENT '最后登录IP',
    `login_count` INT UNSIGNED DEFAULT 0 COMMENT '登录次数',
    `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '状态: 1启用 0禁用',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员用户表';

-- 插入默认管理员账户 (用户名: admin, 密码: admin123)
INSERT INTO `admin_users` (`username`, `password`, `nickname`, `status`) VALUES
('admin', '21232f297a57a5a743894a0e4a801fc3', '系统管理员', 1);

-- ----------------------------
-- 表2: 监测网站表 (websites)
-- ----------------------------
DROP TABLE IF EXISTS `websites`;
CREATE TABLE `websites` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '网站ID',
    `name` VARCHAR(255) NOT NULL COMMENT '网站名称',
    `url` VARCHAR(500) NOT NULL COMMENT '网站URL',
    `check_keyword` VARCHAR(500) DEFAULT NULL COMMENT '检测关键词(可选)',
    `check_interval` INT UNSIGNED DEFAULT 0 COMMENT '检测间隔(分钟, 0表示跟随全局设置)',
    `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '状态: 1启用 0禁用',
    `last_check_time` DATETIME DEFAULT NULL COMMENT '最后检测时间',
    `last_status_code` INT UNSIGNED DEFAULT NULL COMMENT '最后检测HTTP状态码',
    `last_response_time` FLOAT(6,3) DEFAULT NULL COMMENT '最后响应时间(秒)',
    `last_error` TEXT DEFAULT NULL COMMENT '最后错误信息',
    `consecutive_failures` INT UNSIGNED DEFAULT 0 COMMENT '连续失败次数',
    `total_checks` INT UNSIGNED DEFAULT 0 COMMENT '总检测次数',
    `successful_checks` INT UNSIGNED DEFAULT 0 COMMENT '成功检测次数',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`),
    KEY `idx_last_check_time` (`last_check_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='监测网站表';

-- ----------------------------
-- 表3: 检测记录表 (check_logs)
-- ----------------------------
DROP TABLE IF EXISTS `check_logs`;
CREATE TABLE `check_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '记录ID',
    `website_id` INT UNSIGNED NOT NULL COMMENT '网站ID',
    `status_code` INT UNSIGNED DEFAULT NULL COMMENT 'HTTP状态码',
    `response_time` FLOAT(6,3) DEFAULT NULL COMMENT '响应时间(秒)',
    `response_size` BIGINT UNSIGNED DEFAULT NULL COMMENT '响应内容大小(字节)',
    `response_content` MEDIUMTEXT DEFAULT NULL COMMENT '响应内容(前1000字符)',
    `error_code` VARCHAR(50) DEFAULT NULL COMMENT '错误代码',
    `error_message` TEXT DEFAULT NULL COMMENT '错误信息',
    `check_type` VARCHAR(20) DEFAULT 'auto' COMMENT '检测类型: auto=自动 manual=手动',
    `check_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '检测时间',
    PRIMARY KEY (`id`),
    KEY `idx_website_id` (`website_id`),
    KEY `idx_check_time` (`check_time`),
    KEY `idx_status_code` (`status_code`),
    CONSTRAINT `fk_check_logs_website` FOREIGN KEY (`website_id`) REFERENCES `websites` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='检测记录表';

-- ----------------------------
-- 表4: SMTP邮件配置表 (smtp_config)
-- ----------------------------
DROP TABLE IF EXISTS `smtp_config`;
CREATE TABLE `smtp_config` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '配置ID',
    `smtp_host` VARCHAR(255) NOT NULL COMMENT 'SMTP服务器地址',
    `smtp_port` INT UNSIGNED NOT NULL DEFAULT 25 COMMENT 'SMTP端口',
    `smtp_username` VARCHAR(255) NOT NULL COMMENT 'SMTP用户名',
    `smtp_password` VARCHAR(255) NOT NULL COMMENT 'SMTP密码(建议加密存储)',
    `smtp_secure` VARCHAR(10) DEFAULT NULL COMMENT '加密方式: tls/ssl/null',
    `from_email` VARCHAR(255) NOT NULL COMMENT '发件人邮箱',
    `from_name` VARCHAR(255) DEFAULT NULL COMMENT '发件人名称',
    `reply_email` VARCHAR(255) DEFAULT NULL COMMENT '回复邮箱',
    `notify_email` VARCHAR(500) NOT NULL COMMENT '告警通知邮箱(多个用逗号分隔)',
    `notify_threshold` INT UNSIGNED DEFAULT 1 COMMENT '连续失败次数阈值',
    `enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否启用邮件通知',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='SMTP邮件配置表';

-- ----------------------------
-- 表5: 系统设置表 (settings)
-- ----------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '设置ID',
    `setting_key` VARCHAR(100) NOT NULL COMMENT '配置键名',
    `setting_value` TEXT DEFAULT NULL COMMENT '配置值',
    `setting_type` VARCHAR(20) DEFAULT 'text' COMMENT '配置类型: text/password/number/textarea/json',
    `setting_group` VARCHAR(50) DEFAULT 'general' COMMENT '配置分组',
    `setting_label` VARCHAR(200) DEFAULT NULL COMMENT '配置标签(显示名称)',
    `setting_description` TEXT DEFAULT NULL COMMENT '配置描述',
    `sort_order` INT UNSIGNED DEFAULT 0 COMMENT '排序顺序',
    `autoload` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否自动加载',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_setting_key` (`setting_key`),
    KEY `idx_setting_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统设置表';

-- 插入默认系统设置
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `setting_group`, `setting_label`, `setting_description`, `sort_order`) VALUES
('site_name', '网站监测系统', 'text', 'general', '网站名称', '系统显示的名称', 1),
('check_timeout', '30', 'number', 'check', '检测超时时间', '网站检测超时时间,单位:秒', 1),
('check_interval', '5', 'number', 'check', '全局检测间隔', '自动检测的间隔时间,单位:分钟,0表示禁用自动检测', 2),
('max_redirects', '3', 'number', 'check', '最大重定向次数', 'HTTP请求最大重定向次数', 3),
('user_agent', 'PHP Website Monitor/1.0', 'text', 'check', 'User Agent', 'HTTP请求的User Agent', 4),
('notification_enabled', '1', 'number', 'notification', '启用邮件通知', '是否启用邮件通知功能: 1启用 0禁用', 1),
('notification_on_failure', '1', 'number', 'notification', '失败时通知', '检测失败时发送邮件通知: 1启用 0禁用', 2),
('notification_on_recovery', '1', 'number', 'notification', '恢复时通知', '检测恢复时发送邮件通知: 1启用 0禁用', 3),
('log_retention_days', '30', 'number', 'log', '日志保留天数', '检测日志保留天数,0表示永久保留', 1),
('auto_cleanup_logs', '1', 'number', 'log', '自动清理日志', '是否自动清理过期日志: 1启用 0禁用', 2);

-- ----------------------------
-- 表6: 邮件发送记录表 (email_logs)
-- ----------------------------
DROP TABLE IF EXISTS `email_logs`;
CREATE TABLE `email_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '日志ID',
    `website_id` INT UNSIGNED DEFAULT NULL COMMENT '关联网站ID',
    `recipient_email` VARCHAR(500) NOT NULL COMMENT '收件人邮箱',
    `subject` VARCHAR(500) NOT NULL COMMENT '邮件主题',
    `body` TEXT DEFAULT NULL COMMENT '邮件正文',
    `status` VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT '发送状态: pending=待发送 sent=已发送 failed=发送失败',
    `error_message` TEXT DEFAULT NULL COMMENT '错误信息',
    `sent_at` DATETIME DEFAULT NULL COMMENT '发送时间',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    PRIMARY KEY (`id`),
    KEY `idx_website_id` (`website_id`),
    KEY `idx_status` (`status`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='邮件发送记录表';

-- ----------------------------
-- 表7: 操作日志表 (operation_logs)
-- ----------------------------
DROP TABLE IF EXISTS `operation_logs`;
CREATE TABLE `operation_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '日志ID',
    `user_id` INT UNSIGNED DEFAULT NULL COMMENT '操作用户ID',
    `username` VARCHAR(50) DEFAULT NULL COMMENT '操作用户名',
    `action` VARCHAR(100) NOT NULL COMMENT '操作类型',
    `target_type` VARCHAR(50) DEFAULT NULL COMMENT '操作对象类型',
    `target_id` INT UNSIGNED DEFAULT NULL COMMENT '操作对象ID',
    `description` TEXT DEFAULT NULL COMMENT '操作描述',
    `ip_address` VARCHAR(50) DEFAULT NULL COMMENT 'IP地址',
    `user_agent` VARCHAR(500) DEFAULT NULL COMMENT '浏览器信息',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_action` (`action`),
    KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='操作日志表';

-- ----------------------------
-- 创建一个只读视图: 网站状态统计
-- ----------------------------
CREATE OR REPLACE VIEW `v_website_stats` AS
SELECT 
    COUNT(*) AS total_websites,
    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS active_websites,
    SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS inactive_websites,
    SUM(CASE WHEN last_status_code IS NOT NULL AND last_status_code >= 200 AND last_status_code < 400 THEN 1 ELSE 0 END) AS online_websites,
    SUM(CASE WHEN last_status_code IS NULL OR (last_status_code >= 400 OR last_status_code = 0) THEN 1 ELSE 0 END) AS offline_websites,
    AVG(last_response_time) AS avg_response_time
FROM websites;

-- ----------------------------
-- 创建一个只读视图: 最近检测记录
-- ----------------------------
CREATE OR REPLACE VIEW `v_recent_checks` AS
SELECT 
    cl.*,
    w.name AS website_name,
    w.url AS website_url,
    CASE 
        WHEN cl.status_code IS NULL THEN 'failed'
        WHEN cl.status_code >= 200 AND cl.status_code < 400 THEN 'success'
        ELSE 'error'
    END AS check_result
FROM check_logs cl
LEFT JOIN websites w ON cl.website_id = w.id
ORDER BY cl.check_time DESC
LIMIT 100;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- 安装完成提示
-- ============================================
-- 
-- 1. 数据库安装完成!
-- 2. 默认管理员账户:
--    用户名: admin
--    密码: admin123 (建议首次登录后立即修改)
-- 3. 请在宝塔面板中创建数据库,然后导入此SQL文件
-- 4. 配置数据库连接信息到 config/database.php
-- 5. 配置SMTP邮件服务器信息到系统设置
-- 
