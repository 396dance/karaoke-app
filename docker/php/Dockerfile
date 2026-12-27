FROM php:8.5-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/app.ini

# Windows(WSL2) でもファイルの持ち主がずれないよう、番号を 1000 にそろえる
RUN groupmod -o -g 1000 www-data \
    && usermod -o -u 1000 -g 1000 -d /home/www-data -m www-data \
    && mkdir -p /app && chown -R www-data:www-data /app /home/www-data

USER www-data
WORKDIR /app
