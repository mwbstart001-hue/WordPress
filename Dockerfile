FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    sqlite3 \
    wget \
    unzip \
    && docker-php-ext-install pdo pdo_sqlite sqlite3 \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite

WORKDIR /var/www/html

RUN wget -O wordpress.tar.gz https://wordpress.org/latest.tar.gz \
    && tar -xzf wordpress.tar.gz \
    && mv wordpress/* . \
    && rm -rf wordpress wordpress.tar.gz

RUN chown -R www-data:www-data /var/www/html

COPY wp-config.php /var/www/html/wp-config.php

RUN mkdir -p /var/www/html/wp-content/database \
    && chown -R www-data:www-data /var/www/html/wp-content

COPY --chown=www-data:www-data sqlite-plugin/ /var/www/html/wp-content/plugins/sqlite-database-integration/

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]
