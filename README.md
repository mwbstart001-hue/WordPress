# WordPress + SQLite Docker 部署方案

## 项目概述

本项目实现了 WordPress 的本地 Docker 部署，使用 SQLite 替代 MySQL 数据库，具有以下特点：

- ✅ 无需 MySQL 数据库服务器
- ✅ 轻量级容器，快速启动
- ✅ 数据持久化存储
- ✅ 易于备份和迁移

## 技术栈

- **PHP 8.2** - 运行环境
- **Apache** - Web 服务器
- **WordPress** - 最新版本
- **SQLite 3** - 数据库
- **Docker** - 容器化部署

## 项目结构

```
.
├── Dockerfile                 # Docker 镜像构建文件
├── docker-compose.yml         # Docker Compose 配置
├── wp-config.php             # WordPress 配置文件
├── sqlite-plugin/            # SQLite 数据库插件
│   ├── db.php               # 数据库抽象层
│   └── sqlite-database-integration.php
├── start.sh                  # 启动脚本
├── stop.sh                   # 停止脚本
└── .dockerignore            # Docker 构建忽略文件
```

## 快速开始

### 前置要求

- Docker Desktop 已安装并运行
- 端口 8080 未被占用

### 启动服务

**方式一：使用启动脚本（推荐）**

```bash
./start.sh
```

**方式二：手动启动**

```bash
# 构建镜像
docker build -t wordpress-sqlite .

# 启动容器
docker run -d \
    --name wordpress-sqlite \
    -p 8080:80 \
    -v wordpress_data:/var/www/html/wp-content \
    -v sqlite_db:/var/www/html/wp-content/database \
    --restart unless-stopped \
    wordpress-sqlite
```

### 访问 WordPress

启动成功后，访问：http://localhost:8080

首次访问会进入 WordPress 安装向导。

### 停止服务

```bash
./stop.sh
```

或手动停止：

```bash
docker stop wordpress-sqlite
docker rm wordpress-sqlite
```

## 数据持久化

数据存储在 Docker 数据卷中：

- `wordpress_data` - WordPress 内容（主题、插件、上传文件等）
- `sqlite_db` - SQLite 数据库文件

### 备份数据

```bash
# 创建备份目录
mkdir -p ~/wordpress-backup

# 备份数据库
docker run --rm \
    -v sqlite_db:/data \
    -v ~/wordpress-backup:/backup \
    alpine \
    tar czf /backup/sqlite-backup-$(date +%Y%m%d).tar.gz -C /data .
```

### 恢复数据

```bash
# 恢复数据库
docker run --rm \
    -v sqlite_db:/data \
    -v ~/wordpress-backup:/backup \
    alpine \
    sh -c "cd /data && tar xzf /backup/sqlite-backup-YYYYMMDD.tar.gz"
```

## SQLite 插件说明

本项目实现了自定义的 SQLite 数据库集成插件，主要功能：

1. **PDO SQLite 连接** - 使用 PHP PDO 扩展连接 SQLite
2. **wpdb 兼容层** - 实现 WordPress 数据库抽象接口
3. **自动创建数据库** - 首次运行自动创建数据库文件

### 关键配置

在 `wp-config.php` 中：

```php
define('DB_ENGINE', 'sqlite');
define('DB_DIR', '/var/www/html/wp-content/database');
define('DB_FILE', '.ht.sqlite');
```

## 常见问题

### 1. Docker daemon 未运行

**错误信息**: `connect: no such file or directory`

**解决方案**: 启动 Docker Desktop

### 2. 端口被占用

**错误信息**: `port is already allocated`

**解决方案**: 
- 修改 `start.sh` 中的端口号（如 `-p 8081:80`）
- 或停止占用 8080 端口的服务

### 3. 权限问题

**解决方案**: 
```bash
# 修复文件权限
docker exec -it wordpress-sqlite chown -R www-data:www-data /var/www/html
```

## 性能优化建议

1. **启用 OPcache** - 已在 PHP 镜像中默认启用
2. **使用缓存插件** - 安装 WP Super Cache 或 W3 Total Cache
3. **优化图片** - 使用 Smush 或类似插件
4. **限制插件数量** - 只安装必要的插件

## 生产环境注意事项

⚠️ **警告**: 此配置适合开发、测试和小型网站。生产环境建议：

1. 使用 MySQL/MariaDB 数据库
2. 配置 SSL 证书
3. 设置防火墙规则
4. 定期备份数据
5. 监控服务器资源

## 开发调试

### 查看容器日志

```bash
docker logs wordpress-sqlite
```

### 进入容器

```bash
docker exec -it wordpress-sqlite bash
```

### 查看 SQLite 数据库

```bash
docker exec -it wordpress-sqlite sqlite3 /var/www/html/wp-content/database/.ht.sqlite
```

## 许可证

本项目基于 MIT 许可证开源。

## 参考资料

- [WordPress 官方文档](https://developer.wordpress.org/)
- [SQLite 官方文档](https://www.sqlite.org/docs.html)
- [Docker 官方文档](https://docs.docker.com/)
