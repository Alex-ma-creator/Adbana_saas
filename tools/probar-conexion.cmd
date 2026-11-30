@echo off
rem ---------------------------------------------------------------------------
rem  probar-conexion.cmd
rem  Lanzador. La logica esta en probar-conexion.ps1 (PowerShell, incluido en
rem  Windows). No requiere Node, ni PHP, ni instalar nada.
rem
rem  Uso:
rem    probar-conexion.cmd
rem    probar-conexion.cmd --base https://3.143.255.64.nip.io --slug mi-restaurante
rem    probar-conexion.cmd --base http://localhost:8080 --escribir
rem ---------------------------------------------------------------------------
setlocal
chcp 65001 >nul 2>&1

set "PS1=%~dp0probar-conexion.ps1"
if not exist "%PS1%" (
  echo.
  echo   No se encontro "%PS1%"
  echo   Copia probar-conexion.ps1 junto a este archivo.
  echo.
  exit /b 2
)

powershell -NoProfile -ExecutionPolicy Bypass -File "%PS1%" %*
exit /b %ERRORLEVEL%
