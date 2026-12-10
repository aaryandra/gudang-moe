
FROM php:8.4-cli

WORKDIR /var/www

# Install system dependencies dan PHP extensions
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install \
    curl \
    dom \
    mbstring \
    pdo_pgsql \
    pgsql \
    xml \
    zip \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install production dependencies
COPY backend/composer.json backend/composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# Copy Laravel source code
COPY backend/ .

# Bersihkan cache package dari lingkungan development
RUN rm -f bootstrap/cache/*.php

# Laravel package discovery
RUN php artisan package:discover --ansi

# Render menggunakan PORT dari environment
EXPOSE 10000

CMD ["sh", "-c", "php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
