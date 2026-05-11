# 网站监测程序项目计划

## 一、项目概述

### 项目名称
PHP Website Monitor (PHP网站监测程序)

### 核心功能
一个基于PHP+MySQL的网站运行状态监测系统,通过宝塔面板定时任务触发,自动检测网站状态并记录,异常时发送邮件通知。

### 目标用户
需要监控多个网站运行状态的运维人员或站长,使用宝塔面板管理服务器。

---

## 二、技术方案

### 技术栈
- **后端**: PHP 5.6+ (兼容低版本PHP)
- **数据库**: MySQL 5.7
- **前端**: 原生HTML/CSS/JavaScript (无框架依赖)
- **邮件**: PHPMailer类库 (SMTP邮件发送)

### 运行环境
- 宝塔面板
- PHP 5.6+
- MySQL 5.7
- cURL扩展 (用于HTTP请求)
- fsockopen/socket扩展 (用于SMTP)

---

## 三、功能需求分析

### 3.1 核心功能模块

#### 3.1.1 网站管理模块
- **添加网站**: 输入网站URL、名称、检测关键词(可选)
- **编辑网站**: 修改网站信息
- **删除网站**: 移除监测网站
- **网站列表**: 查看所有监测网站及其最新状态

#### 3.1.2 定时任务触发器
- **访问链接**: 提供一个GET请求的URL地址
- **触发逻辑**: 访问该链接后,系统自动检测所有网站
- **执行流程**:
  1. 从数据库读取所有待检测网站
  2. 逐个发送HTTP请求检测网站状态
  3. 记录检测结果到数据库
  4. 如果检测失败或状态异常,触发邮件通知
  5. 返回JSON格式的执行结果

#### 3.1.3 检测逻辑
- **HTTP状态码检测**: 获取网站HTTP响应码(200/404/500等)
- **关键词匹配检测**: 检测响应内容是否包含指定关键词
- **异常情况**:
  - 连接超时
  - DNS解析失败
  - SSL证书错误
  - 连接被拒绝
  - 返回非2xx状态码

#### 3.1.4 邮件通知模块
- **SMTP配置**: 服务器地址、端口、用户名、密码、加密方式
- **收件人配置**: 告警邮件接收邮箱
- **通知规则**:
  - ✅ 每次检测失败立即发送邮件通知
  - 可配置连续失败次数阈值(默认1次)
- **邮件内容**: 包含网站名称、URL、错误类型、检测时间

#### 3.1.5 用户认证模块
- **登录系统**: 用户名+密码登录
- **会话管理**: PHP Session机制
- **密码安全**: 密码使用MD5加密存储

#### 3.1.6 定时任务配置
- **触发方式**: 宝塔面板定时任务GET访问cron.php
- **安全验证**: 无需额外token验证
- **超时设置**: 30秒(可配置)

#### 3.1.5 数据记录模块
- **检测记录表**: 记录每次检测的时间、状态码、响应时间、错误信息
- **历史查询**: 支持按时间、网站查询检测历史

### 3.2 用户界面

#### 3.2.1 后台首页
- 显示监测网站列表
- 显示最新检测状态
- 显示统计信息(总网站数、在线数、离线数)

#### 3.2.2 网站管理页面
- 网站列表表格
- 添加网站表单
- 编辑网站表单
- 删除网站功能

#### 3.2.3 邮件配置页面
- SMTP服务器配置
- 收件人邮箱配置
- 测试邮件发送功能

#### 3.2.4 检测历史页面
- 检测记录列表
- 按网站、时间筛选
- 导出功能(可选)

#### 3.2.5 设置页面
- 定时任务链接显示
- 检测超时时间配置
- 通知阈值配置

---

## 四、数据库设计

### 4.1 数据表结构

