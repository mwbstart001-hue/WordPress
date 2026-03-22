# WordPress with SQLite Docker Deployment
# Makefile for managing WordPress Docker deployment

.PHONY: help build up down restart logs shell backup restore clean status

# Default target
help:
	@echo "WordPress with SQLite Docker Deployment"
	@echo "========================================"
	@echo ""
	@echo "Available commands:"
	@echo "  make build      - Build Docker image"
	@echo "  make up         - Start WordPress container"
	@echo "  make down       - Stop WordPress container"
	@echo "  make restart    - Restart WordPress container"
	@echo "  make logs       - View container logs"
	@echo "  make shell      - Access container shell"
	@echo "  make backup     - Backup database"
	@echo "  make restore    - Restore database from backup"
	@echo "  make clean      - Remove all containers and volumes"
	@echo "  make status     - Check deployment status"
	@echo "  make install    - Full installation (build + up)"
	@echo ""

# Build Docker image
build:
	@echo "Building WordPress Docker image..."
	docker-compose build --no-cache

# Start containers
up:
	@echo "Starting WordPress with SQLite..."
	docker-compose up -d
	@echo "Waiting for WordPress to be ready..."
	@sleep 5
	@make status

# Stop containers
down:
	@echo "Stopping WordPress..."
	docker-compose down

# Restart containers
restart:
	@echo "Restarting WordPress..."
	docker-compose restart
	@sleep 3
	@make status

# View logs
logs:
	@docker-compose logs -f wordpress

# Access container shell
shell:
	@docker-compose exec wordpress /bin/bash

# Backup database
backup:
	@echo "Creating database backup..."
	@docker-compose exec wordpress php /usr/local/bin/backup.php backup

# Restore database
restore:
	@echo "Available backups:"
	@docker-compose exec wordpress php /usr/local/bin/backup.php list
	@echo ""
	@read -p "Enter backup filename to restore: " filename; \
	docker-compose exec wordpress php /usr/local/bin/backup.php restore /var/www/html/data/backups/$$filename

# Clean everything
clean:
	@echo "Removing all containers and volumes..."
	docker-compose down -v
	@docker rmi wordpress-sqlite 2>/dev/null || true
	@echo "Cleanup completed!"

# Check status
status:
	@echo "========================================"
	@echo "WordPress Deployment Status"
	@echo "========================================"
	@echo ""
	@echo "Container Status:"
	@docker-compose ps
	@echo ""
	@echo "Health Check:"
	@curl -s http://localhost:8080/health.php 2>/dev/null | head -20 || echo "WordPress not ready yet. Please wait..."
	@echo ""
	@echo "Access URLs:"
	@echo "  WordPress:    http://localhost:8080"
	@echo "  Health Check: http://localhost:8080/health.php"
	@echo ""

# Full installation
install: build up
	@echo ""
	@echo "========================================"
	@echo "Installation completed!"
	@echo "========================================"
	@echo ""
	@echo "WordPress is now running at: http://localhost:8080"
	@echo ""
	@echo "Next steps:"
	@echo "  1. Open http://localhost:8080 in your browser"
	@echo "  2. Complete the WordPress installation wizard"
	@echo "  3. Start building your website!"
	@echo ""
