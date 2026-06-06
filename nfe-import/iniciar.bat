@echo off
chcp 65001 >nul
title NF-e Import — Servidor Local

set "PASTA=%~dp0nfe-import"
cd /d "%PASTA%"

where php >nul 2>&1
if errorlevel 1 (
    echo [ERRO] PHP nao encontrado no PATH.
    echo Instale o PHP ou adicione ao PATH do Windows.
    pause
    exit /b 1
)

echo.
echo  NF-e Import — DUIMP / DI
echo  Pasta: %PASTA%
echo  URL:   http://localhost:8080
echo.
echo  O servidor abrira em outra janela.
echo  Para parar: feche a janela "NF-e Import Server" ou pressione Ctrl+C nela.
echo.

start "NF-e Import Server" cmd /k "cd /d "%PASTA%" && php -S localhost:8080"

timeout /t 2 /nobreak >nul
start "" "http://localhost:8080"

exit /b 0
