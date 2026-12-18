# Stage 0: Install vendor dependencies with Composer
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --ignore-platform-reqs --no-scripts

# Stage 1: Build assets with Node.js
FROM node:22-alpine AS assets
WORKDIR /app

# Copy package files first for caching
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund

# Copy source files
COPY vite.config.js tailwind.config.js postcss.config.js jsconfig.json ./
COPY resources/ resources/
COPY public/ public/

# Copy vendor from composer stage (needed for Ziggy, Tailwind, etc.)
COPY --from=vendor /app/vendor ./vendor

# Remove stale files and build assets in one layer
RUN rm -rf public/hot public/storage && npm run build

# Stage 2: PHP-FPM runtime
FROM php:8.5-fpm-alpine
WORKDIR /var/www/html

# Install runtime packages
RUN apk add --no-cache \
    postgresql-libs \
    icu-libs \
    libzip \
    libpng \
    libjpeg-turbo \
    freetype \
    libwebp

# Install build dependencies and PHP extensions
RUN apk add --no-cache --virtual .build-deps \
    postgresql-dev \
    icu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    autoconf \
    g++ \
    make \
    linux-headers \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql gd intl zip bcmath pcntl exif \
    && MAKEFLAGS="-j$(nproc)" pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear

# Copy Composer temporarily for autoload optimization
COPY --from=composer:2 /usr/bin/composer /tmp/composer

# Copy application source
COPY . .

# Copy vendor from composer stage
COPY --from=vendor /app/vendor ./vendor

# Copy built assets from Node stage
COPY --from=assets /app/public/build ./public/build

# Create storage directories, clear stale bootstrap cache, dump autoload, and run package discovery in one layer
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && rm -f bootstrap/cache/*.php \
    && chown -R www-data:www-data storage bootstrap/cache \
    && /tmp/composer dump-autoload --optimize --no-dev --no-scripts \
    && APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
    && rm -f /tmp/composer

# Copy configuration files
COPY docker/backend/zz-www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/backend/php.ini /usr/local/etc/php/conf.d/zz-custom.ini
COPY --chmod=755 docker/backend/entrypoint.sh /usr/local/bin/entrypoint.sh

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]