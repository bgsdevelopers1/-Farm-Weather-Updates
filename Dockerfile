FROM php:8.2-apache

# Enable Apache mod_rewrite and set ServerName
RUN a2enmod rewrite \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Configure recommended PHP production settings for sessions and error logging
RUN { \
      echo 'display_errors=Off'; \
      echo 'log_errors=On'; \
      echo 'error_reporting=E_ALL & ~E_DEPRECATED & ~E_STRICT'; \
      echo 'session.use_strict_mode=1'; \
    } > /usr/local/etc/php/conf.d/render.ini

WORKDIR /var/www/html

# Copy PHP application into Apache document root
COPY agric/agric/ /var/www/html/

# Ensure web server can write weather cache if needed
RUN chown -R www-data:www-data /var/www/html

EXPOSE 10000

# Bind Apache dynamically to Render's $PORT (defaults to 10000)
CMD ["sh", "-c", "PORT=${PORT:-10000}; sed -E -i \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -E -i \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
