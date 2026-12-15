<?php
// Carga datos de demostración: personas con gustos coherentes y semanas de actividad
// (escuchas, swipes, accesos, conversaciones, chats de canciones, retos y afinidades).
//
// Uso:   php BaseDatos/sembrardatos.php [cantidad]      (por defecto 60 personas)
//        php BaseDatos/sembrardatos.php --borrar        (solo quita los datos de demostración)
//
// Se puede ejecutar varias veces: primero borra la demostración anterior.
// Las personas de demostración usan correos @demo.citamatch.cr y la contraseña B7K2M9R4.

if (PHP_SAPI !== 'cli') {
    exit("Este script se ejecuta desde la consola.\n");
}

require_once __DIR__ . '/../Configuracion/configuracion.php';
require_once APP_PATH . '/Modelo/perfilmusicalmodelo.php';
require_once APP_PATH . '/Modelo/perfilcomidamodelo.php';
require_once APP_PATH . '/Modelo/perfildeportemodelo.php';
require_once APP_PATH . '/Modelo/perfiltemamodelo.php';
require_once APP_PATH . '/Modelo/afinidadmodelo.php';

const DOMINIO_DEMO = '@demo.citamatch.cr';
const CONTRA_DEMO = 'B7K2M9R4';
const SEMANAS = 6;

$db = Basedatos::conectar();
$db->exec("SET NAMES utf8mb4");
mt_srand(2026); // mismos datos en cada ejecución

$soloBorrar = in_array('--borrar', $argv, true);
$cantidad = 60;
foreach (array_slice($argv, 1) as $arg) {
    if (ctype_digit($arg)) {
        $cantidad = max(4, min(500, (int) $arg));
    }
}

function paso($texto)
{
    echo "· $texto\n";
}

function azar(array $lista)
{
    return $lista[mt_rand(0, count($lista) - 1)];
}

function algunos(array $lista, $n)
{
    $copia = $lista;
    $res = [];
    while ($copia && count($res) < $n) {
        $i = mt_rand(0, count($copia) - 1);
        $res[] = $copia[$i];
        array_splice($copia, $i, 1);
    }
    return $res;
}

