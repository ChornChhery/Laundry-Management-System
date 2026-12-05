FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql

COPY php-uploads.ini /usr/local/etc/php/conf.d/uploads.ini

RUN a2enmod rewrite
