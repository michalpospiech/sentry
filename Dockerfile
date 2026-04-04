# Slouží čistě pro vývoj balíčku.
FROM php:8.2-cli

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        git \
        unzip \
        libzip-dev; \
    rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /srv
COPY . .

CMD ["php", "-a"]
