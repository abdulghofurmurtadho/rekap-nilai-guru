# ==============================================================================
# Stage 1: Base PHP Runtime (Debian Bookworm + Extensions + CA Certificates)
# Menggunakan php:8.4-cli-bookworm karena composer.lock mengunci paket Laravel 13
# & Symfony 8.1 yang mensyaratkan PHP >= 8.4.1.
# ==============================================================================
FROM php:8.4-cli-bookworm AS php_base

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        unzip \
        git \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libxml2-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        zip \
        gd \
        mbstring \
        bcmath \
        xml \
        intl \
        opcache \
    && rm -rf /var/lib/apt/lists/*

RUN { \
        echo "expose_php = Off"; \
        echo "memory_limit = 256M"; \
        echo "upload_max_filesize = 20M"; \
        echo "post_max_size = 25M"; \
        echo "max_execution_time = 120"; \
        echo "opcache.enable = 1"; \
        echo "opcache.enable_cli = 0"; \
        echo "opcache.memory_consumption = 128"; \
        echo "opcache.interned_strings_buffer = 16"; \
        echo "opcache.max_accelerated_files = 10000"; \
        echo "opcache.validate_timestamps = 0"; \
    } > /usr/local/etc/php/conf.d/99-rekapnilai-production.ini

# ==============================================================================
# Stage 2: Composer Dependencies
# ==============================================================================
FROM php_base AS vendor_build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ==============================================================================
# Stage 3: Frontend Assets Build (Vite 8 + Tailwind CSS v4)
# Menyertakan direktori vendor agar deklarasi @source Tailwind pada app.css
# memindai view pagination Laravel dengan akurat.
# ==============================================================================
FROM node:22-bookworm-slim AS frontend_build

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
COPY --from=vendor_build /var/www/html/vendor ./vendor

RUN npm run build

# ==============================================================================
# Stage 4: Final Production Image (Hugging Face Spaces Port 7860 & Koyeb Ready)
# ==============================================================================
FROM php_base AS runtime

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=7860

WORKDIR /var/www/html

COPY . .
COPY --from=vendor_build /var/www/html/vendor ./vendor
COPY --from=frontend_build /var/www/html/public/build ./public/build

RUN (id -u 1000 >/dev/null 2>&1 || useradd -u 1000 -m -s /bin/sh appuser) \
    && mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chmod +x /var/www/html/docker-entrypoint.sh \
    && php artisan package:discover --ansi \
    && chown -R 1000:1000 /var/www/html \
    && chmod -R 775 storage bootstrap/cache

USER 1000

EXPOSE 7860

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
