#!/bin/bash

echo "停止并删除 WordPress 容器..."
docker stop wordpress-sqlite 2>/dev/null
docker rm wordpress-sqlite 2>/dev/null

echo "删除 Docker 镜像..."
docker rmi wordpress-sqlite 2>/dev/null

echo "删除数据卷（可选）"
read -p "是否删除所有数据？(y/N): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    docker volume rm wordpress_data sqlite_db 2>/dev/null
    echo "所有数据已删除"
fi

echo "✅ 清理完成"
