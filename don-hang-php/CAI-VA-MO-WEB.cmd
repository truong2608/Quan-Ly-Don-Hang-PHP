@echo off
setlocal
set "PHP=%~dp0..\..\php\php.exe"
if not exist "%PHP%" (
    echo Khong tim thay php.exe cua XAMPP.
    echo Hay dat thu muc don-hang-php truc tiep trong thu muc htdocs cua XAMPP.
    pause
    exit /b 1
)
"%PHP%" "%~dp0database\install.php"
if errorlevel 1 (
    pause
    exit /b 1
)
if not defined APP_URL set "APP_URL=http://localhost/don-hang-php"
echo.
echo Mo web tai %APP_URL%/
if /i not "%~1"=="--no-browser" start "" "%APP_URL%/"
exit /b 0
