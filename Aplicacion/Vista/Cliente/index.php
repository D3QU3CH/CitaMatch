<?php

if (!isset($_SESSION['perfil'])) {
    header('Location: index.php?vista=login');
    exit;
}
$usuarioActivo = $_SESSION['perfil']['tbperfilnombre'] ?? 'Hola';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitaMatch - Inicio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="imagenes/favicon.png" type="image/png">
    <script src="js/animaciones.js" defer></script>
</head>

<body class="cuerpoCliente">

    <?php include APP_PATH . '/Vista/Componentes/navbar.php'; ?>

    <main>
        <section class="bienvenida">
            <div class="bienvenida-texto">
                <h1>Hola, <?= htmlspecialchars($usuarioActivo) ?></h1>
                <p>Tus gustos te conectan con otras personas. Empieza por quienes ya tienen algo en común contigo.</p>
                <div class="bienvenida-acciones">
                    <a class="btn btn-primary btn-lg" href="index.php?vista=chat">Ver personas afines</a>
                    <a class="btn btn-claro" href="index.php?vista=descubrircomida">Descubrir comida</a>
                    <a class="btn btn-claro" href="index.php?vista=descubrirdeporte">Descubrir deporte</a>
                </div>
            </div>
            <div class="bienvenida-venn" aria-hidden="true">
                <span class="venn-circulo venn-tu">Tus gustos</span>
                <span class="venn-circulo venn-otro">Sus gustos</span>
                <span class="venn-centro">Match</span>
            </div>
        </section>

        <section class="musica-seccion" id="seccionMusica">
            <div class="musica-cabecera">
                <h2>La banda sonora de tu próxima cita</h2>
                <p>Elige un género y escucha. Lo que reproduces también cuenta para encontrar afinidades.</p>
            </div>

            <div id="contenedorGeneros" class="grid-generos">
            </div>

            <div id="contenedorPlaylist" style="display:none;">
                <button id="btnVolverGeneros" class="btn btn-sm btn-outline-secondary mb-3" onclick="volverGeneros()">← Volver a géneros</button>
                <h4 id="tituloPlaylist" class="mb-3"></h4>
                <div class="carrusel-canciones" id="carruselCanciones">
                </div>
            </div>
        </section>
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
                                    <span class="cc-icono">💬</span> Chat en vivo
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
    <script src="js/ubicacionauto.js"></script>

</body>

</html>