#### 表1: websites (监测网站表)
```sql
CREATE TABLE websites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT '网站名称',
    url VARCHAR(500) NOT NULL COMMENT '网站URL',
    check_keyword VARCHAR(500) DEFAULT NULL COMMENT '检测关键词',
    status TINYINT DEFAULT 1 COMMENT '1启用 0禁用',
    last_check_time DATETIME DEFAULT NULL COMMENT '最后检测时间',
    last_status_code INT DEFAULT NULL COMMENT '最后状态码',
    last_response_time FLOAT DEFAULT NULL COMMENT '最后响应时间(秒)',
    last_error TEXT DEFAULT NULL COMMENT '最后错误信息',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### 表2: check_logs (检测记录表)
```sql
CREATE TABLE check_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    website_id INT NOT NULL COMMENT '网站ID',
    status_code INT DEFAULT NULL COMMENT 'HTTP状态码',
    response_time FLOAT DEFAULT NULL COMMENT '响应时间(秒)',
    response_content TEXT DEFAULT NULL COMMENT '响应内容(截取)',
    error_message TEXT DEFAULT NULL COMMENT '错误信息',
    check_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_website_id (website_id),
    INDEX idx_check_time (check_time)
);
```

#### 表3: smtp_config (邮件配置表)
```sql
CREATE TABLE smtp_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    smtp_host VARCHAR(255) NOT NULL COMMENT 'SMTP服务器',
    smtp_port INT DEFAULT 25 COMMENT 'SMTP端口',
    smtp_username VARCHAR(255) NOT NULL COMMENT '用户名',
    smtp_password VARCHAR(255) NOT NULL COMMENT '密码',
    smtp_secure VARCHAR(10) DEFAULT NULL COMMENT '加密方式(tls/ssl)',
    from_email VARCHAR(255) NOT NULL COMMENT '发件人邮箱',
    from_name VARCHAR(255) DEFAULT NULL COMMENT '发件人名称',
    notify_email VARCHAR(500) NOT NULL COMMENT '通知邮箱',
    notify_threshold INT DEFAULT 1 COMMENT '连续失败次数阈值',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### 表4: settings (系统设置表)
```sql
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE COMMENT '配置键',
    setting_value TEXT COMMENT '配置值',
    updated_at DATETIME DEFAULT CURRENT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 五、文件结构

```
/website-monitor/
├── config/
│   └── database.php          # 数据库配置文件
├── includes/
│   ├── db.php                # 数据库连接类
│   ├── checker.php           # 网站检测类
│   ├── mailer.php            # 邮件发送类
│   └── functions.php         # 公共函数
├── pages/
│   ├── index.php             # 后台首页
│   ├── websites.php          # 网站管理
│   ├── add_website.php       # 添加网站
│   ├── edit_website.php      # 编辑网站
│   ├── check_logs.php        # 检测记录
│   ├── smtp_config.php       # 邮件配置
│   ├── settings.php          # 系统设置
│   └── cron.php              # 定时任务执行入口
├── api/
│   ├── check.php             # 手动触发检测API
│   └── test_mail.php         # 测试邮件API
├── css/
│   └── style.css             # 样式文件
├── js/
│   └── main.js               # JavaScript文件
├── sql/
│   └── install.sql           # 数据库安装SQL
├── admin.php                 # 管理后台入口
├── login.php                 # 登录页面
├── logout.php                # 退出登录
└── README.md                 # 项目说明
```

---

## 六、安全考虑

### 6.1 访问控制
- 后台管理需要登录验证
- ✅ 定时任务链接无需额外token验证
- 配置文件敏感信息加密存储

### 6.2 数据安全
- 数据库密码不直接明文存储
- SMTP密码加密存储
- 防止SQL注入和XSS攻击

### 6.3 异常处理
- 所有操作都有错误捕获
- 详细的日志记录
- 防止恶意请求攻击

---

## 七、实现步骤

### 阶段1: 数据库和配置 (第1天)
- 创建数据库和表结构
- 编写数据库配置文件
- 创建公共函数库

### 阶段2: 核心功能开发 (第2天)
- 开发网站检测类(checker.php)
- 开发邮件发送类(mailer.php)
- 实现定时任务执行器(cron.php)

### 阶段3: 后台界面开发 (第3天)
- 登录验证系统
- 网站管理页面
- 邮件配置页面
- 检测记录页面

### 阶段4: API接口开发 (第4天)
- 手动检测API
- 邮件测试API
- 数据查询API

### 阶段5: 测试和部署 (第5天)
- 本地功能测试
- 宝塔面板部署
- 定时任务配置
- 邮件通知测试

---

## 八、验收标准

### 功能验收
- ✅ 能添加、编辑、删除监测网站
- ✅ 能配置SMTP邮件服务器
- ✅ 定时任务能正常触发检测
- ✅ 检测结果正确记录到数据库
- ✅ 异常时能发送邮件通知
- ✅ 能查看检测历史记录

### 性能验收
- ✅ 支持至少100个网站同时监测
- ✅ 单个网站检测超时时间可配置(默认30秒)
- ✅ 数据库查询响应时间<1秒

### 兼容性验收
- ✅ PHP 5.6+ 完全兼容
- ✅ MySQL 5.7 完全兼容
- ✅ 支持宝塔面板定时任务调用

### 安全验收
- ✅ 后台需要登录才能访问
- ✅ 定时任务链接有token验证
- ✅ 防止SQL注入和XSS攻击
