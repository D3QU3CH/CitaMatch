# CitaMatch

App de citas en PHP (MVC) con MySQL/MariaDB.

## Requisitos en Windows

- **PHP 8.3 o superior** en el PATH, con las extensiones `pdo_mysql`, `mysqli`, `curl`, `mbstring`, `gd`, `zip`, `openssl` y `fileinfo` activadas en `php.ini`.
- **XAMPP** (solo se usa su MySQL/MariaDB y phpMyAdmin).

## Puesta en marcha

1. Abre el panel de XAMPP y enciende **MySQL**.
2. Doble clic en `crear-bd.bat`: crea la base `dbrrsscita` con datos de ejemplo.
3. Doble clic en `iniciar.bat` y abre http://localhost:8000

La primera vez, `iniciar.bat` crea `.env` a partir de `.env.example`. Ahí se configuran la base de datos y las claves de los servicios externos (Qdrant, Brevo, Cloudinary, etc.). `.env` no se sube a GitHub.

Usuarios de ejemplo: `admin` y `cliente`, con contraseña `B7K2M9R4`.

Base de datos en el navegador: http://localhost/phpmyadmin (con Apache encendido en XAMPP).
