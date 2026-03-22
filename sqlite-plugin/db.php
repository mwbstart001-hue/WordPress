<?php
if (!defined('ABSPATH')) {
    exit;
}

class SQLite_DB {
    private $pdo;
    private $table_prefix;
    private $last_query;
    
    public function __construct() {
        $db_dir = defined('DB_DIR') ? DB_DIR : ABSPATH . 'wp-content/database';
        $db_file = defined('DB_FILE') ? DB_FILE : '.ht.sqlite';
        $db_path = $db_dir . '/' . $db_file;
        
        if (!is_dir($db_dir)) {
            wp_mkdir_p($db_dir);
        }
        
        try {
            $this->pdo = new PDO('sqlite:' . $db_path);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
            $this->table_prefix = $GLOBALS['table_prefix'];
        } catch (PDOException $e) {
            wp_die('Database connection failed: ' . $e->getMessage());
        }
    }
    
    public function query($query) {
        $this->last_query = $query;
        try {
            return $this->pdo->query($query);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function get_results($query, $output = OBJECT) {
        $stmt = $this->query($query);
        if ($stmt) {
            return $stmt->fetchAll($output == OBJECT ? PDO::FETCH_OBJ : PDO::FETCH_ASSOC);
        }
        return [];
    }
    
    public function get_row($query, $output = OBJECT, $y = 0) {
        $results = $this->get_results($query, $output);
        return isset($results[$y]) ? $results[$y] : null;
    }
    
    public function get_var($query, $x = 0, $y = 0) {
        $results = $this->get_results($query, ARRAY_N);
        if (isset($results[$y][$x])) {
            return $results[$y][$x];
        }
        return null;
    }
    
    public function get_col($query, $x = 0) {
        $results = $this->get_results($query, ARRAY_N);
        $col = [];
        foreach ($results as $row) {
            if (isset($row[$x])) {
                $col[] = $row[$x];
            }
        }
        return $col;
    }
    
    public function insert($table, $data, $format = null) {
        $table = $this->table_prefix . $table;
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute(array_values($data));
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function update($table, $data, $where, $format = null, $where_format = null) {
        $table = $this->table_prefix . $table;
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = ?";
        }
        $set_clause = implode(', ', $set);
        
        $where_clause = [];
        foreach ($where as $key => $value) {
            $where_clause[] = "$key = ?";
        }
        $where_str = implode(' AND ', $where_clause);
        
        $sql = "UPDATE $table SET $set_clause WHERE $where_str";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute(array_merge(array_values($data), array_values($where)));
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function delete($table, $where, $where_format = null) {
        $table = $this->table_prefix . $table;
        $where_clause = [];
        foreach ($where as $key => $value) {
            $where_clause[] = "$key = ?";
        }
        $where_str = implode(' AND ', $where_clause);
        
        $sql = "DELETE FROM $table WHERE $where_str";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute(array_values($where));
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function prepare($query, ...$args) {
        if (is_array($args[0])) {
            $args = $args[0];
        }
        return vsprintf(str_replace(['%s', '%d', '%f'], ['?', '?', '?'], $query), $args);
    }
    
    public function insert_id() {
        return $this->pdo->lastInsertId();
    }
    
    public function get_table_from_query($query) {
        if (preg_match('/FROM\s+(\w+)/i', $query, $matches)) {
            return $matches[1];
        }
        return '';
    }
}

global $wpdb;
$wpdb = new SQLite_DB();
