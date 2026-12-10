# syntax=docker/dockerfile:1

############################
# 1. Build front-end assets
############################
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY assets ./assets
COPY webpack.config.js ./

RUN npm run build


############################
# 2. Install PHP dependencies
############################
FROM php:8.4-cli AS vendor

ENV COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

COPY . .

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts


############################
# 3. Production runtime
############################
FROM php:8.4-apache AS runtime

ENV APP_ENV=prod \
    APP_DEBUG=0

# pdo_pgsql is required by Doctrine to talk to PostgreSQL.
# OPcache and sodium are already enabled in the official PHP image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql \
    && apt-get purge -y --auto-remove libpq-dev \
    && apt-get install -y --no-install-recommends libpq5 \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-webhook-inspector.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

COPY docker/entrypoint.sh /usr/local/bin/webhook-inspector-entrypoint
RUN chmod +x /usr/local/bin/webhook-inspector-entrypoint \
    && mkdir -p var/cache var/log var/sessions \
    && chown -R www-data:www-data var

ENTRYPOINT ["webhook-inspector-entrypoint"]
CMD ["apache2-foreground"]
