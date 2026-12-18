FROM dunglas/frankenphp:1-php8.4-alpine AS base

WORKDIR /app

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions curl pdo_pgsql mbstring \
    && printf '%s\n' \
        'file_uploads=On' \
        'upload_max_filesize=6M' \
        'post_max_size=20M' \
        > /usr/local/etc/php/conf.d/uploads.ini

FROM composer:2 AS dependencies

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress

FROM base AS runtime

COPY --from=dependencies /app/vendor ./vendor
COPY . .
COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=80
EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
