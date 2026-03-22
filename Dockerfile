# WordPress with SQLite Docker Image
# 基于官方 WordPress PHP Apache 镜像，添加 SQLite 支持

FROM wordpress:php8.2-apache

# 维护者信息
LABEL maintainer="WordPress SQLite Deployment"
LABEL description="WordPress with SQLite Database for Local Development"

# 安装 SQLite 扩展和必要的 PHP 扩展
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    sqlite3 \
    unzip \
    curl \
    vim \
    && docker-php-ext-install pdo pdo_sqlite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# 启用 Apache mod_rewrite (WordPress 需要)
RUN a2enmod rewrite

# 安装 SQLite Integration 插件
# 这个插件让 WordPress 可以使用 SQLite 替代 MySQL
RUN mkdir -p /usr/src/wordpress/wp-content/plugins/sqlite-integration \
    && curl -L -o /tmp/sqlite-integration.zip \
    "https://downloads.wordpress.org/plugin/sqlite-integration.1.3.zip" \
    && unzip /tmp/sqlite-integration.zip -d /usr/src/wordpress/wp-content/plugins/ \
    && rm /tmp/sqlite-integration.zip

# 创建数据目录并设置权限
RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# 复制自定义的 wp-config.php 文件
COPY config/wp-config.php /usr/src/wordpress/wp-config-sample.php

# 复制 PHP 配置文件
COPY php/custom.ini /usr/local/etc/php/conf.d/custom.ini

# 复制初始化脚本
COPY scripts/init-wordpress.php /usr/local/bin/init-wordpress.php
COPY scripts/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# 设置工作目录
WORKDIR /var/www/html

# 暴露端口
EXPOSE 80

# 使用自定义入口点
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
