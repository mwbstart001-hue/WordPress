<?php
/**
 * WordPress SQLite Initialization Script
 * 
 * 这个 PHP 脚本用于初始化 WordPress 环境，包括：
 * 1. 检查并创建必要的目录结构
 * 2. 初始化 SQLite 数据库
 * 3. 安装必要的插件
 * 4. 验证配置
 */

class WordPressSQLiteInitializer
{
    private $basePath;
    private $dataPath;
    private $wpContentPath;
    private $logs = [];

    public function __construct()
    {
        $this->basePath = '/var/www/html';
        $this->dataPath = $this->basePath . '/data';
        $this->wpContentPath = $this->basePath . '/wp-content';
    }

    /**
     * 记录日志
     */
    private function log($message, $type = 'INFO')
    {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$type] $message";
        $this->logs[] = $logEntry;
        
        $color = match($type) {
            'ERROR' => "\033[0;31m",
            'WARN' => "\033[1;33m",
            'SUCCESS' => "\033[0;32m",
            default => "\033[0;36m"
        };
        
        echo $color . $logEntry . "\033[0m\n";
    }

    /**
     * 执行初始化
     */
    public function initialize()
    {
        $this->log("Starting WordPress SQLite initialization...", 'INFO');
        
        try {
            // 1. 检查 PHP 扩展
            $this->checkPHPExtensions();
            
            // 2. 创建目录结构
            $this->createDirectoryStructure();
            
            // 3. 初始化 SQLite 数据库
            $this->initializeSQLiteDatabase();
            
            // 4. 安装 SQLite 集成插件
            $this->installSQLitePlugin();
            
            // 5. 配置 WordPress
            $this->configureWordPress();
            
            // 6. 验证安装
            $this->verifyInstallation();
            
            $this->log("Initialization completed successfully!", 'SUCCESS');
            
        } catch (Exception $e) {
            $this->log("Initialization failed: " . $e->getMessage(), 'ERROR');
            exit(1);
        }
    }

    /**
     * 检查必要的 PHP 扩展
     */
    private function checkPHPExtensions()
    {
        $this->log("Checking PHP extensions...", 'INFO');
        
        $required = ['pdo', 'pdo_sqlite', 'sqlite3', 'json', 'mbstring', 'curl'];
        $missing = [];
        
        foreach ($required as $ext) {
            if (!extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }
        
        if (!empty($missing)) {
            throw new Exception("Missing required PHP extensions: " . implode(', ', $missing));
        }
        
        $this->log("All required PHP extensions are available", 'SUCCESS');
    }

    /**
     * 创建目录结构
     */
    private function createDirectoryStructure()
    {
        $this->log("Creating directory structure...", 'INFO');
        
        $directories = [
            $this->dataPath,
            $this->wpContentPath . '/plugins',
            $this->wpContentPath . '/themes',
            $this->wpContentPath . '/uploads',
            $this->wpContentPath . '/upgrade',
            $this->wpContentPath . '/languages'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0755, true)) {
                    throw new Exception("Failed to create directory: $dir");
                }
                $this->log("Created directory: $dir", 'SUCCESS');
            }
        }
        
        // 设置权限
        $this->setPermissions();
    }

    /**
     * 设置文件权限
     */
    private function setPermissions()
    {
        $this->log("Setting file permissions...", 'INFO');
        
        // 设置数据目录权限
        if (is_dir($this->dataPath)) {
            chmod($this->dataPath, 0755);
        }
        
        // 设置上传目录权限
        $uploadsDir = $this->wpContentPath . '/uploads';
        if (is_dir($uploadsDir)) {
            chmod($uploadsDir, 0775);
        }
        
        $this->log("Permissions set successfully", 'SUCCESS');
    }

    /**
     * 初始化 SQLite 数据库
     */
    private function initializeSQLiteDatabase()
    {
        $this->log("Initializing SQLite database...", 'INFO');
        
        $dbFile = $this->dataPath . '/wordpress.db';
        
        // 创建数据库文件（如果不存在）
        if (!file_exists($dbFile)) {
            if (!touch($dbFile)) {
                throw new Exception("Failed to create database file: $dbFile");
            }
            chmod($dbFile, 0644);
            $this->log("Created database file: $dbFile", 'SUCCESS');
        }
        
        // 测试数据库连接
        try {
            $pdo = new PDO('sqlite:' . $dbFile);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // 启用 WAL 模式以提高性能
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA synchronous = NORMAL;');
            $pdo->exec('PRAGMA cache_size = 10000;');
            $pdo->exec('PRAGMA temp_store = MEMORY;');
            
            // 测试查询
            $pdo->query('SELECT 1');
            
            $this->log("SQLite database initialized successfully", 'SUCCESS');
            
        } catch (PDOException $e) {
            throw new Exception("Failed to initialize SQLite database: " . $e->getMessage());
        }
    }

    /**
     * 安装 SQLite 集成插件
     */
    private function installSQLitePlugin()
    {
        $this->log("Installing SQLite Integration plugin...", 'INFO');
        
        $pluginDir = $this->wpContentPath . '/plugins/sqlite-integration';
        $dbPhpFile = $this->wpContentPath . '/db.php';
        
        // 检查插件是否已安装
        if (is_dir($pluginDir)) {
            $this->log("SQLite Integration plugin already installed", 'WARN');
        } else {
            // 从 WordPress 官方仓库下载
            $zipUrl = 'https://downloads.wordpress.org/plugin/sqlite-integration.1.3.zip';
            $zipFile = '/tmp/sqlite-integration.zip';
            
            $this->log("Downloading SQLite Integration plugin...", 'INFO');
            
            // 下载插件
            $ch = curl_init($zipUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            $zipData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode !== 200 || empty($zipData)) {
                $this->log("Failed to download plugin, will try alternative method", 'WARN');
                return;
            }
            
            // 保存并解压
            file_put_contents($zipFile, $zipData);
            
            $zip = new ZipArchive();
            if ($zip->open($zipFile) === TRUE) {
                $zip->extractTo($this->wpContentPath . '/plugins/');
                $zip->close();
                unlink($zipFile);
                $this->log("SQLite Integration plugin installed successfully", 'SUCCESS');
            } else {
                throw new Exception("Failed to extract plugin zip file");
            }
        }
        
        // 复制 db.php 文件到 wp-content 目录
        $sourceDbPhp = $pluginDir . '/db.php';
        if (file_exists($sourceDbPhp) && !file_exists($dbPhpFile)) {
            if (!copy($sourceDbPhp, $dbPhpFile)) {
                throw new Exception("Failed to copy db.php file");
            }
            chmod($dbPhpFile, 0644);
            $this->log("Database integration configured", 'SUCCESS');
        }
    }

    /**
     * 配置 WordPress
     */
    private function configureWordPress()
    {
        $this->log("Configuring WordPress...", 'INFO');
        
        $wpConfig = $this->basePath . '/wp-config.php';
        
        // 检查 wp-config.php 是否存在
        if (!file_exists($wpConfig)) {
            // 从样本文件创建
            $sampleConfig = $this->basePath . '/wp-config-sample.php';
            if (file_exists($sampleConfig)) {
                copy($sampleConfig, $wpConfig);
                chmod($wpConfig, 0644);
                $this->log("Created wp-config.php from sample", 'SUCCESS');
            } else {
                $this->log("wp-config-sample.php not found, skipping config creation", 'WARN');
            }
        }
        
        // 创建 .htaccess 文件
        $htaccess = $this->basePath . '/.htaccess';
        if (!file_exists($htaccess)) {
            $htaccessContent = <<<EOT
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
EOT;
            file_put_contents($htaccess, $htaccessContent);
            chmod($htaccess, 0644);
            $this->log("Created .htaccess file", 'SUCCESS');
        }
    }

    /**
     * 验证安装
     */
    private function verifyInstallation()
    {
        $this->log("Verifying installation...", 'INFO');
        
        $checks = [
            'Base directory exists' => is_dir($this->basePath),
            'Data directory exists' => is_dir($this->dataPath),
            'Database file exists' => file_exists($this->dataPath . '/wordpress.db'),
            'wp-content exists' => is_dir($this->wpContentPath),
            'Plugins directory exists' => is_dir($this->wpContentPath . '/plugins'),
            'Uploads directory exists' => is_dir($this->wpContentPath . '/uploads'),
            'SQLite extension loaded' => extension_loaded('pdo_sqlite'),
        ];
        
        $allPassed = true;
        foreach ($checks as $check => $passed) {
            $status = $passed ? '✓' : '✗';
            $type = $passed ? 'SUCCESS' : 'ERROR';
            $this->log("$status $check", $type);
            if (!$passed) {
                $allPassed = false;
            }
        }
        
        if (!$allPassed) {
            throw new Exception("Some verification checks failed");
        }
        
        $this->log("All verification checks passed!", 'SUCCESS');
    }

    /**
     * 获取日志
     */
    public function getLogs()
    {
        return $this->logs;
    }
}

// 运行初始化
$initializer = new WordPressSQLiteInitializer();
$initializer->initialize();

exit(0);
