FROM php:8.2-apache

WORKDIR /var/www/html

# Verify built-in cURL extension, enable Apache modules, and allow .htaccess overrides
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'curl extension missing\n'); exit(1); }" \
    && a2enmod rewrite headers \
    && printf "ServerName localhost\nUseCanonicalName Off\n" > /etc/apache2/conf-enabled/server-proxy.conf \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

COPY . /var/www/html/

RUN chown -R www-data:www-data /var/www/html/uploads /var/www/html/welcome.html /var/www/html/about_us.html \
    && chmod -R 775 /var/www/html/uploads

EXPOSE 80

CMD ["sh", "-c", "PORT=${PORT:-80}; sed -E -i \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -E -i \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
