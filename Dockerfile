FROM php:8.2-apache

WORKDIR /var/www/html

COPY . /var/www/html

RUN chown -R root:root /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \; \
    && install -d -m 0700 /var/lib/portfolio-leads \
    && printf '%s\n' '<LocationMatch "^/storage(?:/|$)">' '    Require all denied' '</LocationMatch>' '<Directory "/var/lib/portfolio-leads">' '    Require all denied' '</Directory>' > /etc/apache2/conf-available/portfolio-private.conf \
    && a2enconf portfolio-private \
    && a2enmod rewrite \
    && php -l /var/www/html/includes/portfolio-mail.php \
    && php -l /var/www/html/index.php \
    && apache2ctl configtest

COPY docker/portfolio-entrypoint.sh /usr/local/bin/portfolio-entrypoint
RUN chmod 0755 /usr/local/bin/portfolio-entrypoint && sh -n /usr/local/bin/portfolio-entrypoint

ENTRYPOINT ["/usr/local/bin/portfolio-entrypoint"]
CMD ["apache2-foreground"]
EXPOSE 80