function columna(PDO $db, $sql, array $p = [])
{
    $st = $db->prepare($sql);
    $st->execute($p);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function ejecutar(PDO $db, $sql, array $p = [])
{
    $st = $db->prepare($sql);
    $st->execute($p);
    return $st;
}

function enLista(array $ids)
{
    return implode(',', array_map('intval', $ids)) ?: '0';
}

// Fecha aleatoria en las últimas semanas, en un día y hora típicos de la persona
function momento(array $p, $semanasAtras = SEMANAS)
{
    $dias = mt_rand(0, $semanasAtras * 7 - 1);
    $fecha = new DateTime("-$dias days");
    if (mt_rand(1, 100) <= 70) {
        // Mueve la fecha al día favorito más cercano de esa semana
        $favorito = azar($p['dias']);
        $fecha->modify('monday this week')->modify('+' . ($favorito - 1) . ' days');
        if ($fecha > new DateTime()) {
            $fecha->modify('-7 days');
        }
    }
    $hora = mt_rand(1, 100) <= 75 ? azar($p['horas']) : mt_rand(7, 23);
    $fecha->setTime($hora, mt_rand(0, 59), mt_rand(0, 59));
    return $fecha;
}

$diasCortos = [1 => 'Lun', 2 => 'Mar', 3 => 'Mie', 4 => 'Jue', 5 => 'Vie', 6 => 'Sab', 7 => 'Dom'];

/* ---------------------------------------------------------------- borrar */

function borrarDemo(PDO $db)
{
    $ids = columna($db, "SELECT tbperfilid FROM tbperfil WHERE tbperfilcorreo LIKE ?", ['%' . DOMINIO_DEMO]);
    if (!$ids) {
        return 0;
    }
    $lista = enLista($ids);

    $conversaciones = enLista(columna($db, "SELECT tbconversacionid FROM tbconversacion WHERE tbperfilid1 IN ($lista) OR tbperfilid2 IN ($lista)"));
    $db->exec("DELETE FROM tbmensaje WHERE tbconversacionid IN ($conversaciones)");
    $db->exec("DELETE FROM tbconversacion WHERE tbconversacionid IN ($conversaciones)");

    $retos = enLista(columna($db, "SELECT tbretoid FROM tbreto WHERE tbperfilid IN ($lista)"));
    foreach (['tbretovoto', 'tbretofoto', 'tbretoinvitacion'] as $t) {
        $db->exec("DELETE FROM $t WHERE tbretoid IN ($retos)");
    }
    $db->exec("DELETE FROM tbreto WHERE tbretoid IN ($retos)");

    $semanalesRep = enLista(columna($db, "SELECT tbreproduccionsemanalid FROM tbreproduccion WHERE tbperfilid IN ($lista)"));
    $semanalesAcc = enLista(columna($db, "SELECT tbperfilaccesosemanalid FROM tbperfilacceso WHERE tbperfilid IN ($lista)"));
    $ubicaciones = enLista(columna($db, "SELECT tbubicacionid FROM tbperfil WHERE tbperfilid IN ($lista)"));

    // Toda tabla con una columna de perfil
    $tablas = $db->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('tbperfilid', 'tbperfilidemisor')
          AND TABLE_NAME NOT IN ('tbperfil', 'tbconversacion')")->fetchAll(PDO::FETCH_NUM);
    foreach ($tablas as [$tabla, $col]) {
        $db->exec("DELETE FROM `$tabla` WHERE `$col` IN ($lista)");
    }

    $db->exec("DELETE FROM tbreproduccionsemanal WHERE tbreproduccionsemanalid IN ($semanalesRep)");
    $db->exec("DELETE FROM tbperfilaccesosemanal WHERE tbperfilaccesosemanalid IN ($semanalesAcc)");
    $db->exec("DELETE FROM tbperfil WHERE tbperfilid IN ($lista)");
    $db->exec("DELETE FROM tbubicacion WHERE tbubicacionid IN ($ubicaciones)
               AND tbubicacionid NOT IN (SELECT tbubicacionid FROM tbperfil)");

    // Afinidades que se quedaron con menos de dos personas, y grupos sin miembros
    $solas = enLista(columna($db, "SELECT tbafinidadid FROM tbafinidadmiembro GROUP BY tbafinidadid HAVING COUNT(*) < 2"));
    $db->exec("DELETE FROM tbgrupomiembro WHERE tbgrupoid IN (SELECT tbgrupoid FROM tbgrupo WHERE tbafinidadid IN ($solas))");
    $db->exec("DELETE FROM tbafinidadmiembro WHERE tbafinidadid IN ($solas)");
    $db->exec("DELETE FROM tbgrupomensaje WHERE tbgrupoid NOT IN (SELECT DISTINCT tbgrupoid FROM tbgrupomiembro)");
    $db->exec("DELETE FROM tbgrupo WHERE tbgrupoid NOT IN (SELECT DISTINCT tbgrupoid FROM tbgrupomiembro)");
    $db->exec("DELETE FROM tbafinidad WHERE tbafinidadid NOT IN (SELECT DISTINCT tbafinidadid FROM tbafinidadmiembro)");

    return count($ids);
}

$borradas = borrarDemo($db);
paso("Demostración anterior quitada ($borradas personas).");
if ($soloBorrar) {
    exit("Listo.\n");
}

/* ---------------------------------------------------------------- catálogos */

$generos = $db->query("SELECT tbgeneroid, tbgeneronombre FROM tbgenero WHERE tbgeneroestado = 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$cancionesPorGenero = [];
foreach ($db->query("SELECT tbcancionid, tbgeneroid FROM tbcancion WHERE tbcancionactivo = 1") as $f) {
    $cancionesPorGenero[$f['tbgeneroid']][] = (int) $f['tbcancionid'];
}
$generos = array_intersect_key($generos, $cancionesPorGenero);

$tiposComida = $db->query("SELECT tbtipocomidaid, tbtipocomidanombre FROM tbtipocomida")->fetchAll(PDO::FETCH_KEY_PAIR);
$comidas = $db->query("SELECT tbcomidaid, tbtipocomidaid FROM tbcomida WHERE tbcomidaactivo = 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$tiposDeporte = $db->query("SELECT tbtipodeporteid, tbtipodeportenombre FROM tbtipodeporte")->fetchAll(PDO::FETCH_KEY_PAIR);
$deportes = $db->query("SELECT tbdeporteid, tbtipodeporteid FROM tbdeporte WHERE tbdeporteactivo = 1")->fetchAll(PDO::FETCH_KEY_PAIR);
$tiposComida = array_intersect_key($tiposComida, array_flip($comidas));
$tiposDeporte = array_intersect_key($tiposDeporte, array_flip($deportes));

$distritos = $db->query("SELECT d.tbdistritoid, d.tbdistritonombre, c.tbcantonid, c.tbcantonnombre, p.tbprovinciaid, p.tbprovincianombre
    FROM tbdistrito d JOIN tbcanton c ON c.tbcantonid = d.tbcantonid JOIN tbprovincia p ON p.tbprovinciaid = c.tbprovinciaid")->fetchAll();
// Centro aproximado de cada provincia (la ubicación exacta se dispersa alrededor)
$centros = [1 => [9.93, -84.08], 2 => [10.02, -84.21], 3 => [9.86, -83.92], 4 => [10.00, -84.12],
            5 => [10.63, -85.44], 6 => [9.98, -84.83], 7 => [9.99, -83.03]];

/* ---------------------------------------------------------------- personas */

$nombres = ['valeria', 'andres', 'camila', 'diego', 'sofia', 'mateo', 'isabella', 'sebastian', 'mariana', 'daniel',
    'gabriela', 'jose', 'fernanda', 'luis', 'natalia', 'carlos', 'paula', 'javier', 'daniela', 'esteban',
    'melissa', 'ricardo', 'adriana', 'pablo', 'laura', 'kevin', 'monica', 'alejandro', 'tatiana', 'fabian',
    'priscilla', 'mauricio', 'andrea', 'jorge', 'carolina', 'emmanuel', 'lucia', 'ignacio', 'vanessa', 'rodrigo',
    'karla', 'felipe', 'stephanie', 'manuel', 'raquel', 'oscar', 'jimena', 'hector', 'silvia', 'bryan'];
$apellidos = ['mora', 'solis', 'vargas', 'rojas', 'jimenez', 'castro', 'araya', 'chaves', 'salazar', 'alvarado',
    'quesada', 'campos', 'mendez', 'calderon', 'brenes', 'segura', 'zuniga', 'arias', 'porras', 'umana'];
$formatos = ['%s_%s', '%s.%s', '%s%s', '%s_%s%d'];

$insPerfil = $db->prepare("INSERT INTO tbperfil (tbubicacionid, tbperfilnombre, tbperfilcontra, tbperfilcorreo, tbperfilcambiocontra, tbperfilrol, tbperfilactivo)
                           VALUES (?, ?, ?, ?, 1, 'cliente', 1)"); // 1 = ya tiene contraseña definitiva
$insUbic = $db->prepare("INSERT INTO tbubicacion (tbubicacionprovincia, tbubicacioncanton, tbubicaciondistrito, tbubicacionlatitud, tbubicacionlongitud) VALUES (?, ?, ?, ?, ?)");

$personas = [];
$usados = array_flip(array_map('strtolower', columna($db, "SELECT tbperfilnombre FROM tbperfil")));
while (count($personas) < $cantidad) {
    $usuario = sprintf(azar($formatos), azar($nombres), azar($apellidos), mt_rand(1, 99));
    if (isset($usados[$usuario])) {
        continue;
    }
    $usados[$usuario] = true;

    $d = azar($distritos);
    [$lat, $lng] = $centros[$d['tbprovinciaid']] ?? [9.93, -84.08];
    $lat += mt_rand(-900, 900) / 10000;
    $lng += mt_rand(-900, 900) / 10000;
    $insUbic->execute([$d['tbprovinciaid'], $d['tbcantonid'], $d['tbdistritoid'], $lat, $lng]);
    $ubicacionId = (int) $db->lastInsertId();

    $insPerfil->execute([$ubicacionId, $usuario, CONTRA_DEMO, $usuario . DOMINIO_DEMO]);
    $id = (int) $db->lastInsertId();

    // Cada persona tiene un "estilo": momentos del día en que suele usar la app y gustos marcados
    $estilo = azar([[7, 8, 12, 13], [12, 13, 17, 18], [18, 19, 20, 21], [20, 21, 22, 23]]);
    $personas[$id] = [
        'id' => $id,
        'usuario' => $usuario,
        'distrito' => $d, 'lat' => $lat, 'lng' => $lng,
        'horas' => $estilo,
        'dias' => algunos([1, 2, 3, 4, 5, 6, 7], mt_rand(2, 4)),
        'generos' => algunos(array_keys($generos), mt_rand(2, 3)),
        'comida' => algunos(array_keys($tiposComida), mt_rand(2, 3)),
        'deporte' => algunos(array_keys($tiposDeporte), mt_rand(1, 3)),
    ];
}
paso(count($personas) . " personas creadas (contraseña de todas: " . CONTRA_DEMO . ").");

/* ---------------------------------------------------------------- ubicación y accesos */

$insHist = $db->prepare("INSERT INTO tbperfilubicacion (tbperfilid, tbperfilubicaciondata) VALUES (?, ?)");
$insAccSem = $db->prepare("INSERT INTO tbperfilaccesosemanal (tbperfilaccesosemanaldata) VALUES (?)");
$insAcc = $db->prepare("INSERT INTO tbperfilacceso (tbperfilid, tbperfilaccesosemanalid, tbperfilaccesofechacreacion, tbperfilaccesofechaultima) VALUES (?, ?, ?, ?)");

foreach ($personas as $p) {
    $f = momento($p, 2);
    $d = $p['distrito'];
    $insHist->execute([$p['id'], implode('-', [$d['tbprovincianombre'], $d['tbcantonnombre'], $d['tbdistritonombre'],
        sprintf('%.8f', $p['lat']), sprintf('%.8f', $p['lng']), $f->format('Y-m-d'), $f->format('H:i:s'), 'AUTOMATICA'])]);

    $accesos = [];
    for ($i = 0, $n = mt_rand(10, 30); $i < $n; $i++) {
        $accesos[] = momento($p);
    }
    usort($accesos, fn($a, $b) => $a <=> $b);
    $lineas = array_map(fn($m) => (int) $m->format('W') . '|' . $diasCortos[(int) $m->format('N')] . '|' . $m->format('Y-m-d H:i:s'), $accesos);
    $insAccSem->execute([implode("\n", $lineas)]);
    $insAcc->execute([$p['id'], (int) $db->lastInsertId(), $accesos[0]->format('Y-m-d H:i:s'), end($accesos)->format('Y-m-d H:i:s')]);
}
paso("Ubicaciones y accesos registrados.");

/* ---------------------------------------------------------------- escuchas */

$insRepSem = $db->prepare("INSERT INTO tbreproduccionsemanal (tbreproduccionsemanaldata) VALUES (?)");
$insRep = $db->prepare("INSERT INTO tbreproduccion (tbperfilid, tbcancionid, tbreproduccionsemanalid, tbreproducciontiempo) VALUES (?, ?, ?, ?)");
$totalEscuchas = 0;
$escuchasPorCancion = [];

foreach ($personas as $p) {
    $canciones = [];
    foreach ($p['generos'] as $g) {
        foreach (algunos($cancionesPorGenero[$g], mt_rand(4, 7)) as $c) {
            $canciones[$c] = true;
        }
    }
    // Algo de variedad fuera de sus géneros favoritos
    foreach (algunos(array_keys($generos), 2) as $g) {
        $canciones[azar($cancionesPorGenero[$g])] = true;
    }

    foreach (array_keys($canciones) as $cancionId) {
        $veces = mt_rand(1, 6);
        $momentos = [];
        for ($i = 0; $i < $veces; $i++) {
            $momentos[] = momento($p);
        }
        usort($momentos, fn($a, $b) => $a <=> $b);
        $tiempo = 0;
        $lineas = [];
        foreach ($momentos as $m) {
            $segundos = mt_rand(25, 240);
            $tiempo += max(0, $segundos - 5); // los primeros 5 s no cuentan, igual que en la app
            $lineas[] = (int) $m->format('W') . '|' . $diasCortos[(int) $m->format('N')] . '|' . $m->format('Y-m-d H:i:s') . '|' . $segundos;
        }
        $insRepSem->execute([implode("\n", $lineas)]);
        $insRep->execute([$p['id'], $cancionId, (int) $db->lastInsertId(), $tiempo]);
        $totalEscuchas += $veces;
        $escuchasPorCancion[$cancionId][] = $p['id'];
    }
}
paso("$totalEscuchas escuchas de canciones.");

/* ---------------------------------------------------------------- swipes */

function sembrarSwipes(PDO $db, array $personas, array $items, $clave, $tabla, $colItem)
{
    $ins = $db->prepare("INSERT IGNORE INTO $tabla (tbperfilid, $colItem, {$tabla}like, {$tabla}fecha) VALUES (?, ?, ?, ?)");
    $total = 0;
    foreach ($personas as $p) {
        foreach (algunos(array_keys($items), mt_rand(22, min(45, count($items)))) as $itemId) {
            $favorito = in_array($items[$itemId], $p[$clave]);
            $like = mt_rand(1, 100) <= ($favorito ? 88 : 18) ? 1 : 0;
            $ins->execute([$p['id'], $itemId, $like, momento($p)->format('Y-m-d H:i:s')]);
            $total++;
        }
    }
    return $total;
}

paso(sembrarSwipes($db, $personas, $comidas, 'comida', 'tbcomidaswipe', 'tbcomidaid') . " swipes de comida.");
paso(sembrarSwipes($db, $personas, $deportes, 'deporte', 'tbdeporteswipe', 'tbdeporteid') . " swipes de deporte.");

/* ---------------------------------------------------------------- conversaciones */

$fraseComida = [
    'Mexicana' => 'un restaurante mexicano', 'Italiana' => 'pasta italiana', 'Japonesa' => 'sushi',
    'China' => 'comida china', 'Tailandesa' => 'comida tailandesa', 'India' => 'comida india',
    'Mediterránea' => 'comida mediterránea', 'Vegana' => 'un plato de lentejas', 'Postres' => 'un helado',
    'Comida rápida' => 'una hamburguesa', 'Mariscos' => 'mariscos', 'Parrilla' => 'un asado',
    'Pizza' => 'pizza', 'Café y brunch' => 'un brunch', 'Saludable' => 'algo saludable', 'Costarricense' => 'un casado'
];
$fraseDeporte = [
    'Fútbol' => 'jugar fútbol', 'Baloncesto' => 'jugar baloncesto', 'Yoga' => 'hacer yoga', 'Ciclismo' => 'andar en bici',
    'Running' => 'salir a correr', 'Artes marciales' => 'practicar artes marciales', 'Natación' => 'nadar en la piscina',
    'Crossfit' => 'hacer crossfit', 'Senderismo' => 'hacer senderismo', 'Tenis' => 'jugar tenis', 'Voleibol' => 'jugar voleibol',
    'Entrenamiento de fuerza' => 'hacer entrenamiento de fuerza', 'Baile' => 'ir a clases de baile',
    'Skateboarding' => 'andar en skate', 'Surf' => 'surfear olas', 'Escalada' => 'hacer escalada'
];
$fraseGenero = ['Clásica' => 'música clásica', 'Electrónica' => 'música electrónica'];

$plantillas = [
    'genero' => ['Últimamente escucho %s todo el día', '¿Qué artistas de %s me recomiendas?', 'Te paso una playlist de %s buenísima',
                 'Vi en tu perfil que también te gusta %s', 'Para manejar no hay nada como %s'],
    'comida' => ['Se me antoja %s este finde, ¿te apuntas?', '¿Conoces un buen lugar para %s?', 'Ayer fui por %s y estuvo buenísimo',
                 'Mi plan ideal de domingo: %s y una buena película'],
    'deporte' => ['¿Te animas a %s el sábado?', 'Me encanta %s, ¿y a ti?', 'Esta semana quiero %s al menos dos veces',
                  'Desde que empecé a %s duermo muchísimo mejor'],
];
$saludos = ['Hola, ¿cómo estás?', '¡Hola! Vi que tenemos varios gustos en común', 'Hola, me salió tu perfil en sugeridas', 'Hey, ¿qué tal tu semana?'];
$respuestas = ['¡Sí, totalmente!', 'Jaja me pasa igual', 'Suena muy bien, ¿cuándo?', 'No lo había probado, me lo apunto',
    '¿En serio? Cuéntame más', 'Todo bien por aquí, ¿y tú?', 'Me parece un buen plan', 'Claro, avísame y coordinamos',
    'Qué buena recomendación, gracias', 'Jaja sí, es mi favorito'];

function nombreTema($cat, $id)
{
    global $generos, $tiposComida, $tiposDeporte, $fraseComida, $fraseDeporte, $fraseGenero;
    if ($cat === 'genero') {
        return $fraseGenero[$generos[$id]] ?? mb_strtolower($generos[$id]);
    }
    if ($cat === 'comida') {
        return $fraseComida[$tiposComida[$id]] ?? mb_strtolower($tiposComida[$id]);
    }
    return $fraseDeporte[$tiposDeporte[$id]] ?? mb_strtolower($tiposDeporte[$id]);
}

// Una frase sobre un gusto que ambas personas comparten (o uno propio si no comparten ninguno)
function fraseSobreGusto(array $a, array $b)
{
    global $plantillas;
    $opciones = [];
    foreach (['genero' => 'generos', 'comida' => 'comida', 'deporte' => 'deporte'] as $cat => $campo) {
        foreach (array_intersect($a[$campo], $b[$campo]) as $id) {
            $opciones[] = [$cat, $id];
        }
    }
    if (!$opciones) {
        $opciones[] = ['genero', azar($a['generos'])];
    }
    [$cat, $id] = azar($opciones);
    return sprintf(azar($plantillas[$cat]), nombreTema($cat, $id));
}

function gustosEnComun(array $a, array $b)
{
    return count(array_intersect($a['generos'], $b['generos'])) * 2
        + count(array_intersect($a['comida'], $b['comida']))
        + count(array_intersect($a['deporte'], $b['deporte']));
}

$cliente = $db->query("SELECT tbperfilid FROM tbperfil WHERE tbperfilnombre = 'cliente' AND tbperfilrol = 'cliente'")->fetchColumn();
if ($cliente) {
    // El usuario de ejemplo también conversa, con los gustos que ya tiene registrados
    $personaCliente = ['id' => (int) $cliente, 'generos' => [], 'comida' => [], 'deporte' => []];
    foreach (['musica' => 'generos', 'comida' => 'comida', 'deporte' => 'deporte'] as $tipo => $campo) {
        $prefs = (new PerfiladoAlmacen($tipo))->obtener($cliente)['preferencias'] ?? [];
        $catalogo = $campo === 'generos' ? $generos : ($campo === 'comida' ? $tiposComida : $tiposDeporte);
        $personaCliente[$campo] = array_values(array_filter(array_map(fn($n) => array_search($n, $catalogo), array_keys($prefs))));
    }
    if (!$personaCliente['generos']) {
        $personaCliente['generos'] = [array_key_first($generos)];
    }
}

$insConv = $db->prepare("INSERT INTO tbconversacion (tbperfilid1, tbperfilid2, tbconversacionfechacreacion) VALUES (?, ?, ?)");
$insMsj = $db->prepare("INSERT INTO tbmensaje (tbconversacionid, tbperfilidemisor, tbmensajetexto, tbmensajefechahora, tbmensajeleido) VALUES (?, ?, ?, ?, ?)");
$temas = new PerfilTemaModelo();
$parejas = [];
$totalMensajes = 0;

function conversar(array $a, array $b, $leidoHasta = 1.0)
{
    global $db, $insConv, $insMsj, $temas, $saludos, $respuestas, $parejas, $totalMensajes;
    $clave = min($a['id'], $b['id']) . '-' . max($a['id'], $b['id']);
    if (isset($parejas[$clave])) {
        return;
    }
    $parejas[$clave] = true;

    $inicio = new DateTime('-' . mt_rand(1, 20) . ' days');
    $inicio->setTime(mt_rand(8, 21), mt_rand(0, 59));
    // Siempre el id menor primero: así la app reconoce que ya existe un chat entre ambas personas
    $insConv->execute([min($a['id'], $b['id']), max($a['id'], $b['id']), $inicio->format('Y-m-d H:i:s')]);
    $conv = (int) $db->lastInsertId();

    $cantidad = mt_rand(4, 12);
    $hora = clone $inicio;
    for ($i = 0; $i < $cantidad; $i++) {
        $emisor = $i % 2 === 0 ? $a : $b;
        $otro = $i % 2 === 0 ? $b : $a;
        if ($i === 0) {
            $texto = azar($saludos);
        } elseif ($i % 3 === 1 || mt_rand(1, 100) <= 30) {
            $texto = fraseSobreGusto($emisor, $otro);
        } else {
            $texto = azar($respuestas);
        }
        $hora->modify('+' . (mt_rand(1, 100) <= 80 ? mt_rand(1, 25) . ' minutes' : mt_rand(3, 30) . ' hours'));
        if ($hora > new DateTime()) {
            $hora = new DateTime('-' . ($cantidad - $i) . ' minutes');
        }
        $leido = $i < $cantidad * $leidoHasta ? 1 : 0;
        $insMsj->execute([$conv, $emisor['id'], $texto, $hora->format('Y-m-d H:i:s'), $leido]);
        $totalMensajes++;
        // Igual que al enviar desde la app: el analizador detecta de qué temas habla cada persona
        $temas->registrarDesdeMensaje($emisor['id'], false, null, $texto, 'chat');
    }
}

$lista = array_values($personas);
foreach ($lista as $a) {
    $candidatas = array_filter($lista, fn($b) => $b['id'] !== $a['id']);
    usort($candidatas, fn($x, $y) => gustosEnComun($a, $y) <=> gustosEnComun($a, $x));
    foreach (algunos(array_slice($candidatas, 0, 8), mt_rand(1, 3)) as $b) {
        conversar($a, $b, mt_rand(1, 100) <= 70 ? 1.0 : 0.6);
    }
}
if (!empty($personaCliente)) {
    usort($lista, fn($x, $y) => gustosEnComun($personaCliente, $y) <=> gustosEnComun($personaCliente, $x));
    foreach (array_slice($lista, 0, 5) as $i => $b) {
        // Que las demás personas escriban primero, con algunos mensajes sin leer
        conversar($b, $personaCliente, $i < 2 ? 0.7 : 1.0);
    }
}
paso(count($parejas) . " conversaciones con $totalMensajes mensajes.");

/* ---------------------------------------------------------------- chats de canciones */

$frasesCancion = ['Qué temazo', 'Esta canción me trae muchos recuerdos', 'La tengo en repetición desde ayer', '¿Alguien más la escucha todos los días?',
    'El coro es lo mejor', 'Perfecta para empezar la mañana', 'No me canso de escucharla', 'Esta la pusieron en mi graduación'];
$insCc = $db->prepare("INSERT INTO tbcancionchat (tbcancionid, tbperfilid, tbcancionchattexto, tbcancionchatfechahora) VALUES (?, ?, ?, ?)");
uasort($escuchasPorCancion, fn($a, $b) => count($b) <=> count($a));
$totalCc = 0;
foreach (array_slice($escuchasPorCancion, 0, 20, true) as $cancionId => $oyentes) {
    foreach (algunos(array_unique($oyentes), mt_rand(2, 6)) as $perfilId) {
        $insCc->execute([$cancionId, $perfilId, azar($frasesCancion), momento($personas[$perfilId], 2)->format('Y-m-d H:i:s')]);
        $totalCc++;
    }
}
paso("$totalCc mensajes en chats de canciones.");

/* ---------------------------------------------------------------- retos de foto */

$retos = [
    ['Atardeceres de Costa Rica', 'Comparte el mejor atardecer que hayas fotografiado. Vale playa, montaña o ciudad.'],
    ['Mi comida favorita', 'Una foto del plato que pedirías en una primera cita.'],
    ['Deporte en movimiento', 'Captura un momento de acción mientras practicas tu deporte favorito.'],
];
$insReto = $db->prepare("INSERT INTO tbreto (tbperfilid, tbretotematica, tbretodescripcion, tbretofechainicioparticipacion, tbretofechafinparticipacion,
    tbretofechainiciovotacion, tbretofechafinvotacion, tbretofechacreacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$insInv = $db->prepare("INSERT INTO tbretoinvitacion (tbretoid, tbperfilid, tbretoinvitacionfecha, tbretoinvitacionleida) VALUES (?, ?, ?, ?)");
foreach ($retos as $i => [$tema, $descripcion]) {
    $creadora = azar($lista);
    $inicio = new DateTime('-' . (2 + $i) . ' days');
    $finPart = (clone $inicio)->modify('+' . (7 + $i * 2) . ' days');
    $finVoto = (clone $finPart)->modify('+4 days');
    $insReto->execute([$creadora['id'], $tema, $descripcion, $inicio->format('Y-m-d 08:00:00'), $finPart->format('Y-m-d 23:59:00'),
        $finPart->format('Y-m-d 23:59:00'), $finVoto->format('Y-m-d 23:59:00'), $inicio->format('Y-m-d 08:00:00')]);
    $retoId = (int) $db->lastInsertId();
    $invitadas = array_column(algunos($lista, 12), 'id');
    if ($cliente) {
        $invitadas[] = (int) $cliente;
    }
    foreach (array_unique($invitadas) as $perfilId) {
        if ($perfilId !== $creadora['id']) {
            $insInv->execute([$retoId, $perfilId, $inicio->format('Y-m-d 08:05:00'), mt_rand(0, 1)]);
        }
    }
}
paso(count($retos) . " retos de foto abiertos, con invitaciones.");

/* ---------------------------------------------------------------- gustos calculados */

$modelos = ['música' => new PerfilMusicalModelo(), 'comida' => new PerfilComidaModelo(), 'deporte' => new PerfilDeporteModelo()];
$conGustos = array_fill_keys(array_keys($modelos), 0);
foreach ($personas as $p) {
    foreach ($modelos as $nombre => $modelo) {
        try {
            if (!empty($modelo->generarPerfilado($p['id'])['exito'])) {
                $conGustos[$nombre]++;
            }
        } catch (\Throwable $e) {
            echo "  aviso: no se pudo calcular $nombre de {$p['usuario']}: {$e->getMessage()}\n";
        }
    }
}
paso("Gustos calculados: " . implode(', ', array_map(fn($k, $v) => "$v con $k", array_keys($conGustos), $conGustos)) . ".");

/* ---------------------------------------------------------------- afinidades y grupos */

$afinidad = new AfinidadModelo();
$afinidad->generar();
$propuestas = $db->query("SELECT m.tbafinidadid, m.tbperfilid FROM tbafinidadmiembro m
    WHERE m.tbafinidadmiembroestado = 'pendiente' AND m.tbperfilid IN (" . enLista(array_keys($personas)) . ")")->fetchAll();
$aceptadas = 0;
foreach ($propuestas as $prop) {
    if (mt_rand(1, 100) <= 55) {
        $afinidad->aceptar($prop['tbafinidadid'], $prop['tbperfilid']);
        $aceptadas++;
    }
}

$grupos = $db->query("SELECT g.tbgrupoid, a.tbafinidadtema, a.tbafinidadcategoria FROM tbgrupo g
    JOIN tbafinidad a ON a.tbafinidadid = g.tbafinidadid")->fetchAll();
$insGm = $db->prepare("INSERT INTO tbgrupomensaje (tbgrupoid, tbperfilidemisor, tbgrupomensajetexto, tbgrupomensajefechahora) VALUES (?, ?, ?, ?)");
$frasesGrupo = ['¡Hola a todos! Qué bueno encontrar gente que le guste %s', '¿Alguien se apunta a un plan de %s este finde?',
    'Les comparto algo de %s que encontré', 'Propongo que nos veamos para hablar de %s'];
$totalGm = 0;
foreach ($grupos as $g) {
    $miembros = columna($db, "SELECT tbperfilid FROM tbgrupomiembro WHERE tbgrupoid = ?", [$g['tbgrupoid']]);
    $hora = new DateTime('-' . mt_rand(1, 6) . ' days');
    for ($i = 0, $n = mt_rand(3, 8); $i < $n; $i++) {
        $hora->modify('+' . mt_rand(5, 300) . ' minutes');
        $texto = $i % 2 === 0 ? sprintf(azar($frasesGrupo), mb_strtolower($g['tbafinidadtema'])) : azar($respuestas);
        $insGm->execute([$g['tbgrupoid'], azar($miembros), $texto, min($hora, new DateTime())->format('Y-m-d H:i:s')]);
        $totalGm++;
    }
}
paso(count($propuestas) . " propuestas de afinidad ($aceptadas aceptadas), " . count($grupos) . " grupos con $totalGm mensajes.");

echo "\nListo. Entra con cualquiera de estos usuarios (contraseña " . CONTRA_DEMO . "):\n";
foreach (array_slice($personas, 0, 5) as $p) {
    echo "  - {$p['usuario']}\n";
}
