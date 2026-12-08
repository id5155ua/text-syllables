# syntax=docker/dockerfile:1
#
# Production image (linux/amd64).
# Build on the Mac:  docker buildx build --platform linux/amd64 -t syllables:<tag> --load .
# Stages 1–2 run natively on the build machine ($BUILDPLATFORM): vendor is pure PHP,
# frontend output is static. Only the final stage is the target platform.

# 1) PHP dependencies (no dev: Telescope, Debugbar, Boost, … stay out)
FROM --platform=$BUILDPLATFORM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader \
    --prefer-dist --no-interaction --no-progress --ignore-platform-reqs

# 2) Frontend — Tailwind @source needs vendor (flux.css + Flux blade stubs)
FROM --platform=$BUILDPLATFORM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 3) Runtime: nginx + php-fpm, runs as www-data, listens on :8080
FROM serversideup/php:8.4-fpm-nginx AS runtime

# AUTORUN: on every start — migrate --force, storage:link, optimize (config/route/view/event cache)
ENV PHP_OPCACHE_ENABLE=1 \
    AUTORUN_ENABLED=true

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Empty SQLite file: a fresh named volume on /var/www/html/storage is seeded
# from the image, so the DB exists on first start. Existing volumes are untouched.
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
 && php artisan package:discover --ansi \
 && touch storage/app/database.sqlite

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1:8080/up") === false ? 1 : 0);'
