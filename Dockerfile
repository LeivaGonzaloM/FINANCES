FROM dunglas/frankenphp:1-php8.4

# FrankenPHP/Caddy escucha donde indique SERVER_NAME. En este compose se
# publica 8080:80, así que el valor por defecto es :80.
ENV SERVER_NAME=:80 \
    APP_ENV=prod

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libzip-dev \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions \
        bcmath \
        dom \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        simplexml \
        xml \
        xmlwriter \
        zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock symfony.lock ./
RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-interaction \
        --optimize-autoloader \
        --no-scripts \
    && composer clear-cache

COPY . .

RUN mkdir -p var/cache var/log public/uploads/perfiles \
    && chown -R www-data:www-data var public/uploads \
    && APP_ENV=prod APP_SECRET=build-only-secret php bin/console asset-map:compile \
    && APP_ENV=prod APP_SECRET=build-only-secret \
       DATABASE_URL='mysql://symfony:symfony_pass@db:3306/app?serverVersion=26.7.0&charset=utf8mb4' \
       php bin/console cache:warmup --env=prod \
    && chown -R www-data:www-data var public/uploads

EXPOSE 80
