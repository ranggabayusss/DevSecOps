# Menggunakan image PHP-FPM Alpine yang minimal (tanpa web server bawaan)
FROM php:8.3-fpm-alpine

# Mengatur folder kerja di dalam container
WORKDIR /var/www/html

# Perbarui paket base image agar patch keamanan terbaru ikut terpasang,
# lalu install dependensi runtime + dependensi build ekstensi PHP.
# Paket build dihapus lagi setelah ekstensi selesai dikompilasi agar image tetap kecil.
RUN apk upgrade --no-cache \
    && apk add --no-cache \
        git \
        curl \
        zip \
        unzip \
        libpng \
        libjpeg-turbo \
        freetype \
        libwebp \
        oniguruma \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libwebp-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring exif pcntl bcmath gd \
    && apk del .build-deps \
    && rm -rf /tmp/pear

# Pengerasan PHP: jangan bocorkan versi/error, batasi sesi, matikan path-info exploit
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
    > /usr/local/etc/php/conf.d/zz-security.ini

# Mengambil Composer untuk package Laravel
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
