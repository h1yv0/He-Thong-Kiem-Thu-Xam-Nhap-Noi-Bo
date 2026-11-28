FROM php:8.3-apache-bookworm

ARG PDO_SQLSRV_VERSION=5.13.3

# 1. Cài đặt các extension cho SQL Server VÀ Docker CLI
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl libgssapi-krb5-2 unixodbc-dev docker.io $PHPIZE_DEPS \
    && curl -fsSL https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb -o /tmp/microsoft-prod.deb \
    && dpkg -i /tmp/microsoft-prod.deb \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 \
    && pecl install pdo_sqlsrv-${PDO_SQLSRV_VERSION} \
    && docker-php-ext-enable pdo_sqlsrv \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/* /tmp/microsoft-prod.deb /tmp/pear

# 2. Cấp quyền cho user www-data được dùng Docker
RUN usermod -aG docker www-data

WORKDIR /var/www/html

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/pentest.ini
COPY . .

# 3. Tạo thư mục chứa kết quả quét và phân quyền cho www-data
RUN mkdir -p storage/evidence storage/scans && chown -R www-data:www-data storage

# 4. Tạo script khởi động để fix quyền Docker socket (Dành cho Docker Desktop trên Windows)
RUN printf '#!/bin/sh\n\
chmod 666 /var/run/docker.sock\n\
apache2-foreground\n' > /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

# Chạy script thay vì chạy apache trực tiếp
CMD ["/usr/local/bin/entrypoint.sh"]