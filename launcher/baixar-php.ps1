param(
    [string]$Destino = "$PSScriptRoot\..\dist\NFe-Import-Cliente\php"
)

$ErrorActionPreference = 'Stop'
$zipUrl = 'https://windows.php.net/downloads/releases/php-8.3.31-Win32-vs16-x64.zip'
$tmpZip = Join-Path $env:TEMP 'php-portable-nfe.zip'
$tmpExtract = Join-Path $env:TEMP 'php-portable-nfe-extract'

Write-Host "Baixando PHP..."
Invoke-WebRequest -Uri $zipUrl -OutFile $tmpZip -UseBasicParsing

if (Test-Path $tmpExtract) { Remove-Item $tmpExtract -Recurse -Force }
Expand-Archive -Path $tmpZip -DestinationPath $tmpExtract -Force

New-Item -ItemType Directory -Path $Destino -Force | Out-Null
Copy-Item -Path (Join-Path $tmpExtract '*') -Destination $Destino -Recurse -Force

Remove-Item $tmpZip -Force -ErrorAction SilentlyContinue
Remove-Item $tmpExtract -Recurse -Force -ErrorAction SilentlyContinue

Write-Host "PHP instalado em: $Destino"
