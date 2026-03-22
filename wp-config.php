<?php
/**
 * WordPress基础配置文件。
 *
 * 这个文件被安装程序用于自动生成wp-config.php配置文件，
 * 您可以手动复制这个文件，并重命名为"wp-config.php"，
 * 然后填入相关信息。
 *
 * 这个文件包含以下配置选项：
 *
 * * MySQL设置 - 请从您的服务商获取相关信息
 * * 数据库表名前缀
 * * 密匙
 * * WordPress本地化语言设置
 * * ABSPATH
 *
 * @link https://wordpress.org/documentation/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** SQLite数据库配置 ** //
define('DB_TYPE', 'sqlite');
define('DB_FILE', __DIR__ . '/database/wordpress.db');
define('DB_DIR', __DIR__ . '/database/');

// 数据库配置（用于兼容）
define('DB_NAME', 'wordpress');
define('DB_USER', 'root');
define('DB_PASSWORD', 'password');
define('DB_HOST', 'localhost');
define('DB_CHARSET', 'utf8');
define('DB_COLLATE', '');

// ** 数据库表前缀 ** //
$table_prefix = 'wp_';

/**#@+
 * 身份认证唯一密匙和盐。
 *
 * 将它们改为不同的唯一短语！
 * 您可以使用 {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org密钥生成服务} 生成
 *
 * @since 2.6.0
 */
define('AUTH_KEY',         'put your unique phrase here');
define('SECURE_AUTH_KEY',  'put your unique phrase here');
define('LOGGED_IN_KEY',    'put your unique phrase here');
define('NONCE_KEY',        'put your unique phrase here');
define('AUTH_SALT',        'put your unique phrase here');
define('SECURE_AUTH_SALT', 'put your unique phrase here');
define('LOGGED_IN_SALT',   'put your unique phrase here');
define('NONCE_SALT',       'put your unique phrase here');

/**#@-*/

/**
 * WordPress数据库表名前缀。
 *
 * 如果您有给每个WordPress实例单独的数据库前缀的需求，
 * 您可以在这里修改前缀。只能使用数字、字母和下划线。
 */
$table_prefix = 'wp_';

/**
 * 开发人员：WordPress调试模式。
 *
 * 将此值设置为true以启用开发过程中的通知显示。
 * 强烈建议插件和主题开发人员在其开发环境中使用WP_DEBUG。
 *
 * 有关可用于调试的其他常量的信息，
 * 请参阅文档。
 *
 * @link https://wordpress.org/documentation/article/debugging-in-wordpress/
 */
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', true);

/* 好了！请不要再继续编辑。请保存本文件。使用愉快！ */

/** WordPress目录的绝对路径。 */
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

// 加载自定义数据库驱动
require_once ABSPATH . 'db.php';

/** 设置WordPress变量和包含文件。 */
require_once ABSPATH . 'wp-settings.php';
