<?php
/**
 * WordPress SQLite Database Driver
 * 
 * This file provides SQLite database support for WordPress by implementing
 * a custom database driver that replaces the core wpdb class.
 * 
 * @package WordPress
 * @subpackage Database
 * @since 1.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * WordPress SQLite Database Access Class
 * 
 * Provides SQLite database support for WordPress.
 * This class handles all database operations using PDO SQLite.
 * 
 * @since 1.0
 */
class wpdb_sqlite {
    /**
     * Database connection handler
     * @var PDO
     */
    public $dbh;

    /**
     * Query result set
     * @var PDOStatement
     */
    public $result;

    /**
     * Last inserted row ID
     * @var int
     */
    public $insert_id = 0;

    /**
     * Number of rows affected by the last query
     * @var int
     */
    public $rows_affected = 0;

    /**
     * Number of rows returned by the last query
     * @var int
     */
    public $num_rows = 0;

    /**
     * Last database error message
     * @var string
     */
    public $last_error = '';

    /**
     * Last SQL query executed
     * @var string
     */
    public $last_query = '';

    /**
     * Results of the last query
     * @var array
     */
    public $last_result = array();

    /**
     * Flag indicating if database connection is active
     * @var bool
     */
    public $ready = false;

    /**
     * Flag indicating if using MySQLi
     * @var bool
     */
    public $use_mysqli = false;

    /**
     * Column information for the last query
     * @var array
     */
    public $col_info = array();

    /**
     * Database username
     * @var string
     */
    public $dbuser = '';

    /**
     * Database password
     * @var string
     */
    public $dbpassword = '';

    /**
     * Database name
     * @var string
     */
    public $dbname = '';

    /**
     * Database host
     * @var string
     */
    public $dbhost = '';

    /**
     * Database charset
     * @var string
     */
    public $charset = 'utf8';

    /**
     * Database collation
     * @var string
     */
    public $collate = '';

    /**
     * Database table prefix
     * @var string
     */
    public $prefix = '';

    /**
     * WordPress base prefix
     * @var string
     */
    public $base_prefix = '';

    /**
     * Flag indicating if showing errors
     * @var bool
     */
    public $show_errors = false;

    /**
     * Flag indicating if suppressing errors
     * @var bool
     */
    public $suppress_errors = false;

    /**
     * Flag indicating if the connection has been flushed
     * @var bool
     */
    public $flush = false;

    /**
     * Flag indicating if comments should be filtered
     * @var bool
     */
    public $filter = false;

    /**
     * Debug mode flag
     * @var bool
     */
    public $debug = false;

    /**
     * The number of queries executed
     * @var int
     */
    public $num_queries = 0;

    /**
     * Field types for table columns
     * @var array
     */
    public $field_types = array();

    /**
     * WordPress options cache
     * @var array
     */
    public $options = array();

    /**
     * Whether to use MySQL (false for SQLite)
     * @var bool
     */
    public $is_mysql = false;

    /**
     * Error message storage
     * @var string
     */
    public $error = '';

    /**
     * Array of queries executed
     * @var array
     */
    public $queries = array();

    /**
     * The amount of time spent executing queries
     * @var float
     */
    public $time_total = 0;

    /**
     * Constructor - connects to the database
     * 
     * @param string $dbuser Database username (not used for SQLite)
     * @param string $dbpassword Database password (not used for SQLite)
     * @param string $dbname Database name (not used for SQLite)
     * @param string $dbhost Database host (not used for SQLite)
     */
    public function __construct($dbuser, $dbpassword, $dbname, $dbhost) {
        $this->dbuser = $dbuser;
        $this->dbpassword = $dbpassword;
        $this->dbname = $dbname;
        $this->dbhost = $dbhost;
        
        $this->init_charset();
        $this->db_connect();
    }

    /**
     * Initialize character set
     */
    public function init_charset() {
        $this->charset = 'utf8';
        $this->collate = '';
    }

    /**
     * Set the table prefix
     * 
     * @param string $prefix Table prefix
     * @return string|WP_Error Table prefix or error object
     */
    public function set_prefix($prefix) {
        $this->prefix = $prefix;
        $this->base_prefix = $prefix;
        return $prefix;
    }

