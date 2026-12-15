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
    <title>CitaMatch - Inicio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="imagenes/favicon.png" type="image/png">
    <script src="js/animaciones.js" defer></script>
</head>

<body class="cuerpoCliente">

    <?php include APP_PATH . '/Vista/Componentes/navbar.php'; ?>

    <main class="inicio">
        <section class="portada-inicio">
            <div class="portada-texto">
                <h1>Conecta por lo que te gusta.</h1>
                <p>La música que escuchas, la comida que se te antoja y el deporte que practicas te acercan a personas con tus mismos gustos.</p>
                <div class="portada-acciones">
                    <a class="btn btn-primary btn-lg" href="index.php?vista=chat">Ver personas afines</a>
                    <a class="btn btn-claro btn-lg" href="index.php?vista=musica">Explorar música</a>
                </div>
            </div>
            <div class="portada-discos" id="portadaDiscos" aria-hidden="true"></div>
        </section>

        <section class="recorrido" aria-label="Secciones de CitaMatch">
<?php
$grupos = [
    ['Descubre tus gustos', 'Cada canción y cada elección forman tu perfil.', [
        ['musica', 'headphones', 'Música', 'Busca canciones y chatea con quien escucha lo mismo'],
        ['descubrircomida', 'egg-fried', 'Comida', 'Desliza los platos que se te antojan'],
        ['descubrirdeporte', 'bicycle', 'Deporte', 'Elige las actividades que practicas'],
    ]],
    ['Conoce personas', 'Te mostramos con quién tienes más en común.', [
        ['chat', 'chat-heart', 'Personas afines', 'Coincidencias en música, comida y deporte'],
        ['notificaciones', 'bell', 'Notificaciones', 'Afinidades nuevas e invitaciones'],
        ['grupos', 'people', 'Grupos', 'Chats que nacen de una afinidad aceptada'],
    ]],
    ['Comparte', 'Conversa y participa con toda la comunidad.', [
        ['comunidades', 'globe2', 'Comunidades', 'Salas abiertas por tema'],
        ['fotografia', 'camera', 'Retos de foto', 'Sube fotos y vota las de los demás'],
    ]],
];
foreach ($grupos as [$titulo, $resumen, $items]): ?>
            <div class="recorrido-grupo">
                <h2><?= $titulo ?></h2>
                <p><?= $resumen ?></p>
                <ul>
<?php foreach ($items as [$vista, $icono, $nombre, $texto]): ?>
                    <li>
                        <a href="index.php?vista=<?= $vista ?>">
                            <i class="bi bi-<?= $icono ?>" aria-hidden="true"></i>
                            <span><strong><?= $nombre ?></strong><?= $texto ?></span>
                        </a>
                    </li>
<?php endforeach; ?>
                </ul>
            </div>
<?php endforeach; ?>
        </section>
    </main>

    <?php include APP_PATH . '/Vista/Componentes/footer.php'; ?>

    <script src="js/inicio.js"></script>
    <script src="js/ubicacionauto.js"></script>

</body>

</html>