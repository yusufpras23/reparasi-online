@echo off
REM Menjalankan web di laptop ini. Biarkan jendela ini terbuka selama dipakai.
REM Buka di browser: http://127.0.0.1:8000
REM Dari HP (satu WiFi): http://IP-LAPTOP:8000  (lihat IP dengan perintah ipconfig)
cd /d "%~dp0"
php artisan serve --host=0.0.0.0 --port=8000
