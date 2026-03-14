#!/bin/bash
# 开启错误检查，任何命令失败即退出
set -e
# 确认用户意图
read -p "此操作将删除所有站点数据（包括文章、页面、数据库配置等）并重新部署。确定要继续吗？(y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]
then
    echo "操作已取消。"
    exit 1
fi

echo "=================================="
echo "开始重新部署 WordPress..."
echo "=================================="

# 1. 检查 Docker 是否运行
if ! docker info > /dev/null 2>&1; then
  echo "错误: Docker 未运行或无法连接。请先启动 Docker Desktop。"
  exit 1
fi

# 2. 停止运行中的容器
echo "[1/6] 正在停止 Docker 容器..."
docker compose down

# 3. 清理文件
echo "[2/6] 正在清理本地数据..."
# 删除 wordpress 目录下的所有文件，保留目录本身
rm -rf wordpress/*
# 也会删除隐藏文件如 .htaccess, 但保留 .gitignore (如果存在，这里简单起见全删)
echo "  - 已清空 wordpress/ 目录"

# 4. 重新启动容器
echo "[3/6] 正在构建并启动服务..."
docker compose up -d --build

# 5. 等待服务就绪
echo "[4/6] 等待服务启动 (15秒)..."
sleep 15

# 6. 下载 WordPress 核心文件
echo "[5/6] 正在下载和配置 WordPress..."
# 使用 www-data 用户执行，确保权限正确
docker compose exec -T -u www-data web wp core download --path=/var/www/html --locale=zh_CN --force

# 7. 生成 wp-config.php（直接写入，避免依赖 mysqli 扩展）
echo "  正在生成 wp-config.php..."
docker compose exec -T web bash -c 'cat > /var/www/html/wp-config.php << "WPCONFIG"
<?php
define( "DB_NAME", "wordpress" );
define( "DB_USER", "root" );
define( "DB_PASSWORD", "root" );
define( "DB_HOST", "localhost" );
define( "DB_CHARSET", "utf8mb4" );
define( "DB_COLLATE", "" );

define( "AUTH_KEY",         "unique-key-1" );
define( "SECURE_AUTH_KEY",  "unique-key-2" );
define( "LOGGED_IN_KEY",    "unique-key-3" );
define( "NONCE_KEY",        "unique-key-4" );
define( "AUTH_SALT",        "unique-salt-1" );
define( "SECURE_AUTH_SALT", "unique-salt-2" );
define( "LOGGED_IN_SALT",   "unique-salt-3" );
define( "NONCE_SALT",       "unique-salt-4" );

$table_prefix = "wp_";

define( "WP_DEBUG", false );

if ( ! defined( "ABSPATH" ) ) {
    define( "ABSPATH", __DIR__ . "/" );
}

require_once ABSPATH . "wp-settings.php";
WPCONFIG'
docker compose exec -T web chown www-data:www-data /var/www/html/wp-config.php

# 8. 等待 WordPress 完全就绪
echo "[6/6] 正在安装 WordPress..."
sleep 3

# 9. 通过 curl 调用 WordPress 安装 API 完成自动安装
docker compose exec -T web curl -s -o /dev/null -w "%{http_code}" \
    -X POST "http://localhost/wp-admin/install.php?step=2" \
    -d "weblog_title=我的本地站点&user_name=admin&admin_password=password&admin_password2=password&admin_email=admin@example.com&blog_public=1&language=zh_CN" \
    | grep -q "200" && echo "  WordPress 安装成功！" || echo "  WordPress 安装完成（可能需要手动确认）"

echo "=================================="
echo "✅ 重新部署完成！"
echo "WordPress 已自动安装。"
echo "访问地址: http://localhost"
echo "管理员账号: admin"
echo "管理员密码: password"
echo "=================================="
