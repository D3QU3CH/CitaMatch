<?php
// Buscar personas por nombre de usuario y ver su perfil público con la afinidad que tienen contigo.
require_once __DIR__ . '/../Modelo/perfilmodelo.php';
require_once __DIR__ . '/../Modelo/ubicacionmodelo.php';
require_once __DIR__ . '/../Modelo/retomodelo.php';
require_once __DIR__ . '/../Utilidades/perfiladoalmacen.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['perfil'])) {
    echo json_encode(["exito" => false, "mensaje" => "Sesión no encontrada"]);
    exit;
}

$yo = (int) $_SESSION['perfil']['tbperfilid'];
$perfilModelo = new PerfilModelo();
$categorias = ['musica' => 'Música', 'comida' => 'Comida', 'deporte' => 'Deporte'];

// Afinidad por categoría y general (promedio de las categorías que ambos tienen calculadas), en porcentaje.
function afinidadEntre($yo, $otro, array $categorias)
{
    $porCategoria = [];
    $puntajes = [];
    foreach ($categorias as $clave => $nombre) {
        $comparacion = (new PerfiladoAlmacen($clave))->comparar($yo, $otro);
        if ($comparacion !== null) {
            $puntajes[] = $comparacion['score'];
            $comparacion['porcentaje'] = (int) round($comparacion['score'] * 100);
        }
        $porCategoria[$clave] = $comparacion;
    }
    $general = $puntajes ? (int) round(array_sum($puntajes) / count($puntajes) * 100) : null;
    return [$general, $porCategoria];
}

function ubicacionPublica($ubicacionId)
{
    if (empty($ubicacionId)) {
        return null;
    }
    $u = (new UbicacionModelo())->getPorId($ubicacionId);
    // Sin el distrito: basta con saber la zona aproximada de otra persona
    $partes = array_filter([$u['tbcantonnombre'] ?? null, $u['tbprovincianombre'] ?? null]);
    return $partes ? implode(', ', $partes) : null;
}

$accion = $_REQUEST['accion'] ?? '';

switch ($accion) {

    case 'buscar':
        $texto = trim((string) ($_GET['q'] ?? ''));
        if ($texto === '' || mb_strlen($texto) > 50) {
            echo json_encode(["exito" => true, "data" => []]);
            break;
        }

        $resultados = [];
        foreach ($perfilModelo->buscarClientes($texto, $yo) as $fila) {
            [$general] = afinidadEntre($yo, (int) $fila['tbperfilid'], $categorias);
            $resultados[] = [
                'tbperfilid' => (int) $fila['tbperfilid'],
                'tbperfilnombre' => $fila['tbperfilnombre'],
                'ubicacion' => ubicacionPublica($fila['tbubicacionid']),
                'afinidad' => $general
            ];
        }
        echo json_encode(["exito" => true, "data" => $resultados]);
        break;

    case 'getPerfil':
        $id = (int) ($_GET['id'] ?? 0);
        $perfil = $id > 0 ? $perfilModelo->getPerfil($id) : null;
        if (!$perfil || !$perfil['tbperfilactivo'] || $perfil['tbperfilrol'] !== 'cliente') {
            echo json_encode(["exito" => false, "mensaje" => "Este perfil no existe o ya no está disponible."]);
            break;
        }

        [$general, $porCategoria] = afinidadEntre($yo, $id, $categorias);

        $gustos = [];
        foreach ($categorias as $clave => $nombre) {
            $guardado = (new PerfiladoAlmacen($clave))->obtener($id);
            $preferencias = $guardado['preferencias'] ?? [];
            arsort($preferencias);
            $lista = [];
            $preferencias = array_filter($preferencias, fn($peso) => $peso >= 0.01); // no mostrar gustos de 0 %
            foreach (array_slice($preferencias, 0, 6, true) as $etiqueta => $peso) {
                $lista[] = ['etiqueta' => (string) $etiqueta, 'porcentaje' => (int) round($peso * 100)];
            }
            $gustos[] = [
                'clave' => $clave,
                'nombre' => $nombre,
                'gustos' => $lista,
                'afinidad' => $porCategoria[$clave]
            ];
        }

        $fotografia = null;
        try {
            $pf = (new RetoModelo())->getPerfilFotografico($id);
            if (!empty($pf['totalFotos'])) {
                $fotografia = [
                    'totalRetos' => $pf['totalRetos'],
                    'totalPodios' => $pf['totalPodios'],
                    'promedioGeneral' => $pf['promedioGeneral'],
                    'estilo' => $pf['perfilEstructural']['estiloPrincipal'] ?? null
                ];
            }
        } catch (\Throwable $e) {
            error_log('personacontrolador fotografia: ' . $e->getMessage());
        }

        echo json_encode([
            "exito" => true,
            "data" => [
                'tbperfilid' => $id,
                'nombre' => $perfil['tbperfilnombre'],
                'ubicacion' => ubicacionPublica($perfil['tbubicacionid']),
                'esPropio' => $id === $yo,
                'afinidad' => $general,
                'categorias' => $gustos,
                'fotografia' => $fotografia
            ]
        ], JSON_UNESCAPED_UNICODE);
        break;

    default:
        echo json_encode(["exito" => false, "mensaje" => "Acción no reconocida"]);
        break;
}
