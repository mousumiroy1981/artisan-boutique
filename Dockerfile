FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite

# Production PHP settings: errors are logged (visible in Render's Logs tab),
# never displayed to visitors.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Only public/ is served by Apache. includes/ (settings, database code,
# templates) sits beside it, out of reach of the web: pages load it with
# __DIR__ . '/../includes/...'.
WORKDIR /var/www/html
COPY public/ /var/www/html/
COPY includes/ /var/www/includes/

RUN chown -R www-data:www-data /var/www/html /var/www/includes \
    && chmod -R 755 /var/www/html /var/www/includes

EXPOSE 80
