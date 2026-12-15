<?php

if (!isset($_SESSION['perfil'])) {
    header('Location: index.php?vista=login');
    exit;
}
$perfilIdActual = (int) $_SESSION['perfil']['tbperfilid'];
$perfilNombreActual = $_SESSION['perfil']['tbperfilnombre'] ?? '';
$conversacionSolicitada = (int) ($_GET['con'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitaMatch - Chat</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="imagenes/favicon.png" type="image/png">
    <script src="js/animaciones.js" defer></script>
</head>

<body class="cuerpoCliente">

    <?php include APP_PATH . '/Vista/Componentes/navbar.php'; ?>

    <main class="chat-pagina">
        <div class="chat-panel">
            <aside class="chat-lista" id="chatLista">
                <div class="chat-buscador">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="chatBuscar" class="form-control" placeholder="Buscar personas por nombre de usuario" autocomplete="off" aria-label="Buscar personas por nombre de usuario">
                </div>

                <section class="chat-resultados d-none" id="chatResultados" aria-live="polite"></section>

                <div id="chatSecciones">
                    <h2 class="chat-lista-titulo">Mensajes</h2>
                    <p class="chat-vacio mb-2" id="chatListaVacia">Cargando conversaciones...</p>
                    <ul class="chat-conversaciones list-unstyled mb-0" id="chatConversaciones"></ul>

                    <section class="chat-sugeridas" id="chatAfinidadesSeccion">
                        <h2 class="chat-lista-titulo">Sugeridas para ti</h2>
                        <div class="chat-pestanas" role="group" aria-label="Categoría de afinidad">
                            <button type="button" class="active" data-cat="musica">Música</button>
                            <button type="button" data-cat="comida">Comida</button>
                            <button type="button" data-cat="deporte">Deporte</button>
                        </div>
                        <div id="chatListaCoincidencias" class="coincidencias-contenedor">
                            <p class="chat-vacio mb-0">Cargando sugerencias...</p>
                        </div>
                    </section>
                </div>
            </aside>

            <section class="chat-ventana" id="chatVentana">
                <header class="chat-cabecera">
                    <span class="chat-avatar d-none" id="chatAvatar" aria-hidden="true"></span>
                    <h1 class="chat-cabecera-nombre" id="chatNombre">Tus mensajes</h1>
                    <a class="btn btn-sm btn-outline-primary d-none" id="chatVerPerfil" href="#"><i class="bi bi-person" aria-hidden="true"></i> Ver perfil</a>
                </header>

                <div class="chat-mensajes" id="chatMensajes">
                    <div class="chat-bienvenida" id="chatMensajesVacio">
                        <i class="bi bi-chat-heart" aria-hidden="true"></i>
                        <p>Elige una conversación o busca a alguien por su nombre de usuario para empezar.</p>
                    </div>
                </div>

                <form class="chat-form" id="chatForm">
                    <input type="text" class="form-control" id="chatTexto" maxlength="1000"
                        placeholder="Escribe un mensaje" autocomplete="off" disabled aria-label="Mensaje">
                    <button type="submit" class="btn btn-primary chat-enviar" id="chatEnviar" disabled aria-label="Enviar"><i class="bi bi-send-fill" aria-hidden="true"></i></button>
                </form>

                <p class="chat-estado small mb-0" id="chatEstado"></p>
            </section>
        </div>
    </main>

    <?php include APP_PATH . '/Vista/Componentes/footer.php'; ?>

    <script>
        window.CONFIG_CHAT = {
            apiUrl: 'apichat.php',
            perfilId: <?= $perfilIdActual ?>,
            perfilNombre: <?= json_encode($perfilNombreActual, JSON_UNESCAPED_UNICODE) ?>,
            conversacionInicial: <?= $conversacionSolicitada ?>
        };
    </script>
    <script src="js/chat.js?v=<?= filemtime(BASE_PATH . '/Publico/js/chat.js') ?>"></script>
</body>

</html>