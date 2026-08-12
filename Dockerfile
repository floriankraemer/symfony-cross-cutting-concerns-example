ARG PHP_VERSION=8.5
FROM php:${PHP_VERSION}-cli-alpine

# Install system dependencies
RUN apk add --no-cache \
    git \
    unzip \
    curl \
    bash \
    make

# Mounted workspace files are owned by the host user; allow git for Composer/Symfony
RUN git config --global --add safe.directory /app

# PDO and OPcache are bundled in the official PHP 8.5 image

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Copy composer files first for better layer caching
COPY composer.json composer.lock symfony.lock ./

# Install dependencies
RUN composer install --no-scripts --no-autoloader --prefer-dist

# Copy application files
COPY . .

# Generate autoloader
RUN composer dump-autoload --optimize

# Create necessary directories and set permissions
RUN mkdir -p var/cache var/log && \
    chmod -R 777 var/

# Set default command
CMD ["php", "bin/console", "app:process-order", "--help"]
