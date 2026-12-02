# syntax=docker/dockerfile:1

# -------------------------------------------------------------------
# Stage 1: build frontend assets (Vite)
# -------------------------------------------------------------------
FROM node:20-alpine AS frontend

WORKDIR /app

# Install dependencies first for better layer caching.
COPY package.json package-lock.json ./
RUN npm ci

# Copy only files needed by Vite build.
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# -------------------------------------------------------------------
# Stage 2: PHP 8.1 + Apache runtime
# -------------------------------------------------------------------
FROM php:8.1-apache

# Apache: serve Laravel from /public and enable rewrites.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && a2enmod rewrite headers

# System dependencies for PHP extensions required by composer.lock:
# - dompdf/dompdf: gd, mbstring
# - phpoffice/phpspreadsheet: gd, zip, mbstring, xml, fileinfo (+ intl useful)
# - laravel/framework + guzzle: pdo_mysql, curl, bcmath, intl, opcache
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libxml2-dev \
        libonig-dev \
        libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        zip \
        gd \
        intl \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Composer (official image).
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first for better layer caching.
# --no-dev keeps image lean; dev deps can be installed in a dedicated dev workflow.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts

# Copy application source.
COPY . .

# Copy built frontend assets from stage 1.
COPY --from=frontend /app/public/build ./public/build

# Finalize composer autoload/scripts now that artisan/app files exist.
RUN composer dump-autoload --optimize --no-interaction \
    && composer run-script post-autoload-dump --no-interaction || true

# Ensure Laravel writable dirs exist and are owned by Apache user.
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

# Apache vhost config (DocumentRoot /public, AllowOverride All).
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

# Entrypoint ensures mounted storage volume has required dirs/permissions.
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
