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
