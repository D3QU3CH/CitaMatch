<?php

require_once __DIR__ . '/../Modelo/perfilmodelo.php';
require_once __DIR__ . '/../Modelo/ubicacionmodelo.php';
require_once __DIR__ . '/../Modelo/reproduccionmodelo.php';
require_once __DIR__ . '/../Utilidades/enviarcorreo.php';
require_once __DIR__ . '/../Modelo/perfilaccesomodelo.php';
require_once __DIR__ . '/../Modelo/perfilregistrosmodelo.php';
require_once __DIR__ . '/../Modelo/biometriamodelo.php';
require_once __DIR__ . '/../Utilidades/autenticacion.php';
require_once __DIR__ . '/../Utilidades/validacion.php';

header('Content-Type: application/json; charset=utf-8');

$modelo = new PerfilModelo();
$accion = $_REQUEST['accion'] ?? '';

function generarContraTemporal($nombre)
{
    $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nombre));
    $base = substr($base, 0, 4);
    $aleatorio = substr(bin2hex(random_bytes(4)), 0, 6);
    return $base . $aleatorio;
}

function validarContra($contra)
{
    if (strlen($contra) < 8 || strlen($contra) > 16) {
        return "La contraseña debe tener entre 8 y 16 caracteres";
    }
    if (preg_match('/[aeiouAEIOU]/', $contra)) {
        return "La contraseña no puede contener vocales";
    }
    preg_match_all('/[a-zA-Z]/', $contra, $letras);
    if (count($letras[0]) < 4) {
        return "La contraseña debe tener mínimo 4 letras";
    }
    preg_match_all('/[0-9]/', $contra, $numeros);
    if (count($numeros[0]) < 4) {
        return "La contraseña debe tener mínimo 4 números";
    }
    if (preg_match('/(.)\1/', $contra)) {
        return "No puede tener letras o números repetidos consecutivamente";
    }
    return null;
}

