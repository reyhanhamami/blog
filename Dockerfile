# ==================================================
# STAGE 1 - PHP BASE
# ==================================================
FROM php:8.4-fpm-bookworm AS php-base

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libzip-dev \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libwebp-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg \
    --with-webp \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    mbstring \
    bcmath \
    exif \
    pcntl \
    intl \
    zip \
    gd \
    opcache \
    curl \
    dom \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/production.ini \
    /usr/local/etc/php/conf.d/production.ini

# ==================================================
# STAGE 2 - COMPOSER DEPENDENCIES
# ==================================================
FROM php-base AS composer-build

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-progress \
    --no-scripts \
    --no-autoloader

COPY . .

RUN composer dump-autoload \
    --optimize \
    --no-dev \
    --no-interaction

# ==================================================
# STAGE 3 - FRONTEND BUILD
# ==================================================
FROM node:22-bookworm-slim AS frontend-build

WORKDIR /var/www/html

COPY --from=composer-build /var/www/html /var/www/html

RUN npm ci \
    && npm run build

# ==================================================
# STAGE 4 - PRODUCTION APPLICATION
# ==================================================
FROM php-base AS app

WORKDIR /var/www/html

COPY --from=composer-build /var/www/html /var/www/html

COPY --from=frontend-build \
    /var/www/html/public/build \
    /var/www/html/public/build

RUN mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    public/uploads \
    && rm -f public/hot \
    && rm -rf public/storage \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache public/uploads \
    && chmod -R 775 storage bootstrap/cache \
    && chmod 755 public/uploads

EXPOSE 9000

CMD ["php-fpm"]

# ==================================================
# STAGE 5 - NGINX WEB SERVER
# ==================================================
FROM nginx:stable-alpine AS web

WORKDIR /var/www/html

COPY docker/nginx/default.conf \
    /etc/nginx/conf.d/default.conf

COPY --from=app \
    /var/www/html/public \
    /var/www/html/public

EXPOSE 80
