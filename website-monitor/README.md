# PHP网站监测系统

一个基于PHP+MySQL的网站运行状态监测系统，通过宝塔面板定时任务触发，自动检测网站状态并记录，异常时发送邮件通知。

## 功能特性

✅ 多网站监测 - 支持同时监测多个网站的运行状态
✅ HTTP状态码检测 - 获取网站HTTP响应码
✅ 关键词匹配检测 - 可选检测网页内容是否包含特定关键词
✅ 邮件告警通知 - 检测失败时自动发送邮件通知
✅ 检测历史记录 - 完整的检测日志记录和查询
✅ 后台管理界面 - 友好的Web管理界面
✅ 宝塔面板集成 - 支持宝塔面板定时任务触发

## 系统要求

- PHP 5.6 或更高版本
- MySQL 5.7 或更高版本
- cURL扩展（用于HTTP请求）
- fsockopen/socket扩展（用于SMTP邮件发送）

## 安装步骤

### 1. 上传程序文件

将所有文件上传到Web服务器的网站目录，例如：`/www/wwwroot/website-monitor/`

### 2. 创建数据库

登录宝塔面板或MySQL命令行，执行以下SQL创建数据库：

```sql
CREATE DATABASE `website_monitor` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. 导入数据库结构

在MySQL中导入 `sql/install.sql` 文件：

```bash
mysql -u root -p website_monitor < /www/wwwroot/website-monitor/sql/install.sql
```

或在宝塔面板的phpMyAdmin中导入SQL文件。

### 4. 配置数据库连接

编辑 `config/database.php` 文件，修改数据库连接参数：

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'website_monitor');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

### 5. 设置目录权限

确保以下目录有写入权限：

```bash
chmod -R 755 /www/wwwroot/website-monitor/
chmod -R 777 /www/wwwroot/website-monitor/
```

### 6. 访问后台

打开浏览器访问：`http://your-domain.com/login.php`

默认管理员账户：
- 用户名：`admin`
- 密码：`admin123`

**重要提示：请首次登录后立即修改默认密码！**

## 使用说明

### 1. 配置SMTP邮件服务

首次使用前，需要配置邮件发送服务：

1. 登录后台管理系统
2. 点击左侧菜单"邮件配置"
3. 填写SMTP服务器信息（参考常用邮箱配置）
4. 点击"保存配置"
5. 使用"发送测试邮件"功能验证配置

常用邮箱SMTP配置参考：

| 邮箱服务 | SMTP服务器 | SSL端口 | TLS端口 |
|---------|-----------|---------|---------|
| QQ邮箱 | smtp.qq.com | 465 | 587 |
| 163邮箱 | smtp.163.com | 465 | 587 |
| Gmail | smtp.gmail.com | 465 | 587 |
| 企业邮箱 | smtp.exmail.qq.com | 465 | 587 |

### 2. 添加监测网站

1. 点击左侧菜单"网站管理"
2. 点击"添加网站"按钮
3. 填写网站信息：
   - **网站名称**：输入一个易识别的名称
   - **网站URL**：输入要监测的网站地址
   - **检测关键词**（可选）：设置后系统会检查网页内容是否包含该关键词
   - **状态**：选择是否启用监测
4. 点击"保存网站"

### 3. 配置宝塔面板定时任务

1. 登录宝塔面板
2. 进入"计划任务"菜单
3. 点击"添加任务"
4. 任务类型选择："访问URL"
5. 执行周期：根据需要选择，建议5分钟
6. 在URL输入框中填写（替换为你的实际地址）：
   ```
   http://your-domain.com/pages/cron.php
   ```
7. 点击"保存"

### 4. 手动检测网站

在后台管理界面中：
- 点击网站列表中的"检测"按钮可单独检测某个网站
- 点击"立即检测所有网站"按钮可批量检测所有网站

### 5. 查看检测记录

点击左侧菜单"检测记录"，可以：
- 查看所有检测历史
- 按网站、日期筛选
- 查看详细的响应信息和错误原因

## 目录结构

```
website-monitor/
├── config/
│   └── database.php          # 数据库配置文件
├── includes/
│   ├── checker.php           # 网站检测类
│   ├── functions.php         # 公共函数库
│   └── mailer.php            # 邮件发送类
├── pages/
│   ├── add_website.php       # 添加网站页面
│   ├── check_logs.php        # 检测记录页面
│   ├── cron.php              # 定时任务执行入口
│   ├── dashboard.php         # 后台首页
│   ├── edit_website.php      # 编辑网站页面
│   ├── operations.php        # 操作日志页面
│   ├── profile.php           # 个人设置页面
│   ├── settings.php          # 系统设置页面
│   ├── smtp_config.php       # 邮件配置页面
│   └── websites.php          # 网站管理页面
├── api/
│   ├── check.php             # 检测API接口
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
└── README.md                 # 项目说明文档
```

## 定时任务URL

宝塔面板定时任务访问链接：
```
http://your-domain.com/pages/cron.php
```

## API接口

### 检测网站API

单个网站检测：
```
GET /api/check.php?id={website_id}
```

批量检测所有网站：
```
GET /api/check.php
```

### 测试邮件API

```
POST /api/test_mail.php
Content-Type: application/x-www-form-urlencoded

email=test@example.com
```

## 安全建议

1. **修改默认密码**：首次登录后立即修改admin账户的默认密码
2. **限制访问**：可以通过`.htaccess`或Nginx配置限制管理后台的访问IP
3. **启用HTTPS**：生产环境建议启用HTTPS加密传输
4. **定期备份**：定期备份数据库和配置文件
5. **监控日志**：定期查看操作日志和检测日志

## 常见问题

### Q: 检测超时怎么办？
A: 在系统设置中增加"检测超时时间"，默认30秒。

### Q: 邮件发送失败？
A: 检查SMTP配置是否正确，确保邮箱已开启SMTP服务。QQ邮箱和Gmail需要使用专用授权码。

### Q: 如何停止某个网站的监测？
A: 在网站管理中编辑该网站，将状态改为"禁用监测"。

### Q: 可以监测HTTPS网站吗？
A: 可以，支持HTTP和HTTPS协议。

## 更新日志

### v1.0.0 (2024-01-01)
- 初始版本发布
- 支持多网站监测
- 邮件告警通知
- 检测历史记录
- 宝塔面板集成

## 技术支持

如有问题或建议，请联系开发者。

## 许可证

本程序仅供学习和使用，未经授权不得用于商业用途。