switch ($accion) {

    case 'getList':
        exigirRol(['admin']);
        $perfiles = $modelo->getList();
        echo json_encode(["exito" => true, "data" => $perfiles]);
        break;

    case 'getPerfil':
        exigirRol(['admin']);
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(["exito" => false, "mensaje" => "ID no proporcionado"]);
            break;
        }
        $perfil = $modelo->getPerfil($id);
        if ($perfil) {
            $ubicacionModelo = new UbicacionModelo();
            $ubicacion = $ubicacionModelo->getPorId($perfil['tbubicacionid']);
            $perfil['tbubicacionestado'] = $ubicacion ? $ubicacion['tbubicacionestado'] : true;

            echo json_encode(["exito" => true, "data" => $perfil]);
        } else {
            echo json_encode(["exito" => false, "mensaje" => "Perfil no encontrado"]);
        }
        break;

    case 'registrar':
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');

        $error = campoRequerido($nombre, 'nombre') ?? campoRequerido($correo, 'correo')
            ?? campoLongitud($nombre, 'nombre', 60) ?? campoLongitud($correo, 'correo', 100);
        if ($error) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => $error]);
            break;
        }

        if (!correoValido($correo)) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => "Correo inválido"]);
            break;
        }

        if ($modelo->existeNombre($nombre)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El nombre ya está en uso"]);
            break;
        }

        if ($modelo->existeCorreo($correo)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El correo ya está registrado"]);
            break;
        }

        $ubicacionModelo = new UbicacionModelo();
        $ubicacionId = $ubicacionModelo->insert(null, null, null, null, null);

        if (!$ubicacionId) {
            echo json_encode(["exito" => false, "mensaje" => "Error al crear la ubicación"]);
            break;
        }

        $contraTemporal = generarContraTemporal($nombre);
        $perfil = new Perfil(null, $nombre, $contraTemporal, $correo, 0, $ubicacionId, 'cliente', true);

        try {
            $id = $modelo->insert($perfil);

            if ($id) {
                $accesoModelo = new PerfilAccesoModelo();
                $accesoModelo->crearRegistroAcceso($id);

                $registrosModelo = new PerfilRegistrosModelo();
                $registrosModelo->crearRegistro($id, $contraTemporal, $correo, $nombre);

                $correoEnviado = enviarContrasenaTemporal($correo, $nombre, $contraTemporal);

                echo json_encode([
                    "exito" => true,
                    "mensaje" => $correoEnviado
                        ? "Registro exitoso. Revisa tu correo para ver tu contraseña temporal."
                        : "Registro exitoso, pero hubo un problema al enviar el correo.",
                    "id" => $id,
                    "tokenBiometria" => substr(hash('sha256', $id . $contraTemporal), 0, 32)
                ]);
            } else {
                echo json_encode(["exito" => false, "mensaje" => "Error al registrar"]);
            }
        } catch (PDOException $e) {
            error_log('perfilcontrolador registrar: ' . $e->getMessage());
            echo json_encode(["exito" => false, "tipo" => "servidor", "mensaje" => "No se pudo completar el registro. Intente nuevamente."]);
        }

        break;

    case 'insert':
        exigirRol(['admin']);
        $nombre = trim($_POST['nombre'] ?? '');
        $contra = trim($_POST['contra'] ?? '');
        $correo = trim($_POST['correo'] ?? '');

        $error = campoRequerido($nombre, 'nombre') ?? campoRequerido($contra, 'contraseña')
            ?? campoRequerido($correo, 'correo')
            ?? campoLongitud($nombre, 'nombre', 60) ?? campoLongitud($correo, 'correo', 100);
        if ($error) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => $error]);
            break;
        }

        if (!correoValido($correo)) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => "Correo inválido"]);
            break;
        }

        $errorContra = validarContra($contra);
        if ($errorContra) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => $errorContra]);
            break;
        }

        if ($modelo->existeNombre($nombre)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El nombre ya está en uso"]);
            break;
        }

        if ($modelo->existeCorreo($correo)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El correo ya está registrado"]);
            break;
        }

        $ubicacionModelo = new UbicacionModelo();
        $ubicacionId = $ubicacionModelo->insert(null, null, null, null, null);

        if (!$ubicacionId) {
            echo json_encode(["exito" => false, "mensaje" => "Error al crear la ubicación"]);
            break;
        }

        $perfil = new Perfil(null, $nombre, $contra, $correo, 0, $ubicacionId, 'cliente', true);

        try {
            $id = $modelo->insert($perfil);

            if ($id) {
                $accesoModelo = new PerfilAccesoModelo();
                $accesoModelo->crearRegistroAcceso($id);

                $registrosModelo = new PerfilRegistrosModelo();
                $registrosModelo->crearRegistro($id, $contra, $correo, $nombre);

                echo json_encode(["exito" => true, "mensaje" => "Perfil creado correctamente", "id" => $id]);
            } else {
                echo json_encode(["exito" => false, "mensaje" => "Error al crear el perfil"]);
            }
        } catch (PDOException $e) {
            error_log('perfilcontrolador insert: ' . $e->getMessage());
            echo json_encode(["exito" => false, "tipo" => "servidor", "mensaje" => "No se pudo crear el perfil. Intente nuevamente."]);
        }

        break;

    case 'update':
        exigirRol(['admin']);
        $id = $_POST['id'] ?? null;
        $nombre = trim($_POST['nombre'] ?? '');
        $contra = trim($_POST['contra'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $ubicacionEstado = $_POST['ubicacionEstado'] ?? null;

        if (!$id) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => "ID no proporcionado"]);
            break;
        }

        $error = campoRequerido($nombre, 'nombre') ?? campoRequerido($contra, 'contraseña')
            ?? campoRequerido($correo, 'correo')
            ?? campoLongitud($nombre, 'nombre', 60) ?? campoLongitud($correo, 'correo', 100);
        if ($error) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => $error]);
            break;
        }

        if (!correoValido($correo)) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => "Correo inválido"]);
            break;
        }

        $perfilActual = $modelo->getPerfil($id);
        if (!$perfilActual) {
            echo json_encode(["exito" => false, "mensaje" => "Perfil no encontrado"]);
            break;
        }

        if ($modelo->existeNombre($nombre, $id)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El nombre ya está en uso por otro perfil"]);
            break;
        }

        if ($modelo->existeCorreo($correo, $id)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El correo ya está registrado por otro perfil"]);
            break;
        }

        $perfil = new Perfil(
            $id,
            $nombre,
            $contra,
            $correo,
            $perfilActual['tbperfilcambiocontra'],
            $perfilActual['tbubicacionid'],
            $perfilActual['tbperfilrol'],
            $perfilActual['tbperfilactivo']
        );

        $actualizado = $modelo->update($perfil);

        if ($actualizado && $ubicacionEstado !== null) {
            $ubicacionModelo = new UbicacionModelo();
            $ubicacionModelo->setEstado($perfilActual['tbubicacionid'], (bool)$ubicacionEstado);
        }

        if ($actualizado) {
            $registrosModelo = new PerfilRegistrosModelo();
            if ($perfilActual['tbperfilnombre'] !== $nombre) {
                $registrosModelo->registrarCambio($id, 'nombre', $nombre);
            }
            if ($perfilActual['tbperfilcontra'] !== $contra) {
                $registrosModelo->registrarCambio($id, 'contra', $contra);
            }
            if ($perfilActual['tbperfilcorreo'] !== $correo) {
                $registrosModelo->registrarCambio($id, 'correo', $correo);
            }

            echo json_encode(["exito" => true, "mensaje" => "Perfil actualizado correctamente"]);
        } else {
            echo json_encode(["exito" => false, "mensaje" => "Error al actualizar el perfil"]);
        }

        break;

    case 'login':
        $nombre = trim($_POST['nombre'] ?? '');
        $contra = trim($_POST['contra'] ?? '');

        if ($nombre === '' || $contra === '') {
            echo json_encode(["exito" => false, "mensaje" => "Nombre y contraseña son obligatorios"]);
            break;
        }

        $perfil = $modelo->login($nombre, $contra);

        if ($perfil) {

            if (!$perfil['tbperfilactivo']) {
                echo json_encode(["exito" => false, "mensaje" => "Su cuenta está inactiva. Contacte al administrador."]);
                break;
            }

            session_regenerate_id(true);
            $_SESSION['perfil'] = $perfil;

            $accesoModelo = new PerfilAccesoModelo();
            $accesoModelo->registrarAcceso($perfil['tbperfilid']);

            if ($perfil['tbperfilcambiocontra'] == 0) {
                echo json_encode([
                    "exito" => true,
                    "cambiarContra" => true,
                    "mensaje" => "Debe cambiar su contraseña temporal"
                ]);
            } else {
                echo json_encode([
                    "exito" => true,
                    "cambiarContra" => false,
                    "mensaje" => "Login exitoso"
                ]);
            }
        } else {
            echo json_encode(["exito" => false, "mensaje" => "Nombre o contraseña incorrectos"]);
        }

        break;

    case 'guardarBiometria':
        if (!isset($_SESSION['perfil'])) {
            echo json_encode(["exito" => false, "mensaje" => "Sesión no encontrada"]);
            break;
        }

        $datos = json_decode(file_get_contents('php://input'), true);
        $imagen = $datos['imagen'] ?? null;

        if (!is_string($imagen)) {
            echo json_encode(["exito" => false, "mensaje" => "Foto del rostro no proporcionada"]);
            break;
        }

        $biometriaModelo = new BiometriaModelo();

        if (!$biometriaModelo->disponible()) {
            echo json_encode(["exito" => false, "mensaje" => "El reconocimiento facial no está configurado en el servidor (falta FACEPP_API_KEY en .env)."]);
            break;
        }

        $imagen = $biometriaModelo->validarImagen($imagen);

        if ($imagen === null) {
            echo json_encode(["exito" => false, "mensaje" => "La foto del rostro no es válida"]);
            break;
        }

        $id = (int) $_SESSION['perfil']['tbperfilid'];

        if ($biometriaModelo->guardarRostroPerfil($id, $imagen)) {
            echo json_encode(["exito" => true, "mensaje" => "Biometría configurada correctamente"]);
        } else {
            echo json_encode(["exito" => false, "mensaje" => "Error al guardar la biometría. Intente más tarde."]);
        }

        break;

    case 'guardarBiometriaRegistro':
        $datos = json_decode(file_get_contents('php://input'), true);
        $id = (int) ($datos['tbperfilid'] ?? 0);
        $token = trim((string) ($datos['token'] ?? ''));
        $imagen = $datos['imagen'] ?? null;

        if ($id <= 0 || $token === '') {
            echo json_encode(["exito" => false, "mensaje" => "Solicitud de registro incompleta"]);
            break;
        }

        if (!is_string($imagen)) {
            echo json_encode(["exito" => false, "mensaje" => "Foto del rostro no proporcionada"]);
            break;
        }

        $perfil = $modelo->getPerfil($id);

        if (!$perfil) {
            echo json_encode(["exito" => false, "mensaje" => "Perfil de registro no encontrado"]);
            break;
        }

        $tokenEsperado = substr(hash('sha256', $id . $perfil['tbperfilcontra']), 0, 32);

        if (!hash_equals($tokenEsperado, $token)) {
            echo json_encode(["exito" => false, "mensaje" => "El enlace de registro caducó. Configura tu rostro desde Mi perfil."]);
            break;
        }

        $biometriaModelo = new BiometriaModelo();

        if (!$biometriaModelo->disponible()) {
            echo json_encode(["exito" => false, "mensaje" => "El reconocimiento facial no está configurado en el servidor (falta FACEPP_API_KEY en .env)."]);
            break;
        }

        $imagen = $biometriaModelo->validarImagen($imagen);

        if ($imagen === null) {
            echo json_encode(["exito" => false, "mensaje" => "La foto del rostro no es válida"]);
            break;
        }

        if ($biometriaModelo->guardarRostroPerfil($id, $imagen)) {
            echo json_encode(["exito" => true, "mensaje" => "Biometría configurada correctamente"]);
        } else {
            echo json_encode(["exito" => false, "mensaje" => "Error al guardar la biometría. Podrás configurarla después en Mi perfil."]);
        }

        break;

    case 'loginBiometrico':
        $datos = json_decode(file_get_contents('php://input'), true);
        $imagen = $datos['imagen'] ?? null;

        if (!is_string($imagen)) {
            echo json_encode(["exito" => false, "mensaje" => "Foto del rostro no proporcionada"]);
            break;
        }

        $biometriaModelo = new BiometriaModelo();

        if (!$biometriaModelo->disponible()) {
            echo json_encode(["exito" => false, "mensaje" => "El reconocimiento facial no está configurado en el servidor (falta FACEPP_API_KEY en .env)."]);
            break;
        }

        $imagen = $biometriaModelo->validarImagen($imagen);

        if ($imagen === null) {
            echo json_encode(["exito" => false, "mensaje" => "La foto del rostro no es válida"]);
            break;
        }

        $coincidencia = $biometriaModelo->buscarRostro($imagen);

        $fallaCoincidencia = $coincidencia === null;

        if ($fallaCoincidencia) {
            echo json_encode(["exito" => false, "mensaje" => "Rostro no reconocido. Intenta de nuevo o usa tu usuario y contraseña."]);
            break;
        }

        $perfil = $modelo->getPerfil($coincidencia['tbperfilid']);

        if (!$perfil) {
            echo json_encode(["exito" => false, "mensaje" => "Perfil asociado al rostro no encontrado"]);
            break;
        }

        if (!$perfil['tbperfilactivo']) {
            echo json_encode(["exito" => false, "mensaje" => "Su cuenta está inactiva. Contacte al administrador."]);
            break;
        }

        session_regenerate_id(true);
        $_SESSION['perfil'] = $perfil;

        $accesoModelo = new PerfilAccesoModelo();
        $accesoModelo->registrarAcceso($perfil['tbperfilid']);

        if ($perfil['tbperfilcambiocontra'] == 0) {
            echo json_encode([
                "exito" => true,
                "cambiarContra" => true,
                "mensaje" => "Debe cambiar su contraseña temporal"
            ]);
        } else {
            echo json_encode([
                "exito" => true,
                "cambiarContra" => false,
                "mensaje" => "Login exitoso"
            ]);
        }

        break;

    case 'cambiarContra':
        if (!isset($_SESSION['perfil'])) {
            echo json_encode(["exito" => false, "mensaje" => "Sesión no encontrada"]);
            break;
        }

        $id = $_SESSION['perfil']['tbperfilid'];
        $contra = trim($_POST['contra'] ?? '');

        if ($contra === '') {
            echo json_encode(["exito" => false, "mensaje" => "La contraseña es obligatoria"]);
            break;
        }

        $errorContra = validarContra($contra);
        if ($errorContra) {
            echo json_encode(["exito" => false, "mensaje" => $errorContra]);
            break;
        }

        $perfilActual = $modelo->getPerfil($id);
        if (!$perfilActual) {
            echo json_encode(["exito" => false, "mensaje" => "Perfil no encontrado"]);
            break;
        }

        $perfil = new Perfil(
            $id,
            $perfilActual['tbperfilnombre'],
            $contra,
            $perfilActual['tbperfilcorreo'],
            1,
            $perfilActual['tbubicacionid'],
            $perfilActual['tbperfilrol'],
            $perfilActual['tbperfilactivo']
        );

        if ($modelo->update($perfil)) {
            $_SESSION['perfil'] = $perfil->toArray();

            $registrosModelo = new PerfilRegistrosModelo();
            $registrosModelo->registrarCambio($id, 'contra', $contra);

            echo json_encode(["exito" => true, "mensaje" => "Contraseña actualizada correctamente"]);
        }else {
            echo json_encode(["exito" => false, "mensaje" => "Error al actualizar la contraseña"]);
        }

        break;

    case 'actualizarPerfil':
        if (!isset($_SESSION['perfil'])) {
            echo json_encode(["exito" => false, "mensaje" => "Sesión no encontrada"]);
            break;
        }

        $id = $_SESSION['perfil']['tbperfilid'];
        $nombre = trim($_POST['nombre'] ?? '');
        $contra = trim($_POST['contra'] ?? '');
        $correo = trim($_POST['correo'] ?? '');

        $error = campoRequerido($nombre, 'nombre') ?? campoRequerido($contra, 'contraseña')
            ?? campoRequerido($correo, 'correo')
            ?? campoLongitud($nombre, 'nombre', 60) ?? campoLongitud($correo, 'correo', 100);
        if ($error) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => $error]);
            break;
        }

        if (!correoValido($correo)) {
            echo json_encode(["exito" => false, "tipo" => "validacion", "mensaje" => "Correo inválido"]);
            break;
        }

        $errorContra = validarContra($contra);
        if ($errorContra) {
            echo json_encode(["exito" => false, "mensaje" => $errorContra]);
            break;
        }

        $perfilActual = $modelo->getPerfil($id);
        if (!$perfilActual) {
            echo json_encode(["exito" => false, "mensaje" => "Perfil no encontrado"]);
            break;
        }

        if ($modelo->existeNombre($nombre, $id)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El nombre ya está en uso"]);
            break;
        }

        if ($modelo->existeCorreo($correo, $id)) {
            echo json_encode(["exito" => false, "tipo" => "duplicado", "mensaje" => "El correo ya está registrado"]);
            break;
        }

        $perfil = new Perfil(
            $id,
            $nombre,
            $contra,
            $correo,
            $perfilActual['tbperfilcambiocontra'],
            $perfilActual['tbubicacionid'],
            $perfilActual['tbperfilrol'],
            $perfilActual['tbperfilactivo']
        );

        try {
            if ($modelo->update($perfil)) {
                $_SESSION['perfil'] = $perfil->toArray();

                $registrosModelo = new PerfilRegistrosModelo();
                if ($perfilActual['tbperfilnombre'] !== $nombre) {
                    $registrosModelo->registrarCambio($id, 'nombre', $nombre);
                }
                if ($perfilActual['tbperfilcontra'] !== $contra) {
                    $registrosModelo->registrarCambio($id, 'contra', $contra);
                }
                if ($perfilActual['tbperfilcorreo'] !== $correo) {
                    $registrosModelo->registrarCambio($id, 'correo', $correo);
                }

                echo json_encode(["exito" => true, "mensaje" => "Perfil actualizado correctamente"]);
            } else {
                echo json_encode(["exito" => false, "mensaje" => "Error al actualizar el perfil"]);
            }
        } catch (PDOException $e) {
            error_log('perfilcontrolador actualizarPerfil: ' . $e->getMessage());
            echo json_encode(["exito" => false, "tipo" => "servidor", "mensaje" => "No se pudo actualizar el perfil. Intente nuevamente."]);
        }

        break;

    case 'getMiPerfil':
        if (!isset($_SESSION['perfil'])) {
            echo json_encode(["exito" => false, "mensaje" => "Sesión no encontrada"]);
            break;
        }

        $id = $_SESSION['perfil']['tbperfilid'];
        $perfil = $modelo->getPerfil($id);

        if ($perfil) {
            echo json_encode(["exito" => true, "data" => $perfil]);
        } else {
            echo json_encode(["exito" => false, "mensaje" => "Perfil no encontrado"]);
        }

        break;

    case 'toggleEstado':
        if (!isset($_SESSION['perfil']) || $_SESSION['perfil']['tbperfilrol'] !== 'admin') {
            echo json_encode(["exito" => false, "mensaje" => "No autorizado"]);
            break;
        }

        $id = $_POST['id'] ?? null;

        if (!$id) {
            echo json_encode(["exito" => false, "mensaje" => "ID no proporcionado"]);
            break;
        }

        if ((int)$id === (int)$_SESSION['perfil']['tbperfilid']) {
            echo json_encode(["exito" => false, "mensaje" => "No puede desactivar su propio perfil"]);
            break;
        }

        $perfilActual = $modelo->getPerfil($id);
        if (!$perfilActual) {
            echo json_encode(["exito" => false, "mensaje" => "Perfil no encontrado"]);
            break;
        }

        echo $modelo->toggleEstado($id)
            ? json_encode(["exito" => true, "mensaje" => "Estado actualizado correctamente"])
            : json_encode(["exito" => false, "mensaje" => "Error al actualizar el estado"]);

        break;

    default:
        echo json_encode(["exito" => false, "mensaje" => "Acción no reconocida"]);
        break;
}