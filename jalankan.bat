@echo off
REM Menjalankan Royal Hotel di http://127.0.0.1:8000 memakai MySQL XAMPP (database db_hotel).
REM Sebelum menjalankan: buka XAMPP lalu klik Start pada MySQL.
cd /d "%~dp0"

if not exist vendor (
    echo [1/6] composer install...
    call composer install --no-interaction
)
if not exist node_modules (
    echo [2/6] npm install...
    call npm install
)
if not exist .env (
    echo [3/6] membuat .env dari .env.example ^(MySQL db_hotel^)...
    copy .env.example .env >nul
    call php artisan key:generate
)

echo [4/6] menyiapkan tabel database db_hotel...
call php artisan migrate --force --no-interaction
if errorlevel 1 (
    echo.
    echo GAGAL terhubung ke MySQL. Pastikan MySQL di XAMPP sudah Start, lalu jalankan file ini lagi.
    pause
    exit /b 1
)
call php artisan hotel:isi-data-awal --no-interaction

if not exist public\storage (
    echo [5/6] menghubungkan folder upload ^(storage:link^)...
    call php artisan storage:link
)
if not exist public\build\manifest.json (
    echo [6/6] build frontend...
    call npm run build
)
if not exist storage\app\tmp mkdir storage\app\tmp

echo.
echo Buka http://127.0.0.1:8000  (tekan Ctrl+C untuk berhenti)
echo Akun: admin@royalhotel.test / resepsionis@royalhotel.test / budi@royalhotel.test  - password: password
echo Data contoh ingin dikembalikan seperti awal? Jalankan reset-data.bat
echo.

REM Server PHP bawaan dijalankan langsung (bukan "artisan serve") supaya pengaturan upload ikut terpakai:
REM folder temp upload di dalam proyek + batas ukuran file 10 MB.
cd public
php -d upload_tmp_dir="%~dp0storage\app\tmp" -d upload_max_filesize=10M -d post_max_size=12M -S 127.0.0.1:8000 "%~dp0vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
