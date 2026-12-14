FROM php:8.4-apache

# Install system dependencies & PHP extensions required by CodeIgniter 4 + MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libonig-dev \
        libcurl4-openssl-dev \
        tzdata \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j$(nproc) \
        intl \
        mbstring \
        pdo_mysql \
        mysqli \
        zip \
        curl \
        opcache \
    && a2enmod rewrite headers deflate expires \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Set consistent container timezone
ENV TZ=Asia/Jakarta
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# Copy custom PHP & Apache configuration
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy project files
COPY . /var/www/html

# Ensure writable directories have proper permissions for Apache (www-data)
RUN mkdir -p /var/www/html/writable/cache \
             /var/www/html/writable/logs \
             /var/www/html/writable/session \
             /var/www/html/writable/uploads \
    && chown -R www-data:www-data /var/www/html/writable \
    && chmod -R 775 /var/www/html/writable

EXPOSE 80
