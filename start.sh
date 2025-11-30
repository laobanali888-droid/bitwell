#!/bin/bash
# php artisan serve
cd "$(dirname "$0")"

php artisan workerman option stop
php artisan workerman option start --d

php artisan workerman swap stop
php artisan workerman swap start --d

echo "启动成功!"
