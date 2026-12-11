FROM php:8.2-apache

# pdo_mysql for the database, opcache so PHP does not re-compile every file on every request
RUN docker-php-ext-install pdo_mysql opcache

COPY php-uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY php-performance.ini /usr/local/etc/php/conf.d/performance.ini

RUN a2enmod rewrite expires headers deflate \
    && mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions \
    && sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf
