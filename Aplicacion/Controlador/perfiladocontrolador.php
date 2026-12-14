<?php

require_once __DIR__ . '/../Utilidades/autenticacion.php';
require_once __DIR__ . '/../Utilidades/perfiladoalmacen.php';
require_once __DIR__ . '/../Modelo/perfilmodelo.php';

header('Content-Type: application/json; charset=utf-8');

exigirSesion();
exigirRol(['admin']);


$accion   = $_REQUEST['accion'] ?? '';
$tipo     = $_GET['tipo'] ?? 'musical';
$perfilId = $_REQUEST['perfilId'] ?? null;

$tiposModelos = [
    'musical' => [
        'archivo' => APP_PATH . '/Modelo/perfilmusicalmodelo.php',
        'clase'   => 'PerfilMusicalModelo',
    ],
];

switch ($accion) {

    case 'getPerfilado':
        if (!$perfilId) {
            echo json_encode(["exito" => false, "mensaje" => "ID de perfil no proporcionado"]);
            break;
        }

        if (!array_key_exists($tipo, $tiposModelos)) {
            echo json_encode(["exito" => false, "mensaje" => "Tipo de perfilado no reconocido: {$tipo}"]);
            break;
        }

        $config = $tiposModelos[$tipo];
        require_once $config['archivo'];
        $clase  = $config['clase'];
        $modelo = new $clase();

        $resultado = $modelo->generarPerfilado($perfilId);
        echo json_encode($resultado);
        break;

    case 'buscarCoincidencias':
        if (!$perfilId) {
            echo json_encode(["exito" => false, "mensaje" => "ID de perfil no proporcionado"]);
            break;
        }

        $almacen = new PerfiladoAlmacen('musica');
        $punto = $almacen->obtener((int) $perfilId);

        if ($punto === null || empty($punto['preferencias'])) {
            echo json_encode(["exito" => false, "mensaje" => "El perfil aún no tiene perfilado musical (genéralo primero)"]);
            break;
        }

        $similares = $almacen->buscarSimilares((int) $perfilId, 5);

        $ids = array_values(array_unique(array_map('intval', array_column($similares, 'tbperfilid'))));
        $ids = array_values(array_filter($ids, fn($id) => $id !== (int) $perfilId));

        $perfilModelo = new PerfilModelo();
        $coincidencias = $perfilModelo->getCoincidencias($ids, (int) $perfilId);

        $scorePorId = [];
        foreach ($similares as $s) {
            $scorePorId[(int) $s['tbperfilid']] = $s['score'];
        }

        foreach ($coincidencias as &$c) {
            $c['score'] = $scorePorId[(int) $c['tbperfilid']] ?? 0.0;
        }
        unset($c);

        usort($coincidencias, fn($a, $b) => $b['score'] <=> $a['score']);

        echo json_encode(["exito" => true, "data" => $coincidencias]);
        break;

    default:
        echo json_encode(["exito" => false, "mensaje" => "Acción no reconocida"]);
        break;
}