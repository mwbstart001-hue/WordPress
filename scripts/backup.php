<?php
/**
 * WordPress SQLite Backup Script
 * 
 * 用于备份和恢复 WordPress SQLite 数据库
 */

class WordPressSQLiteBackup
{
    private $dbFile;
    private $backupDir;
    private $logs = [];

    public function __construct()
    {
        $this->dbFile = '/var/www/html/data/wordpress.db';
        $this->backupDir = '/var/www/html/data/backups';
    }

    /**
     * 记录日志
     */
    private function log($message, $type = 'INFO')
    {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$type] $message";
        $this->logs[] = $logEntry;
        echo $logEntry . "\n";
    }

    /**
     * 创建备份
     */
    public function backup()
    {
        $this->log("Starting database backup...", 'INFO');

        if (!file_exists($this->dbFile)) {
            throw new Exception("Database file not found: " . $this->dbFile);
        }

        // 创建备份目录
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }

        $backupFile = $this->backupDir . '/wordpress_' . date('Y-m-d_H-i-s') . '.db';

        // 使用 SQLite 的备份功能
        try {
            $source = new SQLite3($this->dbFile, SQLITE3_OPEN_READONLY);
            $backup = new SQLite3($backupFile);

            // 使用 SQLite 的 backup API
            $source->backup($backup);

            $source->close();
            $backup->close();

            chmod($backupFile, 0644);

            $this->log("Backup created successfully: " . basename($backupFile), 'SUCCESS');
            $this->log("Backup size: " . $this->formatBytes(filesize($backupFile)), 'INFO');

            return $backupFile;

        } catch (Exception $e) {
            throw new Exception("Backup failed: " . $e->getMessage());
        }
    }

    /**
     * 恢复备份
     */
    public function restore($backupFile)
    {
        $this->log("Starting database restore...", 'INFO');

        if (!file_exists($backupFile)) {
            throw new Exception("Backup file not found: " . $backupFile);
        }

        // 创建当前数据库的临时备份
        $tempBackup = $this->dbFile . '.tmp';
        if (file_exists($this->dbFile)) {
            copy($this->dbFile, $tempBackup);
        }

        try {
            // 替换数据库文件
            if (!copy($backupFile, $this->dbFile)) {
                throw new Exception("Failed to copy backup file");
            }

            chmod($this->dbFile, 0644);

            // 删除临时备份
            if (file_exists($tempBackup)) {
                unlink($tempBackup);
            }

            $this->log("Database restored successfully from: " . basename($backupFile), 'SUCCESS');

        } catch (Exception $e) {
            // 恢复失败，还原临时备份
            if (file_exists($tempBackup)) {
                copy($tempBackup, $this->dbFile);
                unlink($tempBackup);
            }
            throw $e;
        }
    }

    /**
     * 列出所有备份
     */
    public function listBackups()
    {
        $backups = [];

        if (!is_dir($this->backupDir)) {
            return $backups;
        }

        $files = glob($this->backupDir . '/wordpress_*.db');
        foreach ($files as $file) {
            $backups[] = [
                'file' => basename($file),
                'path' => $file,
                'size' => $this->formatBytes(filesize($file)),
                'created' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }

        // 按时间倒序排列
        usort($backups, function($a, $b) {
            return strtotime($b['created']) - strtotime($a['created']);
        });

        return $backups;
    }

    /**
     * 清理旧备份
     */
    public function cleanup($keepCount = 10)
    {
        $this->log("Cleaning up old backups (keeping last $keepCount)...", 'INFO');

        $backups = $this->listBackups();

        if (count($backups) <= $keepCount) {
            $this->log("No old backups to clean up", 'INFO');
            return;
        }

        $toDelete = array_slice($backups, $keepCount);
        foreach ($toDelete as $backup) {
            if (unlink($backup['path'])) {
                $this->log("Deleted old backup: " . $backup['file'], 'INFO');
            }
        }

        $this->log("Cleanup completed", 'SUCCESS');
    }

    /**
     * 格式化字节大小
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

// 命令行接口
if (php_sapi_name() === 'cli') {
    $backup = new WordPressSQLiteBackup();

    if ($argc < 2) {
        echo "Usage: php backup.php [backup|restore|list|cleanup] [args...]\n";
        echo "  backup           - Create a new backup\n";
        echo "  restore <file>   - Restore from backup\n";
        echo "  list             - List all backups\n";
        echo "  cleanup [count]  - Clean up old backups (default: keep 10)\n";
        exit(1);
    }

    $command = $argv[1];

    try {
        switch ($command) {
            case 'backup':
                $backup->backup();
                break;

            case 'restore':
                if (!isset($argv[2])) {
                    echo "Error: Please specify backup file\n";
                    exit(1);
                }
                $backup->restore($argv[2]);
                break;

            case 'list':
                $backups = $backup->listBackups();
                if (empty($backups)) {
                    echo "No backups found\n";
                } else {
                    echo "Available backups:\n";
                    echo str_repeat('-', 80) . "\n";
                    printf("%-30s %-15s %-20s\n", "File", "Size", "Created");
                    echo str_repeat('-', 80) . "\n";
                    foreach ($backups as $b) {
                        printf("%-30s %-15s %-20s\n", $b['file'], $b['size'], $b['created']);
                    }
                }
                break;

            case 'cleanup':
                $keepCount = isset($argv[2]) ? intval($argv[2]) : 10;
                $backup->cleanup($keepCount);
                break;

            default:
                echo "Unknown command: $command\n";
                exit(1);
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
