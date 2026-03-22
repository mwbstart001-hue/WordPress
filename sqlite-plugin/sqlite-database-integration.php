<?php
/*
Plugin Name: SQLite Database Integration
Plugin URI: https://wordpress.org/plugins/sqlite-database-integration/
Description: Use SQLite instead of MySQL for WordPress database
Version: 1.0.0
Author: WordPress Community
Author URI: https://wordpress.org/
*/

if (!defined('ABSPATH')) {
    exit;
}

define('SQLITE_DB_INTEGRATION_VERSION', '1.0.0');
define('SQLITE_DB_INTEGRATION_PLUGIN_DIR', plugin_dir_path(__FILE__));

if (!file_exists(SQLITE_DB_INTEGRATION_PLUGIN_DIR . 'db.php')) {
    wp_die('SQLite database integration file not found.');
}
