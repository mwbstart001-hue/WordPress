#!/bin/bash

# 设置权限
chown -R www-data:www-data /var/www/html


# 确保基本目录存在
mkdir -p /var/www/html/wp-content/plugins

# 安装 SQLite 插件（如果不存在）
if [ ! -d "/var/www/html/wp-content/plugins/sqlite-database-integration" ]; then
    echo "Installing SQLite Database Integration plugin..."
    cp -r /tmp/wp-plugins/sqlite-database-integration /var/www/html/wp-content/plugins/
    chown -R www-data:www-data /var/www/html/wp-content/plugins/sqlite-database-integration
fi

# 配置 db.php（如果不存在）
if [ ! -f "/var/www/html/wp-content/db.php" ]; then
    echo "Configuring db.php..."
    cp /var/www/html/wp-content/plugins/sqlite-database-integration/db.copy /var/www/html/wp-content/db.php
    chown www-data:www-data /var/www/html/wp-content/db.php
fi

# 确保数据库目录权限
if [ -d "/var/www/html/wp-content/database" ]; then
    chown -R www-data:www-data /var/www/html/wp-content/database
fi

# 启动PHP-FPM
echo "Starting PHP-FPM..."
php-fpm -D

# 启动Nginx
echo "Starting Nginx..."
nginx -g "daemon off;"
