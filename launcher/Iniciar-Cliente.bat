@echo off
title NFe Import - Servidor Local

set "PASTA=%~dp0app"
set "PHP_EXE="

cd /d "%PASTA%"

if exist "%~dp0php\php.exe" (
    set "PHP_EXE=%~dp0php\php.exe"
    goto :found
)

where php >nul 2>&1
if %errorlevel% equ 0 (
    set "PHP_EXE=php"
    goto :found
)

for /d %%D in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.*") do (
    if exist "%%D\php.exe" (
        set "PHP_EXE=%%D\php.exe"
        goto :found
    )
)

if exist "C:\php\php.exe" set "PHP_EXE=C:\php\php.exe" & goto :found
if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe" & goto :found

echo.
echo [ERRO] PHP nao encontrado.
echo Instale: winget install PHP.PHP.8.3
echo.
pause
exit /b 1

:found
echo.
echo  NFe Import - DUIMP / DI
echo  Pasta: %PASTA%
echo  PHP:   %PHP_EXE%
echo  URL:   http://localhost:8080
echo.

start "NFe Import Server" cmd /k "cd /d "%PASTA%" && "%PHP_EXE%" -S localhost:8080"

ping -n 3 127.0.0.1 >nul
start "" "http://localhost:8080"

exit /b 0
