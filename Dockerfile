FROM php:8.3-apache

COPY docker/apache-security.conf /etc/apache2/conf-available/campusone-security.conf

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libpq-dev \
    && docker-php-ext-install curl pdo_pgsql \
    && a2enmod headers rewrite \
    && a2enconf campusone-security \
    && sed -i 's/^Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress

COPY . .

RUN printf '%s\n' \
    'file_uploads=On' \
    'upload_max_filesize=6M' \
    'post_max_size=20M' \
    > /usr/local/etc/php/conf.d/uploads.ini

EXPOSE 10000

CMD ["apache2-foreground"]
