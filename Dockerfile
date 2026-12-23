# syntax=docker/dockerfile:1
# Multi-stage Dockerfile for Laravel (PHP-FPM). Targets: dev (default for compose) and prod.

############################
# base: PHP-FPM + extensions + Composer + non-root user
############################
FROM php:8.4-fpm AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pdo_mysql intl zip bcmath opcache pcntl redis-6.3.0

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# A user whose UID/GID match your host user, so files on the bind mount stay writable
ARG UID=1000
ARG GID=1000
RUN groupadd -o -g ${GID} app \
    && useradd -o -u ${UID} -g ${GID} -m -s /bin/bash app

WORKDIR /var/www/html

############################
# dev: code comes from the bind mount (./laravel-app), runs as your user
############################
FROM base AS dev
USER app
EXPOSE 9000
CMD ["php-fpm"]

############################
# vendor: install production dependencies only
############################
FROM composer:2 AS vendor
WORKDIR /app
COPY laravel-app/composer.json laravel-app/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts \
    --no-autoloader --prefer-dist --ignore-platform-reqs
COPY laravel-app/ ./
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

############################
# prod: code baked into the image, no bind mount, no dev tools
############################
FROM base AS prod
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
RUN mkdir -p storage/framework/views storage/framework/cache/data storage/framework/sessions \
        storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && { \
        echo 'opcache.enable=1'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.memory_consumption=192'; \
    } > /usr/local/etc/php/conf.d/zz-opcache.ini
USER www-data
EXPOSE 9000
CMD ["php-fpm"]
