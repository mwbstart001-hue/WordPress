#!/bin/bash
# WordPress with SQLite Docker Deployment Script
# 使用纯 Docker 命令部署 WordPress

set -e

# 颜色定义
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# 日志函数
log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

log_step() {
    echo -e "${BLUE}[STEP]${NC} $1"
}

# 项目配置
PROJECT_NAME="wordpress-sqlite"
IMAGE_NAME="wordpress-sqlite:latest"
CONTAINER_NAME="wordpress-sqlite"
PORT="8080"

# 获取脚本所在目录
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# 显示帮助
show_help() {
    echo "WordPress with SQLite Docker Deployment"
    echo "========================================"
    echo ""
    echo "Usage: ./deploy.sh [command]"
    echo ""
    echo "Commands:"
    echo "  build       - Build Docker image"
    echo "  start       - Start WordPress container"
    echo "  stop        - Stop WordPress container"
    echo "  restart     - Restart WordPress container"
    echo "  status      - Check deployment status"
    echo "  logs        - View container logs"
    echo "  shell       - Access container shell"
    echo "  clean       - Remove container and image"
    echo "  install     - Full installation (build + start)"
    echo "  help        - Show this help message"
    echo ""
}

# 构建 Docker 镜像
build_image() {
    log_step "Building Docker image..."
    
    docker build -t "$IMAGE_NAME" . 2>&1
    
    if [ $? -eq 0 ]; then
        log_info "Docker image built successfully: $IMAGE_NAME"
    else
        log_error "Failed to build Docker image"
        exit 1
    fi
}

# 启动容器
start_container() {
    log_step "Starting WordPress container..."
    
    # 检查容器是否已存在
    if docker ps -a --format '{{.Names}}' | grep -q "^${CONTAINER_NAME}$"; then
        log_warn "Container already exists, removing..."
        docker rm -f "$CONTAINER_NAME" 2>/dev/null || true
    fi
    
    # 创建数据目录
    mkdir -p "$SCRIPT_DIR/data"
    mkdir -p "$SCRIPT_DIR/wp-content"
    
    # 启动容器
    docker run -d \
        --name "$CONTAINER_NAME" \
        -p "$PORT:80" \
        -v "$SCRIPT_DIR/data:/var/www/html/data" \
        -v "$SCRIPT_DIR/wp-content:/var/www/html/wp-content" \
        -v "$SCRIPT_DIR/config/wp-config.php:/var/www/html/wp-config.php:ro" \
        -v "$SCRIPT_DIR/php/custom.ini:/usr/local/etc/php/conf.d/custom.ini:ro" \
        -e "WORDPRESS_DB_TYPE=sqlite" \
        -e "WORDPRESS_DEBUG=1" \
        --restart unless-stopped \
        "$IMAGE_NAME" 2>&1
    
    if [ $? -eq 0 ]; then
        log_info "Container started successfully!"
        log_info "Waiting for WordPress to initialize..."
        sleep 5
        check_status
    else
        log_error "Failed to start container"
        exit 1
    fi
}

# 停止容器
stop_container() {
    log_step "Stopping WordPress container..."
    
    if docker ps -q --filter "name=$CONTAINER_NAME" | grep -q .; then
        docker stop "$CONTAINER_NAME" 2>/dev/null || true
        log_info "Container stopped"
    else
        log_warn "Container is not running"
    fi
}

# 检查状态
check_status() {
    log_step "Checking deployment status..."
    
    echo "========================================"
    echo "WordPress Deployment Status"
    echo "========================================"
    echo ""
    
    # 检查容器状态
    echo "Container Status:"
    docker ps --filter "name=$CONTAINER_NAME" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}" 2>/dev/null || echo "  Container not found"
    echo ""
    
    # 健康检查
    echo "Health Check:"
    if curl -s "http://localhost:$PORT/health.php" 2>/dev/null | head -20; then
        echo ""
        log_info "Health check passed!"
    else
        log_warn "Health check failed or WordPress not ready yet"
    fi
    echo ""
    
    # 访问信息
    echo "Access URLs:"
    echo "  WordPress:    http://localhost:$PORT"
    echo "  Health Check: http://localhost:$PORT/health.php"
    echo ""
    
    # 数据库信息
    echo "Database:"
    if [ -f "$SCRIPT_DIR/data/wordpress.db" ]; then
        echo "  File: $SCRIPT_DIR/data/wordpress.db"
        echo "  Size: $(ls -lh "$SCRIPT_DIR/data/wordpress.db" | awk '{print $5}')"
    else
        echo "  Database file not created yet"
    fi
    echo ""
}

# 查看日志
view_logs() {
    log_step "Viewing container logs..."
    docker logs -f "$CONTAINER_NAME" 2>&1
}

# 进入容器 shell
access_shell() {
    log_step "Accessing container shell..."
    docker exec -it "$CONTAINER_NAME" /bin/bash 2>&1
}

# 清理
cleanup() {
    log_step "Cleaning up..."
    
    # 停止并删除容器
    if docker ps -a --format '{{.Names}}' | grep -q "^${CONTAINER_NAME}$"; then
        docker rm -f "$CONTAINER_NAME" 2>/dev/null || true
        log_info "Container removed"
    fi
    
    # 删除镜像
    if docker images --format '{{.Repository}}:{{.Tag}}' | grep -q "^${IMAGE_NAME}$"; then
        docker rmi "$IMAGE_NAME" 2>/dev/null || true
        log_info "Image removed"
    fi
    
    log_info "Cleanup completed!"
}

# 完整安装
full_install() {
    log_step "Starting full installation..."
    build_image
    start_container
    
    echo ""
    echo "========================================"
    echo "Installation completed!"
    echo "========================================"
    echo ""
    echo "WordPress is now running at: http://localhost:$PORT"
    echo ""
    echo "Next steps:"
    echo "  1. Open http://localhost:$PORT in your browser"
    echo "  2. Complete the WordPress installation wizard"
    echo "  3. Start building your website!"
    echo ""
}

# 主程序
main() {
    case "${1:-install}" in
        build)
            build_image
            ;;
        start)
            start_container
            ;;
        stop)
            stop_container
            ;;
        restart)
            stop_container
            sleep 2
            start_container
            ;;
        status)
            check_status
            ;;
        logs)
            view_logs
            ;;
        shell)
            access_shell
            ;;
        clean)
            cleanup
            ;;
        install)
            full_install
            ;;
        help|--help|-h)
            show_help
            ;;
        *)
            log_error "Unknown command: $1"
            show_help
            exit 1
            ;;
    esac
}

main "$@"
