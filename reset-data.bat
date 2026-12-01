@echo off
REM Mengosongkan database db_hotel lalu mengisi ulang data contoh (tanggal mengikuti hari ini).
REM Jalankan sebelum demo. Pastikan MySQL di XAMPP sudah Start.
cd /d "%~dp0"
echo Semua data di db_hotel akan dihapus dan diisi ulang dengan data contoh.
pause
call php artisan migrate:fresh --seed --force --no-interaction
call php artisan optimize:clear
echo.
echo Selesai. Data contoh siap untuk demo.
pause
