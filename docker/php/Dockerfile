FROM php:8.1-apache

# 安裝系統依賴
RUN apt-get update && apt-get install -y \
    curl \
    git \
    zip \
    unzip \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libzip-dev \
    libicu-dev \
    && rm -rf /var/lib/apt/lists/* \
    && apt-get clean

# 安裝 PHP 擴展
RUN docker-php-ext-install \
    mysqli \
    pdo \
    pdo_mysql \
    opcache \
    zip \
    intl

# 安裝 GD 擴展（圖片處理）
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd

# 安裝 Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 啟用 Apache mod_rewrite（CodeIgniter 需要）
RUN a2enmod rewrite

# 設定 Apache 配置
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|g' /etc/apache2/sites-available/000-default.conf
RUN sed -i 's|<Directory /var/www/html>|<Directory /var/www/html/public>|g' /etc/apache2/sites-available/000-default.conf
RUN sed -i 's|AllowOverride None|AllowOverride All|g' /etc/apache2/sites-available/000-default.conf

# 複製 PHP 配置檔案
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini

# 創建 entrypoint 腳本
RUN echo '#!/bin/bash' > /usr/local/bin/entrypoint.sh && \
    echo 'set -e' >> /usr/local/bin/entrypoint.sh && \
    echo '' >> /usr/local/bin/entrypoint.sh && \
    echo '# 切換到工作目錄' >> /usr/local/bin/entrypoint.sh && \
    echo 'cd /var/www/html' >> /usr/local/bin/entrypoint.sh && \
    echo '' >> /usr/local/bin/entrypoint.sh && \
    echo '# 如果 vendor 目錄不存在，執行 composer install' >> /usr/local/bin/entrypoint.sh && \
    echo 'if [ ! -d "vendor" ]; then' >> /usr/local/bin/entrypoint.sh && \
    echo '    echo "vendor 目錄不存在，正在執行 composer install..."' >> /usr/local/bin/entrypoint.sh && \
    echo '    composer install --no-dev --optimize-autoloader' >> /usr/local/bin/entrypoint.sh && \
    echo 'fi' >> /usr/local/bin/entrypoint.sh && \
    echo '' >> /usr/local/bin/entrypoint.sh && \
    echo '# 確保權限正確' >> /usr/local/bin/entrypoint.sh && \
    echo 'chown -R www-data:www-data /var/www/html/writable' >> /usr/local/bin/entrypoint.sh && \
    echo 'chown -R www-data:www-data /var/www/html/public/uploads' >> /usr/local/bin/entrypoint.sh && \
    echo 'chmod -R 755 /var/www/html/writable' >> /usr/local/bin/entrypoint.sh && \
    echo 'chmod -R 755 /var/www/html/public/uploads' >> /usr/local/bin/entrypoint.sh && \
    echo '' >> /usr/local/bin/entrypoint.sh && \
    echo '# 執行原始命令（啟動 Apache）' >> /usr/local/bin/entrypoint.sh && \
    echo 'exec "$@"' >> /usr/local/bin/entrypoint.sh && \
    chmod +x /usr/local/bin/entrypoint.sh

# 複製 API 專案檔案
COPY api/ /var/www/html/

# 設定工作目錄
WORKDIR /var/www/html

# 設定權限
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && mkdir -p /var/www/html/writable \
    && mkdir -p /var/www/html/public/uploads \
    && chown -R www-data:www-data /var/www/html/writable \
    && chown -R www-data:www-data /var/www/html/public/uploads

# 暴露端口
EXPOSE 80

# 設定 entrypoint
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

# 啟動 Apache
CMD ["apache2-foreground"]
