FROM php:8.2-fpm-alpine

# 安装必要的软件包
RUN apk add --no-cache \
    nginx \
    sqlite \
    sqlite-dev \
    oniguruma-dev \
    libzip-dev \
    curl \
    wget \
    unzip \
    git \
    openssl \
    bash \
    shadow

# 安装PHP扩展
RUN docker-php-ext-install pdo_sqlite && \
    docker-php-ext-install mbstring && \
    docker-php-ext-install opcache && \
    docker-php-ext-install zip

# 配置PHP
RUN echo "zend_extension=opcache" > /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.enable=1" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.memory_consumption=128" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.max_accelerated_files=10000" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "opcache.revalidate_freq=1" >> /usr/local/etc/php/conf.d/opcache.ini && \
    echo "upload_max_filesize=64M" > /usr/local/etc/php/conf.d/upload.ini && \
    echo "post_max_size=64M" >> /usr/local/etc/php/conf.d/upload.ini && \
    echo "max_execution_time=300" >> /usr/local/etc/php/conf.d/upload.ini && \
    echo "memory_limit=512M" >> /usr/local/etc/php/conf.d/upload.ini

# 创建Web目录
RUN mkdir -p /var/www/html && \
    chown -R www-data:www-data /var/www/html

# 配置Nginx
RUN mkdir -p /run/nginx && \
    rm -f /etc/nginx/conf.d/*

COPY nginx.conf /etc/nginx/nginx.conf
COPY wordpress.conf /etc/nginx/conf.d/

# 下载 SQLite 插件到临时目录
RUN mkdir -p /tmp/wp-plugins && \
    curl -L -o /tmp/wp-plugins/sqlite-database-integration.zip https://downloads.wordpress.org/plugin/sqlite-database-integration.2.2.1.zip && \
    unzip /tmp/wp-plugins/sqlite-database-integration.zip -d /tmp/wp-plugins/ && \
    rm /tmp/wp-plugins/sqlite-database-integration.zip

# 安装 WP-CLI
RUN curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar && \
    chmod +x wp-cli.phar && \
    mv wp-cli.phar /usr/local/bin/wp

# 创建启动脚本
COPY start.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/start.sh

# 暴露端口
EXPOSE 80

# 启动服务
CMD ["start.sh"]