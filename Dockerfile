FROM php:8.3-apache

# Install ekstensi PDO MySQL dan aktifkan modul Apache yang diperlukan
RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers rewrite

# Terapkan konfigurasi hardening PHP dan Apache
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-umc-security.ini
COPY docker/apache/security.conf /etc/apache2/conf-available/umc-security.conf
RUN a2enconf umc-security

WORKDIR /var/www/html

# Salin source code aplikasi
COPY src/ /var/www/html/

RUN chown -R www-data:www-data /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \;

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD php -r '$c = @file_get_contents("http://127.0.0.1/health.php"); exit($c !== false && strpos($c, "\"status\":\"ok\"") !== false ? 0 : 1);'
