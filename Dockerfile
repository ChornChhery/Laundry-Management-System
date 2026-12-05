FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql

COPY php-uploads.ini /usr/local/etc/php/conf.d/uploads.ini

RUN a2enmod rewrite \
    && mkdir -p /var/lib/php/sessions \
    && chown -R www-data:www-data /var/lib/php/sessions \
    && sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
