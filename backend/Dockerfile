FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev \
 && docker-php-ext-install pdo_pgsql zip opcache \
 && rm -rf /var/lib/apt/lists/*
# PHP kodi har so'rovda qayta kompilyatsiya qilinmaydi
RUN printf 'opcache.enable=1\nopcache.enable_cli=1\nopcache.validate_timestamps=0\n' > /usr/local/etc/php/conf.d/opcache.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction
# Bir vaqtda bir nechta so'rovga javob berish (bepul plan xotirasiga mos)
ENV PHP_CLI_SERVER_WORKERS=4 CACHE_STORE=file SESSION_DRIVER=file QUEUE_CONNECTION=sync
CMD php artisan config:cache && php artisan route:cache && php artisan migrate --force --seed && php artisan serve --no-reload --host=0.0.0.0 --port=${PORT:-8000}
