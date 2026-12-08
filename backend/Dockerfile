FROM php:8.3-cli-alpine
RUN apk add --no-cache postgresql-dev git unzip bash \
 && docker-php-ext-install pdo_pgsql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENV PHP_CLI_SERVER_WORKERS=4
CMD ["bash", "docker-entrypoint.sh"]
