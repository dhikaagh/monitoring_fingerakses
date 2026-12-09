# Stage 1: dependency composer (tanpa dev dependency)
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-scripts \
    --no-autoloader

# Salin source supaya autoloader bisa dioptimasi (classmap PSR-4).
COPY . .

RUN composer dump-autoload --optimize --no-dev

# Stage 2: runtime php-fpm
FROM php:8.3-fpm-alpine AS runtime

# iputils dipakai untuk fallback FINGER_CHECK_METHOD=ping.
RUN apk add --no-cache iputils \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql opcache \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/*

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Setiap koneksi SSE menahan satu worker php-fpm, jadi batas worker dinaikkan.
COPY docker/php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf

# Manifest package dari mesin developer bisa berisi dev dependency (mis. Pail).
# Hapus cache lama lalu generate ulang sesuai vendor produksi.
RUN rm -f bootstrap/cache/*.php \
    && php artisan package:discover --ansi

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
