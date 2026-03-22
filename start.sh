#!/bin/bash

echo "正在启动 WordPress + SQLite Docker 容器..."

if ! docker info > /dev/null 2>&1; then
    echo "错误: Docker daemon 未运行"
    echo "请先启动 Docker Desktop 或 Docker daemon"
    exit 1
fi

echo "构建 Docker 镜像..."
docker build -t wordpress-sqlite .

if [ $? -ne 0 ]; then
    echo "构建失败"
    exit 1
fi

echo "停止并删除旧容器（如果存在）..."
docker stop wordpress-sqlite 2>/dev/null
docker rm wordpress-sqlite 2>/dev/null

echo "启动新容器..."
docker run -d \
    --name wordpress-sqlite \
    -p 8080:80 \
    -v wordpress_data:/var/www/html/wp-content \
    -v sqlite_db:/var/www/html/wp-content/database \
    --restart unless-stopped \
    wordpress-sqlite

if [ $? -eq 0 ]; then
    echo "✅ WordPress 已成功启动！"
    echo "📍 访问地址: http://localhost:8080"
    echo ""
    echo "数据库文件位置: /var/www/html/wp-content/database/.ht.sqlite"
    echo ""
    echo "停止容器: docker stop wordpress-sqlite"
    echo "启动容器: docker start wordpress-sqlite"
    echo "删除容器: docker rm -f wordpress-sqlite"
else
    echo "❌ 启动失败"
    exit 1
fi
