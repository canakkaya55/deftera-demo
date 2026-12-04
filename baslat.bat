@echo off
chcp 65001 >nul
cd /d "%~dp0"
where php >nul 2>nul
if errorlevel 1 (
    echo PHP bulunamadi. https://windows.php.net/download adresinden PHP 8.1+ indirip PATH'e ekleyin.
    pause
    exit /b 1
)
echo MaliPanel baslatiliyor: http://127.0.0.1:8000
echo Demo giris: admin@malipanel.test / Demo1234!
start "" http://127.0.0.1:8000
php -S 127.0.0.1:8000 -t public
