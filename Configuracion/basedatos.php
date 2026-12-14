<?php

require_once __DIR__ . '/entorno.php';

class Basedatos {
private static $conexion = null;

public static function conectar() {
if (self::$conexion === null) {
    try {
        // Por defecto: MySQL/MariaDB local de XAMPP en Windows (root sin contraseña).
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = (int) (getenv('DB_PORT') ?: 3306);
        $dbname = getenv('DB_NAME') ?: 'dbrrsscita';
        $usuario = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASS') ?: '';

        // Bases en la nube (Aiven, etc.) exigen TLS: activar con DB_SSL=1 en .env.
        $opciones = getenv('DB_SSL') === '1' ? [PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false] : [];

        self::$conexion = new PDO(
            "mysql:host=" . $host . ";port=" . $port . ";dbname=" . $dbname . ";charset=utf8mb4",
            $usuario,
            $password,
            $opciones
        );

        // Configurar PDO
        self::$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        

    } catch (PDOException $e) {
        error_log('Basedatos::conectar - ' . $e->getMessage());
        throw new RuntimeException('No se pudo conectar con la base de datos. Intente nuevamente más tarde.');
    }
}

return self::$conexion;
}
}