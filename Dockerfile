# Slouží čistě pro vývoj balíčku.
FROM php:7.2-cli

# PHP 7.2 images jsou EOL a base Debian repozitáře jsou přesunuté do archivu.
# Tohle přepne APT na archive.debian.org a vypne validitu "do data".
RUN set -eux; \
    sed -i 's|deb.debian.org|archive.debian.org|g' /etc/apt/sources.list; \
    sed -i 's|security.debian.org|archive.debian.org|g' /etc/apt/sources.list; \
    echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99no-check-valid-until; \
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
