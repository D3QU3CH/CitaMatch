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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
                <p>Tus gustos te conectan con otras personas. Escucha, elige y conversa: CitaMatch encuentra a quienes ya tienen algo en común contigo.</p>
                <div class="bienvenida-acciones">
                    <a class="btn btn-primary btn-lg" href="index.php?vista=chat">Ver personas afines</a>
                    <a class="btn btn-claro" href="index.php?vista=musica">Escuchar música</a>
                </div>
            </div>
            <div class="bienvenida-venn" aria-hidden="true">
                <span class="venn-circulo venn-tu">Tus gustos</span>
                <span class="venn-circulo venn-otro">Sus gustos</span>
                <span class="venn-centro">Match</span>
            </div>
        </section>

        <section class="inicio-seccion">
            <h2 class="inicio-titulo revelar">Así funciona</h2>
            <ol class="pasos">
                <li class="paso revelar">
                    <span class="paso-numero">1</span>
                    <h3>Cuéntanos qué te gusta</h3>
                    <p>Escucha canciones y desliza en Comida y Deporte. Cada elección dibuja tu perfil de gustos.</p>
                </li>
                <li class="paso revelar">
                    <span class="paso-numero">2</span>
                    <h3>Encontramos coincidencias</h3>
                    <p>Comparamos tu perfil con el de otras personas y te mostramos con quién tienes más en común.</p>
                </li>
                <li class="paso revelar">
                    <span class="paso-numero">3</span>
                    <h3>Empieza a conversar</h3>
                    <p>Escribe a quien te llame la atención, únete a comunidades o acepta invitaciones a grupos.</p>
                </li>
            </ol>
        </section>

        <section class="inicio-seccion">
            <h2 class="inicio-titulo revelar">Todo lo que puedes hacer</h2>
            <div class="modulos">
<?php
$modulos = [
    ['musica', 'headphones', 'Música', 'Busca entre todas las canciones y escúchalas mientras chateas en vivo con quien escucha lo mismo.'],
    ['chat', 'chat-heart', 'Personas afines', 'Mira quién comparte tus gustos de música, comida y deporte, y háblale directamente.'],
    ['descubrircomida', 'egg-fried', 'Comida', 'Desliza a la derecha lo que se te antoja y a la izquierda lo que no.'],
    ['descubrirdeporte', 'bicycle', 'Deporte', 'Desliza entre disciplinas y actividades para mostrar cómo te mueves.'],
    ['comunidades', 'globe2', 'Comunidades', 'Salas abiertas por tema (música, comida y deporte) para conversar con todos.'],
    ['grupos', 'people', 'Grupos', 'Cuando dos o más personas aceptan una afinidad, se crea un grupo para hablar juntos.'],
    ['fotografia', 'camera', 'Retos de foto', 'Propón retos, sube tus fotos y vota con estrellas las de los demás.'],
    ['notificaciones', 'bell', 'Notificaciones', 'Revisa las afinidades nuevas y las invitaciones a retos que te esperan.'],
];
foreach ($modulos as [$vista, $icono, $titulo, $texto]): ?>
                <a class="modulo revelar" href="index.php?vista=<?= $vista ?>">
                    <span class="modulo-icono" aria-hidden="true"><i class="bi bi-<?= $icono ?>"></i></span>
                    <h3><?= $titulo ?></h3>
                    <p><?= $texto ?></p>
                    <span class="modulo-ir">Abrir</span>
                </a>
<?php endforeach; ?>
            </div>
        </section>
    </main>

    <?php include APP_PATH . '/Vista/Componentes/footer.php'; ?>

    <script src="js/ubicacionauto.js"></script>

</body>

</html>