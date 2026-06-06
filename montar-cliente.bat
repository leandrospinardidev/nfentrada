@echo off
title Montar pacote para cliente
setlocal

set "ROOT=%~dp0"
set "DIST=%ROOT%dist\NFe-Import-Cliente"
set "APP_SRC=%ROOT%nfe-import"
set "APP_DST=%DIST%\app"
set "PHP_DST=%DIST%\php"

echo.
echo  Montando pacote NF-e Import para cliente...
echo.

if not exist "%ROOT%launcher\node_modules" (
    echo  Instalando dependencias Node...
    cd /d "%ROOT%launcher"
    call npm install
    if errorlevel 1 goto :erro
)

echo  Copiando sistema (app)...
if exist "%DIST%" rmdir /s /q "%DIST%"
mkdir "%DIST%"
mkdir "%APP_DST%"
mkdir "%DIST%\tmp\tokens"

robocopy "%APP_SRC%" "%APP_DST%" /E /XD tmp\tokens documentos scripts /XF gerar_cli.php testar_*.php gerar_processos.php fetch_cnpj.php /NFL /NDL /NJH /NJS /nc /ns /np
if errorlevel 8 goto :erro

echo  Configurando modo cliente (licenca)...
copy /y "%APP_SRC%\config.local.php.example" "%APP_DST%\config.local.php" >nul
if exist "%APP_DST%\data\licencas.json" del /f "%APP_DST%\data\licencas.json" >nul

echo  Gerando NFe-Import.exe...
cd /d "%ROOT%launcher"
call npm run build
if errorlevel 1 goto :erro

copy /y "%ROOT%dist\NFe-Import.exe" "%DIST%\NFe-Import.exe" >nul
copy /y "%ROOT%launcher\Iniciar-Cliente.bat" "%DIST%\Iniciar.bat" >nul
copy /y "%ROOT%launcher\LEIA-ME-CLIENTE.txt" "%DIST%\LEIA-ME.txt" >nul

REM PHP portable
if not exist "%PHP_DST%\php.exe" (
    echo.
    echo  PHP portable nao encontrado em dist\php
    echo  Baixando PHP 8.3 Windows x64 ^(pode demorar^)...
    powershell -NoProfile -ExecutionPolicy Bypass -File "%ROOT%launcher\baixar-php.ps1" -Destino "%PHP_DST%"
    if errorlevel 1 (
        echo  [AVISO] Nao foi possivel baixar PHP. Cliente precisa instalar PHP ou winget.
    )
)

echo  Criando ZIP...
set "ZIP=%ROOT%dist\NFe-Import-Cliente.zip"
if exist "%ZIP%" del /f "%ZIP%"
powershell -NoProfile -Command "Compress-Archive -Path '%DIST%\*' -DestinationPath '%ZIP%' -Force"

echo.
echo  ========================================
echo   Pacote pronto!
echo  ========================================
echo.
echo   Pasta: %DIST%
echo   ZIP:   %ZIP%
echo.
echo   Envie o ZIP para seu cliente.
echo   Cliente extrai e clica em Iniciar.bat ou NFe-Import.exe
echo.
pause
exit /b 0

:erro
echo.
echo  [ERRO] Falha ao montar pacote.
pause
exit /b 1
