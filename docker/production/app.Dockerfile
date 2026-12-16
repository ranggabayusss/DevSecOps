# syntax=docker/dockerfile:1.7

# Production image for the Laravel application (PHP-FPM).
# The development workflow (docker-compose.yml) keeps using ./Dockerfile with
# bind-mounted source. This image bakes the application and vendor code in so
# it can run read-only and non-root on Kubernetes.

FROM php:8.3-fpm AS php-base

WORKDIR /var/www/html

# System dependencies required by the PHP extensions below.
RUN apt-get update && \
    apt-get upgrade -y && \
    apt-get install -y --no-install-recommends \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip && \
    rm -rf /var/lib/apt/lists/*

# PHP extensions (including pdo_mysql for the database and gd for exports).
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# PHP hardening (same baseline as the development image) plus a non-root pid.
RUN printf '%s\n' \
    'expose_php=Off' \
    'display_errors=Off' \
    'display_startup_errors=Off' \
    'log_errors=On' \
    'cgi.fix_pathinfo=0' \
    'session.use_strict_mode=1' \
    'session.use_only_cookies=1' \
    'session.cookie_httponly=1' \
    'session.cookie_samesite=Lax' \
    'allow_url_include=Off' \
    > /usr/local/etc/php/conf.d/zz-security.ini && \
    printf '%s\n' \
    '[global]' \
    'pid = /tmp/php-fpm.pid' \
    'error_log = /proc/self/fd/2' \
    > /usr/local/etc/php-fpm.d/zz-kubernetes.conf

# Build frontend assets with an isolated Node stage.
FROM node:22-alpine AS assets

WORKDIR /src

COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

COPY resources ./resources
COPY vite.config.js ./
COPY public ./public
RUN npm run build

# Install production Composer dependencies and run package discovery.
FROM php-base AS vendor

RUN apt-get update && \
    apt-get install -y --no-install-recommends unzip && \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY . .

RUN rm -f bootstrap/cache/*.php && \
    composer dump-autoload \
    --no-dev \
    --optimize \
    --classmap-authoritative \
    --no-interaction \
    --no-scripts && \
    php artisan package:discover --ansi

# Final runtime image: code + assets, owned by www-data, running non-root.
FROM php-base AS final

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

COPY --from=vendor --chown=www-data:www-data /var/www/html /var/www/html
COPY --from=assets --chown=www-data:www-data /src/public/build /var/www/html/public/build

RUN mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R u+rwX,g+rwX,o+rX storage bootstrap/cache && \
    chmod -R o-w storage bootstrap/cache

USER www-data

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD php -r '$s = @fsockopen("127.0.0.1", 9000, $errno, $errstr, 2); exit($s === false ? 1 : 0);'

CMD ["php-fpm"]
