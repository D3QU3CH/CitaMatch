@echo off
rem Crea la base de datos dbrrsscita en el MySQL/MariaDB local de XAMPP (usuario root sin contraseña)
cd /d "%~dp0"
set MYSQL=C:\xampp\mysql\bin\mysql.exe
if not exist "%MYSQL%" set MYSQL=mysql
"%MYSQL%" -u root --default-character-set=utf8mb4 < BaseDatos\ScriptsSQL\dbrrsscita.sql && echo Base de datos creada. || echo Error: enciende MySQL en el panel de XAMPP e intenta de nuevo.
pause
