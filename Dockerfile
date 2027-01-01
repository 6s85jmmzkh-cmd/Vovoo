FROM php:8.3-apache

# Ensure Apache loads exactly one MPM. The PHP Apache image is designed
# to run with prefork; explicitly disable event/worker if present.
RUN a2dismod mpm_event mpm_worker 2>/dev/null || true; \
    a2enmod mpm_prefork rewrite

COPY apache-railway-entrypoint.sh /usr/local/bin/apache-railway-entrypoint
RUN chmod +x /usr/local/bin/apache-railway-entrypoint

COPY . /var/www/html/
RUN sed -i 's#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
    && printf '\n<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf

EXPOSE 8080
CMD ["/usr/local/bin/apache-railway-entrypoint"]
