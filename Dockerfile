FROM php:8.3-apache

# Railway supplies PORT at runtime. Configure Apache to listen on it.
RUN a2enmod rewrite
COPY apache-railway-entrypoint.sh /usr/local/bin/apache-railway-entrypoint
RUN chmod +x /usr/local/bin/apache-railway-entrypoint

# The starter app's web root is public/.
ENV APP_ROOT=/var/www/html
COPY . ${APP_ROOT}/
RUN sed -i 's#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '\n<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf

EXPOSE 8080
CMD ["/usr/local/bin/apache-railway-entrypoint"]