    /**
     * Set SQL mode
     * 
     * @param array $modes Optional. An array of SQL modes.
     * @param string $options Optional. Can be ALL, for all modes, or RESET, to reset first. Default 'ALL'.
     */
    public function set_sql_mode($modes = array(), $options = 'ALL') {
        // SQLite doesn't use SQL modes like MySQL
    }

    /**
     * Connect to SQLite database
     * 
     * @param bool $allow_bail Whether to allow bailing on error
     * @return bool True on success, false on failure
     */
    public function db_connect($allow_bail = true) {
        try {
            $db_file = defined('DB_FILE') ? DB_FILE : ABSPATH . 'database/wordpress.db';
            
            // Create database directory if it doesn't exist
            $db_dir = dirname($db_file);
            if (!file_exists($db_dir)) {
                @mkdir($db_dir, 0755, true);
            }
            
            $this->dbh = new PDO('sqlite:' . $db_file);
            $this->dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->ready = true;
            
            // Enable foreign key constraints
            $this->dbh->exec('PRAGMA foreign_keys = ON');
            
            // Set journal mode for better performance
            $this->dbh->exec('PRAGMA journal_mode = WAL');
            
            return true;
        } catch (PDOException $e) {
            $this->last_error = $e->getMessage();
            error_log('SQLite Connection Error: ' . $e->getMessage());
            if ($allow_bail) {
                $this->bail('数据库连接失败: ' . $e->getMessage() . '<br>数据库文件: ' . $db_file);
            }
            return false;
        }
    }

    /**
     * Bail out if there's an error
     * 
     * @param string $message Error message
     * @param string $error_code Optional. Error code.
     */
    public function bail($message, $error_code = '500') {
        if (function_exists('wp_die')) {
            wp_die($message);
        } else {
            die($message);
        }
    }

