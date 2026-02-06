FROM php:8.3-fpm-alpine

ARG PUID=1000
ARG PGID=1000

RUN apk add --no-cache \
        bash git unzip libpq-dev libzip-dev icu-dev oniguruma-dev zlib-dev \
        $PHPIZE_DEPS redis shadow \
    && docker-php-ext-install pdo pdo_pgsql intl opcache \
    && pecl install redis \
    && docker-php-ext-enable redis opcache \
    && groupmod -g ${PGID} www-data \
    && usermod -u ${PUID} www-data

RUN curl -sS https://getcomposer.org/installer | php -- \
    --install-dir=/usr/local/bin \
    --filename=composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-progress

COPY . .

RUN mkdir -p var/cache var/log

USER www-data

CMD ["php-fpm"]
