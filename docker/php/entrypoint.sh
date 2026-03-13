#!/bin/bash
set -e

# 切換到工作目錄
cd /var/www/html

# 如果 vendor 目錄不存在，執行 composer install
if [ ! -d "vendor" ]; then
    echo "vendor 目錄不存在，正在執行 composer install..."
    composer install --no-dev --optimize-autoloader
fi

# 確保權限正確
chown -R www-data:www-data /var/www/html/writable
chown -R www-data:www-data /var/www/html/public/uploads
chmod -R 755 /var/www/html/writable
chmod -R 755 /var/www/html/public/uploads

# 執行原始命令（啟動 Apache）
exec "$@"
