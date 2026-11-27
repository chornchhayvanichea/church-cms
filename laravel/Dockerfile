# Production image for the Laravel API (Nginx + PHP-FPM in one container).
#
# Build context is this directory:
#   docker build -t church-cms-api .
#
# The container takes its listen port from $PORT (Render sets this) and only
# ever reads configuration from the environment: no .env is baked in.
#
# PHP 8.4, not 8.2: composer.lock pins symfony/* v8.0.x (requires >=8.4.1) and
# spatie/laravel-permission ^8.3, so 8.2 cannot satisfy the committed lock even
# though composer.json still declares "^8.2". 8.4 is the minimum that works.

# ---------------------------------------------------------------------------
# Shared base: PHP runtime plus the extensions this app actually needs.
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS base

# pdo_pgsql  -> Neon PostgreSQL
# exif       -> required by spatie/image and spatie/laravel-medialibrary
# gd         -> required at runtime by the "preview" media conversions
#               (config/media-library.php defaults to image_driver=gd)
# zip        -> lets Composer unpack dist archives
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql exif gd zip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Composer dependencies, installed without dev packages.
# ---------------------------------------------------------------------------
FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Dependency layer: only changes when the lock file changes.
# Scripts are deferred until the app code is in place.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-autoloader \
        --no-scripts \
        --prefer-dist \
        --no-interaction \
        --no-progress

# App code, so the autoloader can be generated and packages discovered.
COPY . .

RUN mkdir -p \
        bootstrap/cache \
        storage/app/public \
        storage/app/private \
        storage/app/purifier \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction

# ---------------------------------------------------------------------------
# Runtime image
# ---------------------------------------------------------------------------
FROM base

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf \
    && rm -f /var/www/html/index.nginx-debian.html

COPY --from=vendor --chown=www-data:www-data /var/www/html /var/www/html

COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/default.conf.template /etc/nginx/default.conf.template
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zzz-app.conf
COPY docker/supervisord.conf /etc/supervisor/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# No storage/ or bootstrap/cache contents in the image: recreate the tree and
# hand it to the unprivileged user that php-fpm runs as.
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        bootstrap/cache \
        storage/app/public \
        storage/app/private \
        storage/app/purifier \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 8080

# Render injects PORT; the health route is /up (see bootstrap/app.php).
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:'.(getenv('PORT') ?: 8080).'/up') === false ? 1 : 0);"

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
