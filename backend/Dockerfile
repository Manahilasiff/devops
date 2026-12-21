# PHP API image. Build context: backend/
#   vendor  - Composer installs production dependencies and the autoloader
#   test    - checks syntax and runs PHPUnit (used by backend-ci.yml: docker build --target test)
#   runtime - Apache + PHP with only the code it needs
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY src/ src/
RUN composer dump-autoload --no-dev --classmap-authoritative

FROM composer:2 AS vendor-dev
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer validate --strict && composer install --no-scripts --no-interaction

# Same PHP version as the runtime image
FROM php:8.3-apache AS test
WORKDIR /app
COPY --from=vendor-dev /app/vendor/ vendor/
COPY . .
RUN find src public tests -name '*.php' -print0 | xargs -0 -n1 php -l && vendor/bin/phpunit --display-all-issues

FROM php:8.3-apache AS runtime
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html
COPY --from=vendor /app/vendor/ vendor/
COPY config/ config/
COPY src/ src/
COPY public/ public/
# The named volume copies this ownership the first time it is used.
RUN mkdir -p storage && chown www-data:www-data storage
ENV STORAGE_DIR=/var/www/html/storage
EXPOSE 80
HEALTHCHECK --interval=5s --timeout=6s --retries=12 --start-period=10s \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/api/health") === false ? 1 : 0);'
