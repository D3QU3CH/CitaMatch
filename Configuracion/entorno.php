<?php

// Carga variables desde el archivo .env de la raíz (en Windows no hay "export" en la terminal).
// Las variables ya definidas en el sistema tienen prioridad sobre el archivo.
(function () {
    $archivo = dirname(__DIR__) . '/.env';
    if (!is_readable($archivo)) {
        return;
    }
    foreach (file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
            continue;
        }
        [$nombre, $valor] = array_map('trim', explode('=', $linea, 2));
        $valor = trim($valor, "\"'");
        if (getenv($nombre) === false) {
            putenv("$nombre=$valor");
        }
    }
})();
