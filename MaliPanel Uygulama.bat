@echo off
chcp 65001 >nul
cd /d "%~dp0"
title MaliPanel
rem === MaliPanel'i masaustu UYGULAMASI gibi acar (adres cubugu olmadan) ===

where php >nul 2>nul
if errorlevel 1 (
    echo PHP bulunamadi. PHP 8.1+ kurup PATH'e ekleyin: https://windows.php.net/download
    pause
    exit /b 1
)

rem Sunucuyu arka planda baslat (zaten calisiyorsa yenisi acilmaz)
start "MaliPanel Sunucu" /min cmd /c "php -S 127.0.0.1:8000 -t public"

rem Sunucunun hazir olmasini bekle
timeout /t 2 /nobreak >nul

set "URL=http://127.0.0.1:8000/?r=dashboard"
set "EDGE1=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
set "EDGE2=%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"
set "CHROME1=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
set "CHROME2=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"

if exist "%EDGE1%"   ( start "" "%EDGE1%"   --app="%URL%" --window-size=1360,860 & goto son )
if exist "%EDGE2%"   ( start "" "%EDGE2%"   --app="%URL%" --window-size=1360,860 & goto son )
if exist "%CHROME1%" ( start "" "%CHROME1%" --app="%URL%" --window-size=1360,860 & goto son )
if exist "%CHROME2%" ( start "" "%CHROME2%" --app="%URL%" --window-size=1360,860 & goto son )
start "" "%URL%"

:son
exit