    /**
     * Execute a database query
     * 
     * @param string $query SQL query to execute
     * @return int|bool Number of rows affected/selected, or false on error
     */
    public function query($query) {
        if (!$this->ready) {
            return false;
        }

        $this->flush();
        $this->last_query = $query;
        $this->num_queries++;

        $start_time = microtime(true);

        try {
            // Convert MySQL syntax to SQLite compatible syntax
            $query = $this->convert_mysql_to_sqlite($query);
            
            // Execute the query
            $this->result = $this->dbh->query($query);
            
            if ($this->result === false) {
                $error = $this->dbh->errorInfo();
                $this->last_error = isset($error[2]) ? $error[2] : 'Unknown error';
                error_log('SQLite Query Error: ' . $this->last_error . ' - Query: ' . $query);
                return false;
            }

            // Get number of affected/selected rows
            $this->rows_affected = $this->result->rowCount();
            $this->num_rows = $this->rows_affected;
            
            // Get insert ID for INSERT/REPLACE queries
            if (preg_match('/^\s*(INSERT|REPLACE|CREATE)/i', $query)) {
                $this->insert_id = (int) $this->dbh->lastInsertId();
            }

            // Store results for SELECT queries
            if (preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN|PRAGMA)/i', $query)) {
                $this->last_result = $this->result->fetchAll(PDO::FETCH_OBJ);
                $this->num_rows = count($this->last_result);
                $this->rows_affected = $this->num_rows;
            }

            $this->time_total += microtime(true) - $start_time;

            return $this->rows_affected;
        } catch (PDOException $e) {
            $this->last_error = $e->getMessage();
            error_log('SQLite Exception: ' . $e->getMessage() . ' - Query: ' . $query);
            return false;
        }
    }

    /**
     * Retrieve an entire SQL result set from the database
     * 
     * @param string|null $query SQL query
     * @param string $output Output type (OBJECT, OBJECT_K, ARRAY_A, ARRAY_N)
     * @return array|object|null Database query results
     */
    public function get_results($query = null, $output = OBJECT) {
        if (!$this->ready) {
            return null;
        }

        if ($query) {
            $this->query($query);
        }

        if (!$this->result && empty($this->last_result)) {
            return null;
        }

        $results = array();
        
        // Use cached results if available
        if (!empty($this->last_result) && !$query) {
            foreach ($this->last_result as $row_obj) {
                $row = (array)$row_obj;
                switch ($output) {
                    case OBJECT:
                        $results[] = $row_obj;
                        break;
                    case OBJECT_K:
                        $key = reset($row);
                        $results[$key] = $row_obj;
                        break;
                    case ARRAY_A:
                        $results[] = $row;
                        break;
                    case ARRAY_N:
                        $results[] = array_values($row);
                        break;
                }
            }
            return $results;
        }

        // Fetch fresh results
        while ($row = $this->result->fetch(PDO::FETCH_ASSOC)) {
            switch ($output) {
                case OBJECT:
                    $results[] = (object)$row;
                    break;
                case OBJECT_K:
                    $key = reset($row);
                    $results[$key] = (object)$row;
                    break;
                case ARRAY_A:
                    $results[] = $row;
                    break;
                case ARRAY_N:
                    $results[] = array_values($row);
                    break;
            }
        }

        return $results;
    }

    /**
     * Retrieve a single row from the database
     * 
     * @param string|null $query SQL query
     * @param string $output Output type (OBJECT, ARRAY_A, ARRAY_N)
     * @param int $y Row index to retrieve
     * @return object|array|null Database query result
     */
    public function get_row($query = null, $output = OBJECT, $y = 0) {
        if (!$this->ready) {
            return null;
        }

        if ($query) {
            $this->query($query);
        }

        if (!$this->result && empty($this->last_result)) {
            return null;
        }

        // Use cached results if available
        if (!empty($this->last_result) && !$query) {
            if (!isset($this->last_result[$y])) {
                return null;
            }
            $row = (array)$this->last_result[$y];
        } else {
            $rows = $this->result->fetchAll(PDO::FETCH_ASSOC);
            if (!isset($rows[$y])) {
                return null;
            }
            $row = $rows[$y];
        }

        switch ($output) {
            case OBJECT:
                return (object)$row;
            case ARRAY_A:
                return $row;
            case ARRAY_N:
                return array_values($row);
        }

        return null;
    }

    /**
     * Retrieve a single variable from the database
     * 
     * @param string|null $query SQL query
     * @param int $x Column index
     * @param int $y Row index
     * @return string|null Database query result
     */
    public function get_var($query = null, $x = 0, $y = 0) {
        if (!$this->ready) {
            return null;
        }

        if ($query) {
            $this->query($query);
        }

        if (!$this->result && empty($this->last_result)) {
            return null;
        }

        // Use cached results if available
        if (!empty($this->last_result) && !$query) {
            if (!isset($this->last_result[$y])) {
                return null;
            }
            $row = (array)$this->last_result[$y];
            $row_values = array_values($row);
            return isset($row_values[$x]) ? $row_values[$x] : null;
        }

        $rows = $this->result->fetchAll(PDO::FETCH_NUM);
        
        if (!isset($rows[$y][$x])) {
            return null;
        }

        return $rows[$y][$x];
    }

    /**
     * Retrieve a single column from the database
     * 
     * @param string|null $query SQL query
     * @param int $x Column index
     * @return array Database query results
     */
    public function get_col($query = null, $x = 0) {
        if (!$this->ready) {
            return array();
        }

        if ($query) {
            $this->query($query);
        }

        if (!$this->result && empty($this->last_result)) {
            return array();
        }

        $column = array();
        
        // Use cached results if available
        if (!empty($this->last_result) && !$query) {
            foreach ($this->last_result as $row_obj) {
                $row = array_values((array)$row_obj);
                $column[] = isset($row[$x]) ? $row[$x] : null;
            }
            return $column;
        }

        while ($row = $this->result->fetch(PDO::FETCH_NUM)) {
            $column[] = isset($row[$x]) ? $row[$x] : null;
        }

        return $column;
    }

    /**
     * Escape special characters in a string for use in an SQL statement
     * 
     * @param string $data String to escape
     * @return string Escaped string
     */
    public function escape($data) {
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                if (is_array($v)) {
                    $data[$k] = $this->escape($v);
                } else {
                    $data[$k] = $this->escape_by_ref($v);
                }
            }
        } else {
            $data = $this->escape_by_ref($data);
        }
        return $data;
    }

    /**
     * Alias for escape() method - WordPress compatibility
     * 
     * @param string|array $data String or array to escape
     * @return string|array Escaped string or array
     */
    public function _escape($data) {
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                if (is_array($v)) {
                    $data[$k] = $this->_escape($v);
                } else {
                    $data[$k] = $this->escape_by_ref($v);
                }
            }
            return $data;
        }
        return $this->escape_by_ref($data);
    }

    /**
     * Escape special characters in a string (by reference)
     * 
     * @param string $data String to escape
     * @return string Escaped string
     */
    public function escape_by_ref(&$data) {
        if (!is_string($data)) {
            return $data;
        }
        // Remove quotes added by PDO::quote
        $quoted = $this->dbh->quote($data);
        return substr($quoted, 1, -1);
    }

    /**
     * Real escape, for backwards compatibility
     * 
     * @param string $string String to escape
     * @return string Escaped string
     */
    public function _real_escape($string) {
        return $this->escape($string);
    }

    /**
     * Insert a row into a table
     * 
     * @param string $table Table name
     * @param array $data Data to insert (column => value)
     * @param array|string $format Format for each value
     * @return int|false Number of rows inserted, or false on error
     */
    public function insert($table, $data, $format = null) {
        $data = $this->process_fields($table, $data, $format);
        if ($data === false) {
            return false;
        }

        $fields = array_keys($data);
        $fields_str = implode(', ', $fields);
        
        $placeholders = array();
        foreach ($data as $value) {
            if (is_int($value) || is_float($value)) {
                $placeholders[] = $value;
            } elseif (is_null($value)) {
                $placeholders[] = 'NULL';
            } else {
                $placeholders[] = $this->dbh->quote($value);
            }
        }
        $values_str = implode(', ', $placeholders);

        $sql = "INSERT INTO $table ($fields_str) VALUES ($values_str)";
        
        return $this->query($sql);
    }

    /**
     * Update a row in a table
     * 
     * @param string $table Table name
     * @param array $data Data to update (column => value)
     * @param array $where WHERE conditions (column => value)
     * @param array|string $format Format for each value
     * @param array|string $where_format Format for each WHERE condition
     * @return int|false Number of rows updated, or false on error
     */
    public function update($table, $data, $where, $format = null, $where_format = null) {
        $data = $this->process_fields($table, $data, $format);
        if ($data === false) {
            return false;
        }

        $where = $this->process_fields($table, $where, $where_format);
        if ($where === false) {
            return false;
        }

        $fields = array();
        foreach ($data as $k => $v) {
            if (is_int($v) || is_float($v)) {
                $fields[] = "$k = $v";
            } elseif (is_null($v)) {
                $fields[] = "$k = NULL";
            } else {
                $fields[] = "$k = " . $this->dbh->quote($v);
            }
        }
        $fields_str = implode(', ', $fields);

        $where_clause = array();
        foreach ($where as $k => $v) {
            if (is_int($v) || is_float($v)) {
                $where_clause[] = "$k = $v";
            } elseif (is_null($v)) {
                $where_clause[] = "$k IS NULL";
            } else {
                $where_clause[] = "$k = " . $this->dbh->quote($v);
            }
        }
        $where_str = implode(' AND ', $where_clause);

        $sql = "UPDATE $table SET $fields_str WHERE $where_str";
        
        return $this->query($sql);
    }

    /**
     * Delete rows from a table
     * 
     * @param string $table Table name
     * @param array $where WHERE conditions (column => value)
     * @param array|string $where_format Format for each WHERE condition
     * @return int|false Number of rows deleted, or false on error
     */
    public function delete($table, $where, $where_format = null) {
        if (!is_array($where)) {
            return false;
        }

        $where = $this->process_fields($table, $where, $where_format);
        if ($where === false) {
            return false;
        }

        $where_clause = array();
        foreach ($where as $k => $v) {
            if (is_int($v) || is_float($v)) {
                $where_clause[] = "$k = $v";
            } elseif (is_null($v)) {
                $where_clause[] = "$k IS NULL";
            } else {
                $where_clause[] = "$k = " . $this->dbh->quote($v);
            }
        }
        $where_str = implode(' AND ', $where_clause);

        $sql = "DELETE FROM $table WHERE $where_str";
        
        return $this->query($sql);
    }

    /**
     * Process fields for insert/update/delete operations
     * 
     * @param string $table Table name
     * @param array $data Data to process
     * @param array|string $format Format for each value
     * @return array|false Processed data, or false on error
     */
    protected function process_fields($table, $data, $format) {
        if (!is_array($data)) {
            return false;
        }

        if (empty($data)) {
            return false;
        }

        return $data;
    }

    /**
     * Convert MySQL specific syntax to SQLite compatible syntax
     * 
     * @param string $query SQL query
     * @return string Converted SQL query
     */
    protected function convert_mysql_to_sqlite($query) {
        // Replace AUTO_INCREMENT with AUTOINCREMENT
        $query = preg_replace('/\s+AUTO_INCREMENT\s*/i', ' AUTOINCREMENT ', $query);
        
        // Remove UNSIGNED keyword
        $query = preg_replace('/\s+UNSIGNED\s*/i', ' ', $query);
        
        // Remove ENGINE specification
        $query = preg_replace('/\s+ENGINE\s*=\s*(InnoDB|MyISAM|MEMORY|ARCHIVE|CSV)/i', '', $query);
        
        // Remove DEFAULT CHARSET specification
        $query = preg_replace('/\s+DEFAULT CHARSET\s*=\s*\w+/i', '', $query);
        $query = preg_replace('/\s+CHARSET\s*=\s*\w+/i', '', $query);
        
        // Remove COLLATE specification
        $query = preg_replace('/\s+COLLATE\s*=\s*\w+/i', '', $query);
        
        // Replace NOW() with SQLite equivalent
        $query = preg_replace('/NOW\(\)/i', "datetime('now')", $query);
        
        // Replace UNIX_TIMESTAMP() with SQLite equivalent
        $query = preg_replace('/UNIX_TIMESTAMP\(\)/i', "strftime('%s', 'now')", $query);
        
        // Replace RAND() with SQLite RANDOM()
        $query = preg_replace('/RAND\(\)/i', "RANDOM()", $query);
        
        // Replace UUID() with SQLite random blob
        $query = preg_replace('/UUID\(\)/i', "hex(randomblob(16))", $query);
        
        // Replace CONCAT() with SQLite || concatenation
        if (stripos($query, 'CONCAT(') !== false) {
            $query = preg_replace_callback(
                '/CONCAT\(([^)]+)\)/i',
                function($matches) {
                    $params = explode(',', $matches[1]);
                    return '(' . implode(' || ', $params) . ')';
                },
                $query
            );
        }
        
        // Replace IF() with CASE statement
        if (stripos($query, 'IF(') !== false) {
            $query = preg_replace_callback(
                '/IF\(([^,]+),([^,]+),([^)]+)\)/i',
                function($matches) {
                    return '(CASE WHEN ' . trim($matches[1]) . ' THEN ' . trim($matches[2]) . ' ELSE ' . trim($matches[3]) . ' END)';
                },
                $query
            );
        }
        
        // Replace DATE_ADD() with SQLite date arithmetic
        if (stripos($query, 'DATE_ADD(') !== false) {
            $query = preg_replace_callback(
                '/DATE_ADD\(([^,]+),\s*INTERVAL\s+(\d+)\s+(\w+)\)/i',
                function($matches) {
                    $date = trim($matches[1]);
                    $value = trim($matches[2]);
                    $unit = strtolower(trim($matches[3]));
                    return "datetime($date, '+$value $unit')";
                },
                $query
            );
        }
        
        // Replace DATE_SUB() with SQLite date arithmetic
        if (stripos($query, 'DATE_SUB(') !== false) {
            $query = preg_replace_callback(
                '/DATE_SUB\(([^,]+),\s*INTERVAL\s+(\d+)\s+(\w+)\)/i',
                function($matches) {
                    $date = trim($matches[1]);
                    $value = trim($matches[2]);
                    $unit = strtolower(trim($matches[3]));
                    return "datetime($date, '-$value $unit')";
                },
                $query
            );
        }
        
        // Handle YEAR() function
        $query = preg_replace('/YEAR\(([^)]+)\)/i', "strftime('%Y', $1)", $query);
        
        // Handle MONTH() function
        $query = preg_replace('/MONTH\(([^)]+)\)/i', "strftime('%m', $1)", $query);
        
        // Handle DAY() function
        $query = preg_replace('/DAY\(([^)]+)\)/i', "strftime('%d', $1)", $query);
        
        // Handle HOUR() function
        $query = preg_replace('/HOUR\(([^)]+)\)/i', "strftime('%H', $1)", $query);
        
        // Handle MINUTE() function
        $query = preg_replace('/MINUTE\(([^)]+)\)/i', "strftime('%M', $1)", $query);
        
        // Handle SECOND() function
        $query = preg_replace('/SECOND\(([^)]+)\)/i', "strftime('%S', $1)", $query);
        
        // Replace MySQL LIKE BINARY with SQLite LIKE (case-sensitive in SQLite)
        $query = preg_replace('/LIKE BINARY/i', 'LIKE', $query);
        
        return $query;
    }

    /**
     * Flush cached results and reset state
     */
    public function flush() {
        $this->last_result = array();
        $this->col_info = array();
        $this->last_query = null;
        $this->rows_affected = 0;
        $this->num_rows = 0;
        $this->last_error = '';
        $this->result = null;
        $this->insert_id = 0;
    }

    /**
     * Close the database connection
     */
    public function close() {
        $this->dbh = null;
    }

    /**
     * Get the database server version
     * 
     * @return string Server version
     */
    public function db_version() {
        return $this->dbh->getAttribute(PDO::ATTR_SERVER_VERSION);
    }

    /**
     * Check if the database supports a specific capability
     * 
     * @param string $db_cap Capability to check
     * @return bool True if supported, false otherwise
     */
    public function has_cap($db_cap) {
        $caps = array(
            'collation',
            'group_concat',
            'subqueries',
            'set_charset',
            'utf8mb4',
        );

        return in_array($db_cap, $caps);
    }

    /**
     * Print the last database error
     * 
     * @param string $str Error message prefix
     */
    public function print_error($str = '') {
        error_log('WordPress Database Error: ' . $this->last_error . ' - Query: ' . $this->last_query);
        if ($this->show_errors) {
            echo '<div class="error"><p>' . $this->last_error . '</p></div>';
        }
    }

    /**
     * Enable showing of database errors
     * 
     * @return true Always returns true
     */
    public function show_errors() {
        $this->show_errors = true;
        return true;
    }

    /**
     * Disable showing of database errors
     * 
     * @return false Always returns false
     */
    public function hide_errors() {
        $this->show_errors = false;
        return false;
    }

    /**
     * Suppress database errors
     * 
     * @param bool $suppress Optional. Whether to suppress errors. Default true.
     * @return bool The previous value of $suppress_errors
     */
    public function suppress_errors($suppress = true) {
        $old = $this->suppress_errors;
        $this->suppress_errors = $suppress;
        return $old;
    }

    /**
     * Prepare a SQL query for safe execution
     * 
     * @param string $query SQL query with placeholders
     * @param mixed ...$args Arguments to replace placeholders
     * @return string|false Prepared SQL statement
     */
    public function prepare($query, ...$args) {
        if (is_null($query)) {
            return;
        }

        $args = func_get_args();
        array_shift($args);
        
        if (isset($args[0]) && is_array($args[0]) && count($args) === 1) {
            $args = $args[0];
        }

        $query = str_replace("'%s'", '%s', $query);
        $query = str_replace('"%s"', '%s', $query);
        $query = str_replace('%s', "'%s'", $query);

        $query = vsprintf($query, $args);

        return $query;
    }

    /**
     * Get the charset collate
     * 
     * @return string Charset collate
     */
    public function get_charset_collate() {
        return '';
    }

    /**
     * Get database tables
     * 
     * @param bool $prefix Optional. Whether to include table prefix. Default false.
     * @param int $blog_id Optional. Blog ID. Default null.
     * @return array Array of table names
     */
    public function tables($prefix = false, $blog_id = null) {
        $tables = array(
            'posts',
            'comments',
            'links',
            'options',
            'postmeta',
            'terms',
            'term_taxonomy',
            'term_relationships',
            'termmeta',
            'commentmeta',
            'users',
            'usermeta',
        );

        if ($prefix) {
            foreach ($tables as $k => $table) {
                $tables[$k] = $this->prefix . $table;
            }
        }

        return $tables;
    }
}

// Create global database object
global $wpdb;
$wpdb = new wpdb_sqlite(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);

// Ensure $wpdb is available in the global scope
$GLOBALS['wpdb'] = $wpdb;

// Load database errors
$wpdb->show_errors = WP_DEBUG;
