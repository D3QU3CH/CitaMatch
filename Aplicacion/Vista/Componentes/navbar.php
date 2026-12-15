<?php

$vistaActual = $_GET['vista'] ?? '';
$usuarioActivo = $_SESSION['perfil']['tbperfilnombre'] ?? null;

// Orden por importancia: conocer gente primero, luego descubrir gustos y, al final, la vida social.
$enlacesCliente = [
    'cliente' => 'Inicio',
    'musica' => 'Música',
    'chat' => 'Chat',
    'descubrircomida' => 'Comida',
    'descubrirdeporte' => 'Deporte',
    'comunidades' => 'Comunidades',
    'grupos' => 'Grupos',
    'fotografia' => 'Retos de foto',
];
?>
<nav class="navbar navbar-expand-xl navbar-cliente sticky-top" id="navCliente">
    <div class="container-fluid px-xl-4">
        <a class="navbar-brand" href="index.php?vista=<?= $usuarioActivo ? 'cliente' : 'login' ?>">
            <img class="marca-logo" src="imagenes/logo-icono.png" alt="" width="38" height="38">
            <span class="marca-texto">Cita<span class="marca-match">Match</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <?php if ($usuarioActivo): ?>
                <ul class="navbar-nav ms-xl-4 me-auto gap-xl-1">
                    <?php foreach ($enlacesCliente as $vista => $texto): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $vistaActual === $vista ? 'activo' : '' ?>" href="index.php?vista=<?= $vista ?>" <?= $vistaActual === $vista ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">
                    <li class="nav-item">
                        <a class="nav-link nav-icono <?= $vistaActual === 'ayuda' ? 'activo' : '' ?>" href="index.php?vista=ayuda" title="Ayuda">
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="9.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M9.6 9.3a2.5 2.5 0 1 1 3.4 2.3c-.6.3-1 .8-1 1.5v.4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="16.9" r="1.1" fill="currentColor"/></svg>
                            <span class="d-xl-none">Ayuda</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-icono nav-campana position-relative" href="index.php?vista=notificaciones" title="Notificaciones">
                            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            <span class="d-xl-none">Notificaciones</span>
                            <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle d-none" id="campanaBadge">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="usuario-pill" href="index.php?vista=miperfil" title="Mi perfil">
                            <span class="usuario-inicial" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($usuarioActivo, 0, 1))) ?></span>
                            <?= htmlspecialchars($usuarioActivo) ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-cerrar-cliente" href="index.php?vista=logout">Cerrar sesión</a>
                    </li>
                </ul>
            <?php else: ?>
                <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-2">
                    <li class="nav-item">
                        <a class="nav-link <?= $vistaActual === 'ayuda' ? 'activo' : '' ?>" href="index.php?vista=ayuda">Ayuda</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-outline-primary" href="index.php?vista=login">Iniciar sesión</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-primary" href="index.php?vista=registro">Crear cuenta</a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
<script>
    // Va justo después del menú (y no al final) para que la píldora empiece a deslizarse antes de pintar la página.
    (function () {
        var guardada = sessionStorage.getItem('citamatch-pildora');
        sessionStorage.removeItem('citamatch-pildora');
        var a = document.querySelector('.navbar-cliente .nav-link.activo');
        if (!guardada || !a || !a.offsetWidth || !a.animate || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var antes = JSON.parse(guardada), ahora = a.getBoundingClientRect(), dx = antes.left - ahora.left;
        if (Math.abs(dx) > 1) {
            a.animate(
                [{ transform: 'translateX(' + dx + 'px) scaleX(' + (antes.width / ahora.width) + ')' }, { transform: 'none' }],
                { duration: 460, easing: 'cubic-bezier(0.34, 1.4, 0.5, 1)', pseudoElement: '::before' }
            );
        }
    })();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/peticiones.js"></script>
<script src="js/notificaciones.js"></script>
