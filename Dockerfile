# syntax=docker/dockerfile:1

# ──────────────────────────────────────────────────────────────────────────
# Stage 1 — Install PHP dependencies (no dev) with Composer
# ──────────────────────────────────────────────────────────────────────────
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
      --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader \
      --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize

# ──────────────────────────────────────────────────────────────────────────
# Stage 2 — Build frontend assets (Vite / Inertia + Vue)
# Needs vendor/ present because the Breeze entrypoint imports Ziggy from there.
# ──────────────────────────────────────────────────────────────────────────
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ──────────────────────────────────────────────────────────────────────────
# Stage 3 — Runtime: PHP-FPM + nginx + supervisor in one container (ECS-ready)
# ──────────────────────────────────────────────────────────────────────────
FROM php:8.4-fpm-alpine AS runtime

# System deps + PHP extensions via the extension installer.
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions pdo_mysql mbstring bcmath gd zip opcache pcntl exif intl redis && \
    apk add --no-cache nginx supervisor curl

WORKDIR /var/www/html

# App code, vendored deps, and built assets.
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Container configuration.
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh && \
    mkdir -p /run/nginx storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8080

ENTRYPOINT ["entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
