@echo off
REM ==========================================================
REM  Setup pertama kali - Web Cek Progres Auto Look (Windows)
REM  Syarat: XAMPP (PHP 8.2+, MySQL) dan Composer sudah terpasang,
REM          MySQL di XAMPP Control Panel sudah di-Start.
REM ==========================================================
cd /d "%~dp0"

if not exist .env (
    copy .env.example .env
    echo [OK] File .env dibuat.
)

echo.
echo === 1/5 Memasang library PHP (composer install) ===
call composer install
if errorlevel 1 goto gagal

echo.
echo === 2/5 Membuat kunci aplikasi ===
php artisan key:generate
if errorlevel 1 goto gagal

echo.
echo === 3/5 Membuat database reparasi_online (bila belum ada) ===
php -r "try { $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', ''); $pdo->exec('CREATE DATABASE IF NOT EXISTS reparasi_online CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); echo 'Database siap.'.PHP_EOL; } catch (Exception $e) { echo 'GAGAL konek MySQL: '.$e->getMessage().PHP_EOL; exit(1); }"
if errorlevel 1 goto gagal

echo.
echo === 4/5 Membuat tabel + data contoh ===
php artisan migrate:fresh --seed --force
if errorlevel 1 goto gagal

echo.
echo === 5/5 Menghubungkan folder foto ===
php artisan storage:link

echo.
echo ==========================================================
echo  SELESAI. Jalankan:  jalankan.bat
echo  Login staf: admin / sa / kabeng / staf  - password: password
echo ==========================================================
pause
exit /b 0

:gagal
echo.
echo *** Ada langkah yang gagal. Baca pesan di atas. ***
pause
exit /b 1
