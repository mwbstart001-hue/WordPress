FROM php:8.2-apache

# 安装必要的扩展
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    wget \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd \
    && docker-php-ext-install zip \
    && docker-php-ext-install pdo_sqlite \
    && docker-php-ext-install mysqli

# 启用Apache的rewrite模块
RUN a2enmod rewrite

# 设置工作目录
WORKDIR /var/www/html

# 下载WordPress
RUN wget https://wordpress.org/latest.zip -O /tmp/wordpress.zip \
    && unzip /tmp/wordpress.zip -d /tmp/ \
    && cp -r /tmp/wordpress/* /var/www/html/ \
    && rm -rf /tmp/wordpress.zip /tmp/wordpress

# 设置权限
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# 复制配置文件
COPY wp-config.php /var/www/html/wp-config.php
COPY init.sh /usr/local/bin/init.sh

# 设置执行权限
RUN chmod +x /usr/local/bin/init.sh

# 暴露端口
EXPOSE 80

# 启动命令
CMD ["/usr/local/bin/init.sh"]
