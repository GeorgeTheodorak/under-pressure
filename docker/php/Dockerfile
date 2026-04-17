FROM php:8.4-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libicu-dev libzip-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j$(nproc) intl pdo pdo_mysql zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

RUN usermod -u 1000 www-data && groupmod -g 1000 www-data

COPY docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint-under-pressure.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-under-pressure.sh

ENTRYPOINT ["/usr/local/bin/docker-entrypoint-under-pressure.sh"]
CMD ["php-fpm"]
