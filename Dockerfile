# Build stage
FROM composer:2.7 AS vendor
WORKDIR /app

ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions intl zip gd pdo_pgsql pdo_mysql bcmath opcache exif pcntl

COPY database/ database/
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-plugins --no-scripts --prefer-dist

# Production stage
FROM php:8.3-fpm-alpine

RUN apk add --no-cache nginx supervisor curl

ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions intl zip gd pdo_pgsql pdo_mysql bcmath opcache exif pcntl

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor/ /var/www/html/vendor/

COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/start.sh /usr/local/bin/start.sh

# All chmods happen during build, before CMD
RUN chmod +x /usr/local/bin/start.sh && \
    chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public

EXPOSE 80

CMD ["/usr/local/bin/start.sh"]

# Install ngrok
RUN wget https://bin.equinox.io/c/bNyj1mQVY4c/ngrok-v3-stable-linux-amd64.tgz -O ngrok.tgz \
    && tar -xzf ngrok.tgz \
    && mv ngrok /usr/local/bin/ \
    && rm ngrok.tgz