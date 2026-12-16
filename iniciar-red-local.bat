@echo off
REM ==============================================================
REM  CEPRE UNU - Iniciar en la red local
REM  Haga doble clic en este archivo. No hace falta editarlo.
REM
REM  La IP y el puerto de este equipo se guardan en su archivo .env
REM  (RED_LOCAL_IP y RED_LOCAL_PUERTO), que git no modifica: cada
REM  equipo conserva los suyos al actualizar. La primera vez, el
REM  script los toma de APP_URL o los pregunta.
REM
REM  Para cambiarlos, edite esas lineas del .env o ejecute, por ejemplo:
REM    iniciar-red-local.bat -Ip 192.168.1.60 -Puerto 8080
REM
REM  La primera vez, ejecutelo como administrador (clic derecho >
REM  Ejecutar como administrador) para crear la regla de firewall.
REM ==============================================================

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0iniciar-red-local.ps1" %*

echo.
pause
