# WordPress + SQLite Docker 本地部署方案

## 项目概述

本项目提供了一个完整的 WordPress 本地部署方案，使用 SQLite 替代传统的 MySQL 数据库，通过 Docker 容器化部署。

## 架构设计

```
┌─────────────────────────────────────────────────────────────┐
│                    Docker Container                         │
│  ┌─────────────────────────────────────────────────────┐   │
│  │                 WordPress (PHP 8.2)                 │   │
│  │  ┌─────────────────────────────────────────────┐   │   │
│  │  │         WordPress Core (Apache)             │   │   │
│  │  └─────────────────────────────────────────────┘   │   │
│  │  ┌─────────────────────────────────────────────┐   │   │
│  │  │     SQLite Integration Plugin               │   │   │
│  │  │  (WordPress SQLite Database Integration)    │   │   │
│  │  └─────────────────────────────────────────────┘   │   │
│  │  ┌─────────────────────────────────────────────┐   │   │
│  │  │         SQLite Database                     │   │   │
│  │  │    /var/www/html/data/wordpress.db          │   │   │
│  │  └─────────────────────────────────────────────┘   │   │
│  └─────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
                    http://localhost:8080
```

## 项目结构

```
.
├── Dockerfile                    # Docker 镜像构建文件
├── docker-compose.yml            # Docker Compose 配置
├── deploy.sh                     # 部署脚本（纯 Docker 命令）
├── Makefile                      # Make 命令快捷方式
├── README.md                     # 项目说明文档
├── config/
│   └── wp-config.php            # WordPress 配置文件（SQLite 模式）
├── php/
│   └── custom.ini               # PHP 自定义配置
├── scripts/
│   ├── entrypoint.sh            # Docker 入口点脚本
│   ├── init-wordpress.php       # WordPress 初始化 PHP 脚本
│   └── backup.php               # 数据库备份/恢复脚本
└── data/                        # 数据目录（自动创建）
    ├── wordpress.db             # SQLite 数据库文件
    └── backups/                 # 备份目录
```

## 核心特性

### 1. SQLite 数据库替代 MySQL

- **无需单独的数据库容器**：SQLite 是嵌入式数据库，数据存储在单个文件中
- **零配置**：无需配置数据库用户、密码、端口等
- **便携性**：整个数据库就是一个文件，易于备份和迁移
- **性能优化**：配置了 WAL 模式、内存缓存等优化选项

### 2. Docker 容器化部署

- **单容器架构**：WordPress + SQLite 在一个容器中运行
- **数据持久化**：通过 Docker volumes 持久化数据
- **健康检查**：内置健康检查端点
- **自动重启**：配置容器自动重启策略

### 3. PHP 辅助脚本

- **初始化脚本**：自动安装 SQLite 集成插件、配置环境
- **备份脚本**：支持数据库备份、恢复、清理功能
- **健康检查**：提供 JSON 格式的健康状态接口

## 快速开始

### 方式一：使用部署脚本（推荐）

```bash
# 完整安装（构建镜像 + 启动容器）
./deploy.sh install

# 其他命令
./deploy.sh build      # 构建 Docker 镜像
./deploy.sh start      # 启动容器
./deploy.sh stop       # 停止容器
./deploy.sh restart    # 重启容器
./deploy.sh status     # 查看状态
./deploy.sh logs       # 查看日志
./deploy.sh shell      # 进入容器 shell
./deploy.sh clean      # 清理所有资源
```

### 方式二：使用 Docker Compose

```bash
# 构建并启动
docker-compose up -d --build

# 查看状态
docker-compose ps

# 查看日志
docker-compose logs -f

# 停止
docker-compose down
```

### 方式三：使用 Make

```bash
make install    # 完整安装
make build      # 构建镜像
make up         # 启动服务
make down       # 停止服务
make status     # 查看状态
make backup     # 备份数据库
```

## 访问 WordPress

- **WordPress 前台**：http://localhost:8080
- **WordPress 后台**：http://localhost:8080/wp-admin
- **健康检查**：http://localhost:8080/health.php

## 配置说明

### WordPress 配置 (config/wp-config.php)

```php
// SQLite 数据库配置
define('DB_TYPE', 'sqlite');
define('DB_FILE', '/var/www/html/data/wordpress.db');
define('DB_DIR', '/var/www/html/data/');

// SQLite 性能优化
define('SQLITE_WAL_MODE', true);
define('SQLITE_CACHE_SIZE', 10000);
define('SQLITE_SYNCHRONOUS', 'NORMAL');
```

### PHP 配置 (php/custom.ini)

```ini
memory_limit = 512M
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 300
```

## 数据库管理

### 备份数据库

```bash
# 在容器内执行
./deploy.sh shell
php /usr/local/bin/backup.php backup

# 或者使用 Docker 命令
docker exec wordpress-sqlite php /usr/local/bin/backup.php backup
```

### 恢复数据库

```bash
docker exec wordpress-sqlite php /usr/local/bin/backup.php restore /var/www/html/data/backups/wordpress_2024-01-01_00-00-00.db
```

### 查看备份列表

```bash
docker exec wordpress-sqlite php /usr/local/bin/backup.php list
```

## 技术栈

| 组件 | 版本 | 说明 |
|------|------|------|
| WordPress | 最新版 | 官方 PHP-Apache 镜像 |
| PHP | 8.2 | 官方 WordPress 基础镜像 |
| SQLite | 3.x | 嵌入式数据库 |
| Apache | 2.4 | Web 服务器 |
| Docker | 任意 | 容器化平台 |

## 优缺点分析

### 优点

1. **简化部署**：无需配置 MySQL，单容器即可运行
2. **资源占用低**：SQLite 内存占用远低于 MySQL
3. **易于备份**：数据库就是单个文件，复制即可备份
4. **开发友好**：本地开发环境搭建快速
5. **零维护**：无需数据库维护操作

### 缺点

1. **并发性能**：SQLite 在高并发写入场景下性能不如 MySQL
2. **功能限制**：不支持 MySQL 的部分高级特性（如存储过程）
3. **插件兼容性**：部分 WordPress 插件可能不兼容 SQLite
4. **生产限制**：不建议用于高流量生产环境

## 适用场景

- ✅ 本地开发环境
- ✅ 个人博客/小型网站
- ✅ 演示/测试环境
- ✅ 低流量网站
- ❌ 高并发网站
- ❌ 大型多用户网站
- ❌ 需要复杂数据库操作的场景

## 故障排除

### 容器无法启动

```bash
# 检查日志
./deploy.sh logs

# 检查 Docker 状态
docker info
```

### 数据库连接失败

```bash
# 检查数据库文件权限
./deploy.sh shell
ls -la /var/www/html/data/
```

### 插件安装失败

```bash
# 检查 WordPress 文件权限
./deploy.sh shell
chown -R www-data:www-data /var/www/html/wp-content
```

## 许可证

本项目采用 MIT 许可证。

## 贡献

欢迎提交 Issue 和 Pull Request！
