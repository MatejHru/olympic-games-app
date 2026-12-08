FROM composer:2 AS composer

FROM php:8.4-apache
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's|/var/www/html|/app/node45/src1|g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /app/node45/src1>\nOptions -Indexes\nAllowOverride None\nRequire all granted\n</Directory>\n' \
        > /etc/apache2/conf-enabled/olympics.conf
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/session.ini /usr/local/etc/php/conf.d/session-security.ini
WORKDIR /app/hrusovsky_zadanie1
COPY hrusovsky_zadanie1/composer.* ./
RUN composer install --no-dev --no-interaction --prefer-dist
COPY hrusovsky_zadanie1/config.php ./
COPY node45/src1 /app/node45/src1
