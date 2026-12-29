# E-Rapor Pesantren — Railway / Production Dockerfile
# Stack: PHP 8.4 + Laravel 13 + Filament 5 + MySQL + mPDF + OpenSpout

FROM php:8.4-cli

# Install system dependencies & required PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        curl \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libxml2-dev \
        libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        intl \
        gd \
        zip \
        pdo_mysql \
        mbstring \
        xml \
        bcmath \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# PHP production tuning (memory & upload limits for mPDF & Excel)
RUN { \
        echo 'memory_limit = 256M'; \
        echo 'upload_max_filesize = 20M'; \
        echo 'post_max_size = 25M'; \
        echo 'max_execution_time = 120'; \
        echo 'expose_php = Off'; \
    } > /usr/local/etc/php/conf.d/erapor.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy dependency manifests first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

# Copy application source
COPY . .

# Generate optimized autoloader & publish Filament assets
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi || true \
    && php artisan filament:assets || true

# Ensure required writable directories exist
RUN mkdir -p \
        storage/app/public \
        storage/app/mpdf \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && sed -i 's/\r$//' docker/start.sh \
    && chmod +x docker/start.sh

EXPOSE 8080

CMD ["sh", "docker/start.sh"]
