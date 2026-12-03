FROM php:8.4-fpm

# Mettre à jour et installer les paquets
RUN apt-get update && apt-get install -y --no-install-recommends libreoffice-core \
    libreoffice-impress \
	fonts-liberation \
	fonts-dejavu-core \
    libfreetype-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libmagickwand-dev \
    libcurl4-openssl-dev \
    libxml2-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    curl \
    postfix \
	&& docker-php-ext-configure gd --with-freetype --with-jpeg \
	&& docker-php-ext-install -j$(nproc) gd \
	&& docker-php-ext-install zip \
	&& pecl install imagick \
	&& docker-php-ext-enable imagick \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Répertoires externes :
# - /var/log/ottis : logs applicatifs (défaut OTTIS_LOG_DIR en production)
# - /tmp/ottis     : fichiers éphémères (présentations, caches, conversions)
RUN mkdir -p /var/log/ottis /tmp/ottis \
    && chown -R www-data:www-data /var/log/ottis /tmp/ottis

# Code de l'application
COPY . /var/www/html/
WORKDIR /var/www/html

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" 
RUN php composer-setup.php --install-dir=/usr/local/bin --filename=composer 
RUN rm composer-setup.php
RUN composer install --no-dev --prefer-dist --no-interaction
RUN composer validate --no-check-publish
