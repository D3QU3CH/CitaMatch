@echo off
rem Arranca CitaMatch en http://localhost:8000 (necesita PHP 8.3+ y MySQL/MariaDB de XAMPP encendido)
cd /d "%~dp0"
if not exist .env copy .env.example .env >nul

rem Usa el "php" del PATH si es 8.3+; si no (p. ej. el de XAMPP), busca el PHP 8.3 instalado con winget.
set PHP=php
"%PHP%" -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);" 2>nul && goto arrancar
for /d %%D in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.*") do if exist "%%D\php.exe" set PHP=%%D\php.exe
"%PHP%" -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);" 2>nul && goto arrancar
echo Se necesita PHP 8.3 o superior. Instalalo con:  winget install PHP.PHP.8.3
pause
exit /b 1

:arrancar
echo CitaMatch en http://localhost:8000  (Ctrl+C para detener)
"%PHP%" -S localhost:8000 -t Publico
