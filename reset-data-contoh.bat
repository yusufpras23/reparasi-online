@echo off
cd /d "%~dp0"
echo ==========================================================
echo  RESET DATA CONTOH
echo  PERINGATAN: SEMUA data di database akan DIHAPUS lalu
echo  diganti data contoh (40 mobil, 48 SPK).
echo  Tutup jendela ini kalau tidak jadi.
echo ==========================================================
pause
php artisan migrate:fresh --seed --force
echo.
echo Selesai. Jalankan jalankan.bat lalu buka http://127.0.0.1:8000
pause
