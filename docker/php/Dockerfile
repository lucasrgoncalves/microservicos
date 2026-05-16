FROM php:8.4-cli-alpine

# Instalar extensões do sistema necessárias
RUN apk add --no-cache \
    curl \
    git \
    zip \
    unzip \
    linux-headers \
    $PHPIZE_DEPS

# Instalar as extensões do PHP essenciais para o Laravel, MySQL e RabbitMQ
RUN docker-php-ext-install pdo pdo_mysql sockets pcntl

# Instalar o Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
