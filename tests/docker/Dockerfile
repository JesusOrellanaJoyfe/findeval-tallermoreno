# Entorno de tests: misma versión de PHP que producción (8.3) + mysqli + PCOV (cobertura) + Composer
FROM php:8.3-cli
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install mysqli \
 && pecl install pcov \
 && docker-php-ext-enable pcov
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
