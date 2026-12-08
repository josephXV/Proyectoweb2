@echo off
setlocal EnableExtensions
chcp 65001 >nul
title Despliegue - API fincas pineras

echo ============================================================
echo   Despliegue automatico - API de gestion de fincas pineras
echo ============================================================
echo.

set "REPO_URL=https://github.com/josephXV/Proyectoweb2.git"
set "DESTINO=%USERPROFILE%\Documents\Proyectoweb2"

rem ---------- 1. Requisitos ----------
echo [1/6] Revisando requisitos...

where git >nul 2>&1
if errorlevel 1 (
    echo.
    echo   Falta Git. Instalelo desde https://git-scm.com/download/win
    echo   y vuelva a ejecutar este archivo.
    start "" "https://git-scm.com/download/win"
    goto :fin_error
)

set "FALTA_PHP=0"
where php >nul 2>&1 || set "FALTA_PHP=1"
where composer >nul 2>&1 || set "FALTA_PHP=1"

if "%FALTA_PHP%"=="1" (
    echo.
    echo   Falta PHP o Composer. Se instalaran con el instalador oficial
    echo   de Laravel ^(php.new^). Esto puede tardar unos minutos...
    echo.
    powershell -NoProfile -ExecutionPolicy Bypass -Command "[System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))"
    if errorlevel 1 (
        echo   No se pudo instalar PHP. Revise su conexion a internet.
        goto :fin_error
    )
    echo.
    echo   PHP y Composer quedaron instalados.
    echo   CIERRE esta ventana y vuelva a ejecutar desplegar.bat
    echo   para que Windows reconozca los nuevos programas.
    goto :fin_ok_pausa
)

php -r "exit(extension_loaded('pdo_sqlite') ? 0 : 1);"
if errorlevel 1 (
    echo.
    echo   PHP no tiene habilitada la extension pdo_sqlite.
    echo   Abra el php.ini que aparece abajo y quite el ; de
    echo   extension=pdo_sqlite y extension=sqlite3
    php --ini
    goto :fin_error
)
echo   Git, PHP y Composer listos.

rem ---------- 2. Codigo ----------
echo.
echo [2/6] Obteniendo el codigo...

if exist "%~dp0artisan" (
    set "PROYECTO=%~dp0"
) else (
    set "PROYECTO=%DESTINO%"
    if not exist "%DESTINO%\artisan" (
        git clone "%REPO_URL%" "%DESTINO%"
        if errorlevel 1 goto :fin_error
    )
)
cd /d "%PROYECTO%"
echo   Carpeta del proyecto: %CD%

git checkout main >nul 2>&1
git pull --ff-only
if errorlevel 1 (
    echo   Aviso: no se pudo actualizar desde GitHub ^(cambios locales o sin internet^).
    echo   Se continua con la version que ya esta en la carpeta.
)

rem ---------- 3. Dependencias ----------
echo.
echo [3/6] Instalando dependencias ^(composer install^)...
call composer install --no-interaction --prefer-dist
if errorlevel 1 goto :fin_error

rem ---------- 4. Configuracion ----------
echo.
echo [4/6] Configurando el entorno...
if not exist ".env" (
    copy ".env.example" ".env" >nul
    echo   Se creo el archivo .env
)

findstr /R /C:"^APP_KEY=$" ".env" >nul 2>&1
if not errorlevel 1 (
    php artisan key:generate --force
    if errorlevel 1 goto :fin_error
)

if not exist "database\database.sqlite" (
    type nul > "database\database.sqlite"
    echo   Se creo la base de datos SQLite
)

rem ---------- 5. Base de datos ----------
echo.
echo [5/6] Migrando la base de datos y cargando datos iniciales...
php artisan migrate --force
if errorlevel 1 goto :fin_error
php artisan db:seed --force
if errorlevel 1 goto :fin_error
php artisan optimize:clear >nul 2>&1

rem ---------- 6. Servidor ----------
echo.
echo [6/6] Iniciando la API...
echo.
echo ============================================================
echo   API disponible en:  http://127.0.0.1:8000/api
echo.
echo   Usuarios de prueba ^(contrasena: password123^):
echo     administrador@pina.test
echo     operario@pina.test
echo     consultor@pina.test
echo.
echo   Para probar: abra Bruno ^> Open Collection ^> carpeta "bruno"
echo   Para detener el servidor: Ctrl + C
echo ============================================================
echo.
php artisan serve --host=127.0.0.1 --port=8000
goto :eof

:fin_ok_pausa
echo.
pause
exit /b 0

:fin_error
echo.
echo   El despliegue se detuvo por un error. Revise el mensaje de arriba.
pause
exit /b 1
