#!/bin/bash

echo "========================================="
echo "WordPress + SQLite 部署测试"
echo "========================================="
echo ""

echo "1. 检查 Docker 状态..."
if docker info > /dev/null 2>&1; then
    echo "✅ Docker 正在运行"
else
    echo "❌ Docker 未运行"
    echo "请先启动 Docker Desktop"
    exit 1
fi

echo ""
echo "2. 检查 Docker 镜像..."
if docker images | grep -q "wordpress-sqlite"; then
    echo "✅ 镜像已构建"
else
    echo "⚠️  镜像未构建，正在构建..."
    docker build -t wordpress-sqlite .
fi

echo ""
echo "3. 检查容器状态..."
if docker ps | grep -q "wordpress-sqlite"; then
    echo "✅ 容器正在运行"
    echo ""
    echo "容器信息:"
    docker ps | grep "wordpress-sqlite"
else
    echo "⚠️  容器未运行"
    echo "正在启动容器..."
    docker stop wordpress-sqlite 2>/dev/null
    docker rm wordpress-sqlite 2>/dev/null
    docker run -d \
        --name wordpress-sqlite \
        -p 8080:80 \
        -v wordpress_data:/var/www/html/wp-content \
        -v sqlite_db:/var/www/html/wp-content/database \
        --restart unless-stopped \
        wordpress-sqlite
    sleep 5
fi

echo ""
echo "4. 检查 Web 服务..."
if curl -s -o /dev/null -w "%{http_code}" http://localhost:8080 | grep -q "200\|302"; then
    echo "✅ Web 服务正常"
else
    echo "⚠️  Web 服务可能未就绪，请稍候..."
fi

echo ""
echo "5. 检查 SQLite 数据库..."
if docker exec wordpress-sqlite test -f /var/www/html/wp-content/database/.ht.sqlite 2>/dev/null; then
    echo "✅ SQLite 数据库已创建"
else
    echo "ℹ️  数据库将在首次访问时创建"
fi

echo ""
echo "========================================="
echo "测试完成！"
echo "========================================="
echo ""
echo "访问地址: http://localhost:8080"
echo ""
echo "常用命令:"
echo "  查看日志: docker logs wordpress-sqlite"
echo "  进入容器: docker exec -it wordpress-sqlite bash"
echo "  停止容器: docker stop wordpress-sqlite"
echo "  重启容器: docker restart wordpress-sqlite"
echo ""
