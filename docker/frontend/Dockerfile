# Stage 0: Install PHP dependencies
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --ignore-platform-reqs --no-scripts

# Stage 1: Build
FROM node:22-alpine AS builder

WORKDIR /app

# Copy package files and install dependencies
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund

# Copy application source
COPY vite.config.js tailwind.config.js postcss.config.js jsconfig.json ./
COPY resources/ ./resources/
COPY public/ ./public/

# Copy vendor directory from composer stage (needed for Ziggy and Tailwind scans)
COPY --from=vendor /app/vendor ./vendor

# Remove hot file and storage symlink if present and build assets
RUN rm -rf public/hot public/storage && npm run build

# Stage 2: Runtime
FROM nginx:alpine

# Set environment variables for nginx envsubst
ENV PORT=80 \
    BACKEND_HOST=backend \
    BACKEND_PORT=9000 \
    NGINX_ENTRYPOINT_LOCAL_RESOLVERS=1 \
    NGINX_ENVSUBST_FILTER='^(PORT|BACKEND_HOST|BACKEND_PORT|NGINX_LOCAL_RESOLVERS)$'

# Copy nginx config template (envsubst will render it at runtime)
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template

# Copy public files
COPY public/ /var/www/html/public/
COPY --from=builder /app/public/build /var/www/html/public/build

# Remove hot file and storage symlink if present
RUN rm -rf /var/www/html/public/hot /var/www/html/public/storage

# Expose port
EXPOSE 80

# Use standard nginx:alpine entrypoint and CMD
CMD ["nginx", "-g", "daemon off;"]