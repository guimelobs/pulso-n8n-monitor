# syntax=docker/dockerfile:1

# --- Composer dependencies (no dev packages) ---------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# --- Runtime: FrankenPHP (Caddy + PHP in a single process) -------------------
FROM dunglas/frankenphp:1.14-php8.4-alpine

RUN install-php-extensions pdo_pgsql intl opcache pcntl \
    # Run rootless: let www-data own Caddy's state directories.
    && chown -R www-data:www-data /config/caddy /data/caddy

WORKDIR /app
COPY --from=vendor --chown=www-data:www-data /app /app
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

USER www-data
EXPOSE 8000

HEALTHCHECK --interval=10s --timeout=3s --start-period=20s --retries=5 \
  CMD wget -qO- http://127.0.0.1:8000/up > /dev/null || exit 1

ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "php-server", "--root", "/app/public", "--listen", ":8000"]
