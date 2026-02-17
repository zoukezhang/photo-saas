# 合影SaaS系统

一个基于PHP的智能合影SaaS系统，支持用户上传照片与模板合影，以及生成节日风格海报。

## 功能特性

### 用户功能
- **和我合影**：上传照片，选择模板和风格，与模板人物合影
- **节日图**：上传照片，选择节日和风格，生成专属节日风格海报
- **个人主页**：查看和管理自己的合影作品
- **精彩展厅**：浏览公开的优秀合影作品

### 管理员功能
- **模板管理**：创建、编辑、删除合影模板
- **用户管理**：查看和管理用户信息
- **数据统计**：查看系统使用统计
- **红包管理**：配置和管理红包功能

### 技术特性
- 基于PHP 7.4+开发
- SQLite数据库
- 七牛云对象存储
- 豆包AI图像生成
- 响应式设计，支持移动端
- 现代化UI设计

## 系统要求

- PHP 7.4 或更高版本
- SQLite3 扩展
- cURL 扩展
- JSON 扩展
- mbstring 扩展
- Composer（用于依赖管理）

## 安装步骤

### 1. 克隆项目

```bash
git clone https://github.com/your-username/photo-saas.git
cd photo-saas
```

### 2. 安装依赖

```bash
composer install
```

### 3. 配置环境变量

复制 `.env.example` 文件为 `.env`：

```bash
cp .env.example .env
```

编辑 `.env` 文件，填入你的配置信息：

```env
# 七牛云配置
QINIU_ACCESS_KEY=your_qiniu_access_key_here
QINIU_SECRET_KEY=your_qiniu_secret_key_here
QINIU_BUCKET=your_bucket_name
QINIU_DOMAIN=https://your_domain.com

# 豆包AI配置
DOUBAO_API_KEY=your_doubao_api_key_here
DOUBAO_API_URL=https://ark.cn-beijing.volces.com/api/v3/images/generations
DOUBAO_MODEL=doubao-seedream-4-5-251128

# 管理员密码
ADMIN_PASSWORD=your_admin_password_here

# 调试模式
DEBUG_MODE=false
```

### 4. 初始化数据库

运行数据库初始化脚本：

```bash
php db_saas_setup.php
```

### 5. 配置Web服务器

#### Apache配置

确保启用了 `mod_rewrite` 模块，并在项目根目录创建 `.htaccess` 文件：

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index_saas.php [QSA,L]
```

#### Nginx配置

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/photo-saas;
    index index_saas.php;

    location / {
        try_files $uri $uri/ /index_saas.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index_saas.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 6. 设置文件权限

确保以下目录具有写入权限：

```bash
chmod -R 755 db/
chmod -R 755 uploads/
chmod -R 755 temp/
```

### 7. 启动开发服务器（仅用于开发）

```bash
php -S localhost:8000
```

访问 `http://localhost:8000` 查看网站。

## 使用说明

### 用户注册

1. 访问网站首页
2. 点击"注册"按钮
3. 填写用户信息并提交

### 创建合影

1. 登录后进入个人主页
2. 选择"和我合影"或"节日图"模式
3. 上传照片
4. 选择模板/节日和风格
5. 点击"生成合影"按钮
6. 等待AI生成完成
7. 下载或分享生成的合影

### 管理员登录

1. 访问 `/admin/login.php`
2. 输入管理员密码（在 `.env` 文件中配置）
3. 进入管理后台

### 创建模板

1. 登录管理后台
2. 进入"模板管理"
3. 点击"创建模板"
4. 上传模板照片
5. 填写模板信息
6. 保存模板

## 配置说明

### 七牛云配置

1. 注册七牛云账号：https://www.qiniu.com/
2. 创建存储空间
3. 获取 Access Key 和 Secret Key
4. 配置 CDN 加速域名
5. 在 `.env` 文件中填入配置信息

### 豆包AI配置

1. 注册豆包AI账号：https://www.volcengine.com/
2. 创建应用并获取 API Key
3. 在 `.env` 文件中填入配置信息

### 节日风格配置

节日风格配置位于 `config/prompts.php` 文件中，可以自定义节日和风格：

```php
'festivals' => [
    'spring_festival' => [
        'name' => '春节',
        'icon' => '🧧',
        'photo_styles' => [
            // 合影风格
        ],
        'festival_styles' => [
            // 节日图风格
        ]
    ],
    // 更多节日...
]
```

## 目录结构

```
photo-saas/
├── admin/              # 管理后台
├── api/               # API接口
├── config/            # 配置文件
├── dashboard/         # 用户面板
├── db/               # 数据库文件
├── vendor/            # Composer依赖
├── uploads/           # 上传文件
├── temp/             # 临时文件
├── index_saas.php     # 首页
├── personal_page.php   # 个人主页
├── upload_saas.php    # 上传处理
├── result_saas.php    # 结果页面
└── .env.example       # 环境变量示例
```

## 安全建议

1. **修改默认密码**：务必修改 `.env` 文件中的管理员密码
2. **HTTPS配置**：生产环境建议使用HTTPS
3. **文件权限**：确保敏感文件不可直接访问
4. **定期备份**：定期备份数据库和上传文件
5. **更新依赖**：定期更新Composer依赖包

## 常见问题

### 上传失败

- 检查PHP上传文件大小限制
- 检查七牛云配置是否正确
- 检查网络连接

### AI生成失败

- 检查豆包AI API Key是否正确
- 检查API配额是否充足
- 查看错误日志

### 数据库错误

- 检查数据库文件权限
- 确保SQLite扩展已启用
- 运行数据库初始化脚本

## 开发

### 代码规范

- 遵循PSR-4自动加载规范
- 使用PHPDoc注释
- 遵循PSR-12编码规范

### 测试

```bash
# 运行测试（如果有）
phpunit tests/
```

## 许可证

MIT License

## 贡献

欢迎提交Issue和Pull Request！

## 联系方式

如有问题，请提交Issue或联系项目维护者。

## 更新日志

### v1.0.0 (2026-02-17)
- 初始版本发布
- 支持合影和节日图功能
- 支持模板管理
- 支持用户管理
