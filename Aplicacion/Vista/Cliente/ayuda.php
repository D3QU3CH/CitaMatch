<?php
// Vista accesible tanto para usuarios autenticados como visitantes
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CitaMatch - Guía y Ayuda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="imagenes/favicon.png" type="image/png">
    <script src="js/animaciones.js" defer></script>
</head>

<body class="cuerpoCliente">

    <?php include APP_PATH . '/Vista/Componentes/navbar.php'; ?>

    <main>
        <div class="container-lg px-lg-4 py-4">

            <div class="mb-3">
                <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" style="border-radius: var(--radio-control); font-size: 0.85rem;">
                    &larr; Volver
                </a>
            </div>

            <header class="mb-4 text-center">
                <h1 class="titulo-pagina">Guía de uso de CitaMatch</h1>
                <p class="subtitulo-pagina">Aprende a sacarle el máximo provecho a la plataforma desde tu primer día.</p>
            </header>

            <div class="row g-3 justify-content-center">
                <div class="col-12 col-lg-9">

                    <!-- 1. Registro y contraseña temporal -->
                    <div class="ayuda-tarjeta">
                        <h2>1. Registro y contraseña temporal</h2>
                        <p>Al registrarte, CitaMatch genera una contraseña temporal segura y te la envía a tu correo electrónico.</p>
                        <p class="small mb-0">En tu primer inicio de sesión, el sistema te solicitará obligatoriamente cambiar tu contraseña por una personalizada que cumpla con los requisitos de seguridad.</p>
                    </div>

                    <!-- 2. Inicio de sesión y biometría facial -->
                    <div class="ayuda-tarjeta">
                        <h2>2. Inicio de sesión y biometría facial</h2>
                        <p>Puedes iniciar sesión de dos formas:</p>
                        <ul>
                            <li><strong>Tradicional:</strong> con tu correo y contraseña.</li>
                            <li><strong>Biometría facial:</strong> inicia sesión mirando a la cámara. Cuenta con detección pasiva de vida para proteger tu identidad y evitar fotos o pantallas.</li>
                        </ul>
                        <p class="small mb-0">Para activarla, ve a tu perfil y presiona <em>"Configurar biometría facial"</em>.</p>
                    </div>

                    <!-- 3. Perfil y descubrimiento de gustos -->
                    <div class="ayuda-tarjeta">
                        <h2>3. Perfil y descubrimiento de gustos</h2>
                        <p>Tus afinidades se construyen a partir de tres pilares:</p>
                        <ul>
                            <li><strong><i class="bi bi-music-note-beamed" aria-hidden="true"></i> Música:</strong> Al escuchar canciones en la sección <em>Música</em>, el sistema registra el tiempo reproducido y genera tu perfil musical.</li>
                            <li><strong><i class="bi bi-egg-fried" aria-hidden="true"></i> Comida:</strong> En la sección <em>Comida</em>, desliza (swipe) a la derecha si te gusta o a la izquierda si no, para calcular tus preferencias gastronómicas. Además, compartir un link de recetas de Cookpad o Kiwilimón en cualquier chat la agrega automáticamente al catálogo.</li>
                            <li><strong><i class="bi bi-bicycle" aria-hidden="true"></i> Deporte:</strong> En la sección <em>Deporte</em>, haz swipe sobre disciplinas y actividades para determinar tus gustos deportivos.</li>
                        </ul>
                        <p class="small mb-0">En tu perfil puedes consultar en un solo lugar el resumen de tus gustos musicales, gastronómicos y deportivos.</p>
                    </div>

                    <!-- 4. Chat 1 a 1 y búsqueda de afinidades -->
                    <div class="ayuda-tarjeta">
                        <h2>4. Chat, búsqueda de personas y perfiles</h2>
                        <p>En la pestaña <em>Chat</em> puedes buscar a cualquier persona por su nombre de usuario y ver las personas sugeridas por tus gustos de Comida, Deporte y Música.</p>
                        <p class="small mb-0">Al abrir el perfil de alguien verás sus gustos y cuánta afinidad tienen en cada categoría, con los gustos que comparten. Desde ahí, con <em>"Enviar mensaje"</em>, se abre una conversación privada.</p>
                    </div>

                    <!-- 5. Afinidades automáticas y Grupos -->
                    <div class="ayuda-tarjeta">
                        <h2>5. Afinidades automáticas y Grupos</h2>
                        <p>Cuando conversas en los chats, el analizador de discurso identifica intereses compartidos.</p>
                        <p class="small mb-0">Al haber coincidencia, recibirás una notificación. Si dos o más miembros aceptan la recomendación, se crea automáticamente un grupo en la sección <em>Grupos</em> para conversar entre todos.</p>
                    </div>

                    <!-- 6. Notificaciones -->
                    <div class="ayuda-tarjeta">
                        <h2>6. Notificaciones</h2>
                        <p>El ícono de campana en la barra superior te alerta sobre nuevas propuestas de afinidad y mensajes no leídos.</p>
                        <p class="small mb-0">Desde allí puedes aceptar o posponer propuestas de conexión.</p>
                    </div>

                    <!-- 7. Chat en vivo de canciones -->
                    <div class="ayuda-tarjeta">
                        <h2>7. Chat en vivo por canción</h2>
                        <p>Al reproducir cualquier canción en la sección <em>Música</em>, se despliega a la derecha del reproductor un chat en vivo exclusivo para esa pista.</p>
                        <p class="small mb-0">Cualquiera que esté escuchando la misma canción al mismo tiempo puede chatear en tiempo real sin necesidad de haber hecho match previo.</p>
                    </div>

                    <div class="ayuda-tarjeta" style="margin-bottom: 2rem;">
                        <h2>8. Club de Fotografía y Retos</h2>
                        <p>En la sección <em>Fotografía</em> puedes proponer y participar en retos temáticos subiendo tus fotos favoritas desde tu dispositivo y votando con una escala de 1 a 5 estrellas por las imágenes de la comunidad.</p>
                        <p class="small mb-0">Las fotografías pasan por análisis de moderación y un estudio estructural que define tu perfil artístico. Al aperturarse un reto, se invita automáticamente a usuarios con intereses afines.</p>
                    </div>

                </div>
            </div>
        </div>
    </main>

    <?php include APP_PATH . '/Vista/Componentes/footer.php'; ?>

</body>

</html>
