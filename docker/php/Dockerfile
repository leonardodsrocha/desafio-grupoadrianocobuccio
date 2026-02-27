# ─── Application Image: PHP 8.1 FPM Alpine ───────────────────────────────────
FROM php:8.1-fpm-alpine

RUN apk add --no-cache \
    bash curl libpng-dev libjpeg-turbo-dev freetype-dev libzip-dev \
    zip unzip git oniguruma-dev icu-dev shadow su-exec \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd zip intl opcache

RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Install Composer 2
COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

# Create non-root user matching host UID 1000
RUN addgroup -g 1000 www && adduser -u 1000 -G www -s /bin/bash -D www

WORKDIR /var/www/html

# Copy PHP ini + entrypoint + fpm pool config
COPY local.ini /usr/local/etc/php/conf.d/local.ini
COPY www.conf /usr/local/etc/php-fpm.d/www.conf
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Pre-create storage & cache dirs used when volume mounts are available
RUN mkdir -p storage/logs storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        bootstrap/cache \
    && chown -R www:www /var/www/html \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
