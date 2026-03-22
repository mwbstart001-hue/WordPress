#!/bin/bash
# WordPress with SQLite Docker Entrypoint Script
# 这个脚本在容器启动时执行，初始化 WordPress 环境

set -e

# 颜色定义
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# 日志函数
log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

log_info "Starting WordPress with SQLite initialization..."

# 确保数据目录存在并设置正确权限
DATA_DIR="/var/www/html/data"
if [ ! -d "$DATA_DIR" ]; then
    log_info "Creating data directory: $DATA_DIR"
    mkdir -p "$DATA_DIR"
fi

# 设置数据目录权限
chown -R www-data:www-data "$DATA_DIR"
chmod 755 "$DATA_DIR"

# 创建 SQLite 数据库文件（如果不存在）
DB_FILE="$DATA_DIR/wordpress.db"
if [ ! -f "$DB_FILE" ]; then
    log_info "Creating SQLite database file: $DB_FILE"
    touch "$DB_FILE"
    chmod 644 "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
fi

# 确保 wp-content 目录存在并设置正确权限
WP_CONTENT_DIR="/var/www/html/wp-content"
if [ ! -d "$WP_CONTENT_DIR" ]; then
    log_info "Creating wp-content directory..."
    mkdir -p "$WP_CONTENT_DIR"
    mkdir -p "$WP_CONTENT_DIR/plugins"
    mkdir -p "$WP_CONTENT_DIR/themes"
    mkdir -p "$WP_CONTENT_DIR/uploads"
fi

# 设置 WordPress 目录权限
chown -R www-data:www-data /var/www/html
find /var/www/html -type d -exec chmod 755 {} \;
find /var/www/html -type f -exec chmod 644 {} \;

# 确保上传目录可写
chmod 775 "$WP_CONTENT_DIR/uploads" 2>/dev/null || true

# 检查并安装 SQLite Integration 插件
SQLITE_PLUGIN_DIR="/var/www/html/wp-content/plugins/sqlite-integration"
if [ ! -d "$SQLITE_PLUGIN_DIR" ]; then
    log_info "Installing SQLite Integration plugin..."
    
    # 下载 SQLite Integration 插件
    cd /tmp
    curl -L -o sqlite-integration.zip "https://downloads.wordpress.org/plugin/sqlite-integration.1.3.zip" 2>/dev/null
    
    if [ -f "sqlite-integration.zip" ]; then
        unzip -q sqlite-integration.zip -d /var/www/html/wp-content/plugins/
        rm sqlite-integration.zip
        log_info "SQLite Integration plugin installed successfully"
    else
        log_warn "Failed to download SQLite Integration plugin"
    fi
fi

# 确保 db.php 文件存在（SQLite 集成必需）
DB_PHP_FILE="/var/www/html/wp-content/db.php"
if [ ! -f "$DB_PHP_FILE" ] && [ -d "$SQLITE_PLUGIN_DIR" ]; then
    log_info "Setting up SQLite database integration..."
    if [ -f "$SQLITE_PLUGIN_DIR/db.php" ]; then
        cp "$SQLITE_PLUGIN_DIR/db.php" "$DB_PHP_FILE"
        chown www-data:www-data "$DB_PHP_FILE"
        chmod 644 "$DB_PHP_FILE"
        log_info "SQLite database integration configured"
    fi
fi

# 检查 wp-config.php 是否存在
WP_CONFIG="/var/www/html/wp-config.php"
if [ ! -f "$WP_CONFIG" ]; then
    log_info "Creating wp-config.php from sample..."
    if [ -f "/usr/src/wordpress/wp-config-sample.php" ]; then
        cp /usr/src/wordpress/wp-config-sample.php "$WP_CONFIG"
        chown www-data:www-data "$WP_CONFIG"
        chmod 644 "$WP_CONFIG"
    fi
fi

# 运行 PHP 初始化脚本
if [ -f "/usr/local/bin/init-wordpress.php" ]; then
    log_info "Running WordPress initialization script..."
    php /usr/local/bin/init-wordpress.php
fi

# 创建 .htaccess 文件（如果不存在）
HTACCESS="/var/www/html/.htaccess"
if [ ! -f "$HTACCESS" ]; then
    log_info "Creating .htaccess file..."
    cat > "$HTACCESS" << 'EOF'
# WordPress Rewrite Rules
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>

# Protect sensitive files
<FilesMatch "^\.">
Order allow,deny
Deny from all
</FilesMatch>

<Files wp-config.php>
Order allow,deny
Deny from all
</Files>

# Disable directory browsing
Options -Indexes

# PHP settings
php_value upload_max_filesize 64M
php_value post_max_size 64M
php_value max_execution_time 300
php_value max_input_time 300
EOF
    chown www-data:www-data "$HTACCESS"
    chmod 644 "$HTACCESS"
fi

# 创建健康检查文件
HEALTH_FILE="/var/www/html/health.php"
if [ ! -f "$HEALTH_FILE" ]; then
    log_info "Creating health check endpoint..."
    cat > "$HEALTH_FILE" << 'EOF'
<?php
/**
 * WordPress Health Check Endpoint
 */

header('Content-Type: application/json');

$health = [
    'status' => 'ok',
    'timestamp' => date('Y-m-d H:i:s'),
    'wordpress' => [
        'version' => 'unknown',
        'installed' => false
    ],
    'database' => [
        'type' => 'sqlite',
        'connected' => false
    ],
    'php' => [
        'version' => PHP_VERSION,
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time')
    ]
];

// 检查 WordPress 是否已安装
if (file_exists(__DIR__ . '/wp-includes/version.php')) {
    require_once __DIR__ . '/wp-includes/version.php';
    if (isset($wp_version)) {
        $health['wordpress']['version'] = $wp_version;
    }
}

// 检查 WordPress 配置
if (file_exists(__DIR__ . '/wp-config.php')) {
    $health['wordpress']['installed'] = true;
}

// 检查 SQLite 连接
if (extension_loaded('pdo_sqlite')) {
    try {
        $db_file = __DIR__ . '/data/wordpress.db';
        if (file_exists($db_file)) {
            $pdo = new PDO('sqlite:' . $db_file);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->query('SELECT 1');
            $health['database']['connected'] = true;
            $health['database']['file_size'] = filesize($db_file);
        }
    } catch (Exception $e) {
        $health['database']['error'] = $e->getMessage();
    }
}

// 检查 SQLite 插件
if (file_exists(__DIR__ . '/wp-content/plugins/sqlite-integration/sqlite-integration.php')) {
    $health['database']['plugin_installed'] = true;
} else {
    $health['database']['plugin_installed'] = false;
}

echo json_encode($health, JSON_PRETTY_PRINT);
EOF
    chown www-data:www-data "$HEALTH_FILE"
    chmod 644 "$HEALTH_FILE"
fi

# 最终权限修复
log_info "Setting final permissions..."
chown -R www-data:www-data /var/www/html

log_info "WordPress initialization completed!"
log_info "=========================================="
log_info "WordPress URL: http://localhost:8080"
log_info "Health Check: http://localhost:8080/health.php"
log_info "Database File: $DB_FILE"
log_info "=========================================="

# 执行原始的 WordPress 入口点
exec "$@"
