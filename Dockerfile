FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends msmtp msmtp-mta \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/msmtprc /etc/msmtprc
RUN chmod 644 /etc/msmtprc
COPY docker/php-mail.ini /usr/local/etc/php/conf.d/zz-mail.ini
COPY docker/apache-dev.conf /etc/apache2/conf-enabled/zzz-cczoo-dev.conf
COPY --chown=www-data:www-data . /var/www/html/

WORKDIR /var/www/html

EXPOSE 80
