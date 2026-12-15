<?php

require_once __DIR__ . '/../Configuracion/configuracion.php';

$vista = $_GET['vista'] ?? 'login';

// Cerrar sesión
if ($vista === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $parametros['path'],
                'domain' => $parametros['domain'],
                'secure' => $parametros['secure'],
                'httponly' => $parametros['httponly'],
                'samesite' => $parametros['samesite'] ?? 'Lax'
            ]
        );
    }
    session_destroy();
    header('Location: index.php?vista=login');
    exit;
}

// Vistas públicas, no requieren sesión
$vistasPublicas = ['login', 'registro', 'ayudapublica'];

// Vistas exclusivas de admin
$vistasAdmin = ['perfiles', 'perfilaccesos', 'perfilreproducciones', 'canciones', 'generos', 'perfilado', 'eventos', 'analisisdiscurso', 'comidas', 'deportes'];

// Vistas exclusivas de cliente
$vistasCliente = ['cliente', 'musica', 'perfil', 'miperfil', 'cambiarContra', 'descubrircomida', 'descubrirdeporte', 'chat', 'comunidades', 'notificaciones', 'grupos', 'fotografia', 'ayuda'];

if (!in_array($vista, $vistasPublicas, true)) {

    // Cualquier vista no pública requiere sesión activa
    if (!isset($_SESSION['perfil'])) {
        header('Location: index.php?vista=login');
        exit;
    }

    $rol = $_SESSION['perfil']['tbperfilrol'] ?? 'cliente';

    // Un cliente no puede acceder a vistas de admin
    if (in_array($vista, $vistasAdmin, true) && $rol !== 'admin') {
        header('Location: index.php?vista=cliente');
        exit;
    }

    // Un admin no puede acceder a vistas de cliente
    if (in_array($vista, $vistasCliente, true) && $rol === 'admin') {
        header('Location: index.php?vista=perfiles');
        exit;
    }
}

switch ($vista) {
    case 'registro':
        require_once APP_PATH . '/Vista/Cliente/registro.php';
        break;
    case 'login':
    default:
        require_once APP_PATH . '/Vista/Cliente/login.php';
        break;
    case 'perfiles':
        require_once APP_PATH . '/Vista/Admin/perfiles.php';
        break;
    case 'perfilaccesos':
        require_once APP_PATH . '/Vista/Admin/perfilaccesos.php';
        break;
    case 'perfilreproducciones':
        require_once APP_PATH . '/Vista/Admin/perfilreproducciones.php';
        break;
    case 'perfilubicaciones':
        require_once APP_PATH . '/Vista/Admin/perfilubicaciones.php';
        break;
    case 'perfilado':
        require_once APP_PATH . '/Vista/Admin/perfilado.php';
        break;
    case 'cliente':
        require_once APP_PATH . '/Vista/Cliente/index.php';
        break;
    case 'musica':
        require_once APP_PATH . '/Vista/Cliente/musica.php';
        break;
    case 'perfil':
        require_once APP_PATH . '/Vista/Cliente/perfil.php';
        break;
    case 'cambiarContra':
        require_once APP_PATH . '/Vista/Cliente/cambiarcontra.php';
        break;
    case 'miperfil':
        require_once APP_PATH . '/Vista/Cliente/miperfil.php';
        break;
    case 'descubrircomida':
        require_once APP_PATH . '/Vista/Cliente/descubrircomida.php';
        break;
    case 'descubrirdeporte':
        require_once APP_PATH . '/Vista/Cliente/descubrirdeporte.php';
        break;
    case 'chat':
        require_once APP_PATH . '/Vista/Cliente/chat.php';
        break;
    case 'comunidades':
        require_once APP_PATH . '/Vista/Cliente/comunidades.php';
        break;
    case 'notificaciones':
        require_once APP_PATH . '/Vista/Cliente/notificaciones.php';
        break;
    case 'grupos':
        require_once APP_PATH . '/Vista/Cliente/grupos.php';
        break;
    case 'fotografia':
        require_once APP_PATH . '/Vista/Cliente/fotografia.php';
        break;
    case 'ayuda':
        require_once APP_PATH . '/Vista/Cliente/ayuda.php';
        break;
    case 'ayudapublica':
        require_once APP_PATH . '/Vista/Cliente/ayudapublica.php';
        break;
    case 'canciones':
        require_once APP_PATH . '/Vista/Admin/canciones.php';
        break;
    case 'generos':
        require_once APP_PATH . '/Vista/Admin/generos.php';
        break;
    case 'eventos':
        require_once APP_PATH . '/Vista/Admin/eventos.php';
        break;
    case 'analisisdiscurso':
        require_once APP_PATH . '/Vista/Admin/analisisdiscurso.php';
        break;
    case 'comidas':
        require_once APP_PATH . '/Vista/Admin/comidas.php';
        break;
    case 'deportes':
        require_once APP_PATH . '/Vista/Admin/deportes.php';
        break;
}