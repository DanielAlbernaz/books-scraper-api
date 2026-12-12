FROM php:8.4-fpm-alpine AS base

RUN apk add --no-cache fcgi \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS linux-headers \
    && docker-php-ext-install pdo_mysql pcntl opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini

WORKDIR /var/www

COPY composer.json composer.lock ./

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php-fpm"]

FROM base AS dev

RUN composer install --no-interaction --no-scripts --no-autoloader
COPY . .
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN composer dump-autoload && touch .env

FROM base AS production

RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader
COPY . .
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN composer dump-autoload --optimize \
    && mkdir -p storage/keys \
    && chown -R www-data:www-data storage bootstrap/cache

FROM nginx:1.28-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/public
