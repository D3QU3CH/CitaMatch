<?php

if (!isset($_SESSION['perfil'])) {
    header('Location: index.php?vista=login');
    exit;
}
$personaId = (int) ($_GET['id'] ?? 0);
if ($personaId === (int) $_SESSION['perfil']['tbperfilid']) {
    header('Location: index.php?vista=miperfil');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitaMatch - Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="imagenes/favicon.png" type="image/png">
    <script src="js/animaciones.js" defer></script>
</head>

<body class="cuerpoCliente">

    <?php include APP_PATH . '/Vista/Componentes/navbar.php'; ?>

    <main class="persona-pagina">
        <a class="persona-volver" href="index.php?vista=chat"><i class="bi bi-chevron-left" aria-hidden="true"></i> Volver al chat</a>

        <div id="personaContenido" aria-live="polite">
            <p class="persona-estado">Cargando perfil...</p>
        </div>
    </main>

    <?php include APP_PATH . '/Vista/Componentes/footer.php'; ?>

    <script>
        window.PERSONA_ID = <?= $personaId ?>;
    </script>
    <script src="js/persona.js"></script>
</body>

</html>
