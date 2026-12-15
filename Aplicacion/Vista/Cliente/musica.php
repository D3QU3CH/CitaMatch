<?php

if (!isset($_SESSION['perfil'])) {
    header('Location: index.php?vista=login');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitaMatch - Música</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="imagenes/favicon.png" type="image/png">
    <script src="js/animaciones.js" defer></script>
</head>

<body class="cuerpoCliente">

    <?php include APP_PATH . '/Vista/Componentes/navbar.php'; ?>

    <main class="musica-pagina">
        <header class="musica-cabecera">
            <h1>Música</h1>
            <p>Busca una canción y dale play. Lo que escuchas también cuenta para encontrar personas afines.</p>

            <div class="musica-buscador">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <input type="search" id="buscarCancion" class="form-control" placeholder="Busca por canción, artista o género" autocomplete="off" aria-label="Buscar canción">
            </div>

            <div class="musica-generos" id="filtroGeneros" role="group" aria-label="Filtrar por género"></div>
        </header>

        <p class="musica-conteo" id="conteoCanciones" aria-live="polite"></p>
        <div class="grid-canciones" id="listaCanciones"></div>
    </main>

    <?php include APP_PATH . '/Vista/Componentes/footer.php'; ?>

    <!-- Modal reproductor + chat en vivo -->
    <div class="modal fade" id="modalReproductor" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content modal-reproductor">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="tituloCancionModal">Reproduciendo</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" id="btnCerrarModal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <div id="reproductorYoutube"></div>
                        </div>
                        <div class="col-12 col-md-5 d-flex flex-column">
                            <div class="cc-panel flex-grow-1 d-flex flex-column">
                                <div class="cc-cabecera">
                                    <span class="cc-icono"><i class="bi bi-chat-dots" aria-hidden="true"></i></span> Chat en vivo
                                </div>
                                <div id="ccMensajes" class="cc-mensajes flex-grow-1"></div>
                                <div id="ccEstado" class="cc-estado"></div>
                                <div class="cc-form">
                                    <input type="text" id="ccTexto" class="cc-input" placeholder="Escribe algo…" maxlength="300" autocomplete="off">
                                    <button type="button" id="ccBtnEnviar" class="cc-btn-enviar">Enviar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.CC_CONFIG = {
            perfilId: <?= (int) ($_SESSION['perfil']['tbperfilid'] ?? 0) ?>
        };
    </script>
    <script src="https://www.youtube.com/iframe_api"></script>
    <script src="js/formato.js"></script>
    <script src="js/reproductor.js"></script>
    <script src="js/cancionchat.js"></script>

</body>

</html>
