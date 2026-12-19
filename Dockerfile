FROM php:8.3-apache

# Cài tiện ích hệ thống, chứng chỉ SSL (cho Aiven MySQL) và extension PDO MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip ca-certificates \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers \
    && echo 'variables_order = "EGPCS"' > /usr/local/etc/php/conf.d/env.ini \
    && rm -rf /var/lib/apt/lists/*

# Cho phép .htaccess hoạt động trong /var/www/html và ẩn phiên bản Apache
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf "ServerTokens Prod\nServerSignature Off\n" > /etc/apache2/conf-enabled/security-custom.conf

# Cài Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Nạp thư viện Composer trước để tận dụng Docker cache
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader

# Sao chép toàn bộ mã nguồn
COPY . .

# Đảm bảo quyền ghi cho logs và uploads
RUN mkdir -p logs uploads storage \
    && chown -R www-data:www-data logs uploads storage

# Lắng nghe đúng cổng $PORT do Render cấp (mặc định 80 khi chạy thử local)
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/80/$PORT/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"]
