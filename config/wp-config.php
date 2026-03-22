<?php
/**
 * WordPress Configuration File with SQLite Database
 * 
 * 这个配置文件使用 SQLite 替代 MySQL 数据库
 * 适用于本地开发和轻量级部署
 */

// 定义 WordPress 基本路径
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

// ============================
// SQLite 数据库配置
// ============================

// 启用 SQLite 数据库
define('DB_TYPE', 'sqlite');

// SQLite 数据库文件路径
// 数据将存储在 /var/www/html/data/ 目录下
define('DB_FILE', '/var/www/html/data/wordpress.db');

// SQLite 数据库目录
define('DB_DIR', '/var/www/html/data/');

// 传统 MySQL 配置（SQLite 模式下不需要，但 WordPress 核心需要这些定义）
define('DB_NAME', 'wordpress');
define('DB_USER', 'wordpress');
define('DB_PASSWORD', 'wordpress');
define('DB_HOST', 'localhost');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', 'utf8mb4_unicode_ci');

// ============================
// 数据库表前缀
// ============================
$table_prefix = 'wp_';

// ============================
// 开发环境配置
// ============================

// 启用调试模式
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);

// 显示所有错误
@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
@ini_set('error_log', '/var/www/html/data/php-errors.log');

// ============================
// 性能优化配置
// ============================

// 内存限制
define('WP_MEMORY_LIMIT', '256M');
define('WP_MAX_MEMORY_LIMIT', '512M');

// 自动保存间隔（秒）
define('AUTOSAVE_INTERVAL', 120);

// 修订版本数量限制
define('WP_POST_REVISIONS', 5);

// 垃圾回收周期（天）
define('EMPTY_TRASH_DAYS', 7);

// ============================
// 安全相关配置
// ============================

// 禁用文件编辑
define('DISALLOW_FILE_EDIT', false);

// 强制使用 SSL 登录（生产环境启用）
define('FORCE_SSL_ADMIN', false);

// 安全密钥和盐值（请生成新的随机值用于生产环境）
define('AUTH_KEY',         'put your unique phrase here');
define('SECURE_AUTH_KEY',  'put your unique phrase here');
define('LOGGED_IN_KEY',    'put your unique phrase here');
define('NONCE_KEY',        'put your unique phrase here');
define('AUTH_SALT',        'put your unique phrase here');
define('SECURE_AUTH_SALT', 'put your unique phrase here');
define('LOGGED_IN_SALT',   'put your unique phrase here');
define('NONCE_SALT',       'put your unique phrase here');

// ============================
// SQLite 特定配置
// ============================

// SQLite 性能优化
// 启用 WAL 模式以提高并发性能
define('SQLITE_WAL_MODE', true);

// SQLite 缓存大小（页数）
define('SQLITE_CACHE_SIZE', 10000);

// SQLite 同步模式（NORMAL 提供较好的性能和安全性平衡）
define('SQLITE_SYNCHRONOUS', 'NORMAL');

// ============================
// 多站点配置（可选）
// ============================
// define('WP_ALLOW_MULTISITE', false);

// ============================
// 缓存配置
// ============================

// 禁用对象缓存（SQLite 模式下通常不需要）
define('WP_CACHE', false);

// ============================
// 文件系统配置
// ============================

// 使用直接文件系统方法（避免 FTP 提示）
define('FS_METHOD', 'direct');

// ============================
// 时区配置
// ============================
define('WP_DATE_FORMAT', 'Y-m-d');
define('WP_TIME_FORMAT', 'H:i:s');

// ============================
// 加载 WordPress
// ============================

// 检查 SQLite 数据库文件是否存在，如果不存在则创建
if (!file_exists(DB_FILE)) {
    // 确保数据目录存在
    if (!is_dir(DB_DIR)) {
        @mkdir(DB_DIR, 0755, true);
    }
    
    // 创建空的 SQLite 数据库文件
    if (is_writable(DB_DIR)) {
        touch(DB_FILE);
        chmod(DB_FILE, 0644);
    }
}

// 设置绝对路径
define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
define('WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins');
define('PLUGINDIR', WP_CONTENT_DIR . '/plugins');

// 加载 SQLite 集成插件
define('DB_ENGINE', 'sqlite');

// 加载 WordPress 设置
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/');
}

/** Sets up WordPress vars and included files. */
require_once(ABSPATH . 'wp-settings.php');
