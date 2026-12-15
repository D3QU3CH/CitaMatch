let player;
let cancionActualId = null;
let segundosAcumuladosSesion = 0;
let intervaloEnvio = null;
let yaContadaEstaReproduccion = false;

function onYouTubeIframeAPIReady() {
    player = new YT.Player('reproductorYoutube', {
        height: '220',
        width: '100%',
        playerVars: {
            controls: 1
        },
        events: {
            onStateChange: onPlayerStateChange
        }
    });
}

function extraerVideoId(url) {
    const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
    return match ? match[1] : null;
}

const ICONOS_GENERO = {
    1: '🎵', 2: '🎸', 3: '💃', 4: '🥁', 5: '🎧',
    6: '🎷', 7: '🎙️', 8: '🎤', 9: '💎', 10: '🎼',
    11: '🌴', 12: '🤠', 13: '🤘', 14: '🌹', 15: '🎺',
    16: '🥳', 17: '🎻', 18: '🕺', 19: '⚡', 20: '🌈'
};

const PALETA_ACENTOS = [
    '#E84393', '#0984E3', '#6C5CE7', '#00B894', '#E17055',
    '#FDCB6E', '#27AE60', '#8E44AD', '#2D9CDB', '#E74C3C'
];

const musica = { canciones: [], generos: {}, genero: 0, texto: '' };

function acentoGenero(id) {
    return PALETA_ACENTOS[(id - 1) % PALETA_ACENTOS.length];
}

// Sin tildes ni mayúsculas, para que "cancion" encuentre "Canción"
function normalizar(t) {
    return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

function crearTarjetaCancion(c) {
    const videoId = extraerVideoId(c.tbcancionurl);
    if (!videoId) return null;
    const genero = musica.generos[c.tbgeneroid] || '';

    const div = document.createElement('button');
    div.type = 'button';
    div.className = 'tarjeta-cancion';
    div.dataset.cancion = c.tbcancionid;
    div.style.setProperty('--acento', acentoGenero(c.tbgeneroid));
    div.innerHTML = `
        <span class="portada"><img loading="lazy" alt=""><span class="boton-play" aria-hidden="true"></span><span class="ecualizador" aria-hidden="true"><i></i><i></i><i></i></span></span>
        <span class="titulo-cancion"></span>
        <span class="artista-cancion"></span>
        <span class="etiqueta-genero"></span>
    `;
    div.querySelector('img').src = `https://img.youtube.com/vi/${videoId}/hqdefault.jpg`;
    div.querySelector('.titulo-cancion').textContent = c.tbcancionnombre;
    div.querySelector('.artista-cancion').textContent = c.tbcancionartista;
    div.querySelector('.etiqueta-genero').textContent = `${ICONOS_GENERO[c.tbgeneroid] || '🎵'} ${genero}`;
    div.onclick = () => reproducirCancion(c, videoId);
    return div;
}

function cargarMusica() {
    Promise.all([
        peticion('apicancion.php?accion=getGenerosConConteo'),
        peticion('apicancion.php?accion=getCanciones')
    ]).then(([gen, can]) => {
        if (!gen.exito || !can.exito) return;
        gen.data.forEach(g => { musica.generos[g.tbgeneroid] = g.tbgeneronombre; });
        musica.canciones = can.data;
        pintarFiltros(gen.data);
        pintarCanciones();
    });

    document.getElementById('buscarCancion').addEventListener('input', e => {
        musica.texto = normalizar(e.target.value.trim());
        pintarCanciones();
    });
}

function pintarFiltros(generos) {
    const cont = document.getElementById('filtroGeneros');
    const todos = [{ tbgeneroid: 0, tbgeneronombre: 'Todas', total: musica.canciones.length }].concat(generos);
    cont.innerHTML = '';
    todos.forEach(g => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'chip-genero' + (g.tbgeneroid === musica.genero ? ' activo' : '');
        b.setAttribute('aria-pressed', g.tbgeneroid === musica.genero);
        if (g.tbgeneroid) b.style.setProperty('--acento', acentoGenero(g.tbgeneroid));
        b.textContent = (g.tbgeneroid ? (ICONOS_GENERO[g.tbgeneroid] || '🎵') + ' ' : '') + g.tbgeneronombre;
        b.onclick = () => {
            musica.genero = g.tbgeneroid;
            cont.querySelectorAll('.chip-genero').forEach(x => {
                x.classList.toggle('activo', x === b);
                x.setAttribute('aria-pressed', x === b);
            });
            pintarCanciones();
        };
        cont.appendChild(b);
    });
}

function pintarCanciones() {
    const lista = document.getElementById('listaCanciones');
    const visibles = musica.canciones.filter(c => {
        if (musica.genero && c.tbgeneroid != musica.genero) return false;
        if (!musica.texto) return true;
        return normalizar(c.tbcancionnombre + ' ' + c.tbcancionartista + ' ' + (musica.generos[c.tbgeneroid] || '')).includes(musica.texto);
    });

    lista.innerHTML = '';
    visibles.forEach(c => {
        const t = crearTarjetaCancion(c);
        if (t) {
            t.classList.toggle('sonando', c.tbcancionid == cancionActualId);
            lista.appendChild(t);
        }
    });

    document.getElementById('conteoCanciones').textContent =
        visibles.length ? `${visibles.length} canción${visibles.length === 1 ? '' : 'es'}` : '';

    if (!visibles.length) {
        const vacio = document.createElement('div');
        vacio.className = 'musica-vacia';
        vacio.innerHTML = '<p>No hay canciones que coincidan con tu búsqueda.</p><button type="button" class="btn btn-claro">Ver todas las canciones</button>';
        vacio.querySelector('button').onclick = () => {
            document.getElementById('buscarCancion').value = '';
            musica.texto = '';
            document.querySelector('.chip-genero').click();
        };
        lista.appendChild(vacio);
    }
}

function reproducirCancion(cancion, videoId) {
    detenerTracking();
    document.querySelectorAll('.tarjeta-cancion').forEach(t => t.classList.toggle('sonando', t.dataset.cancion == cancion.tbcancionid));

    cancionActualId = cancion.tbcancionid;
    segundosAcumuladosSesion = 0;
    yaContadaEstaReproduccion = false;

    document.getElementById('tituloCancionModal').textContent =
        `${cancion.tbcancionnombre} - ${cancion.tbcancionartista}`;

    const modal = new bootstrap.Modal(document.getElementById('modalReproductor'));
    modal.show();

    if (player && player.loadVideoById) {
        player.loadVideoById(videoId);
    }

    if (typeof window.abrirCancionChat === 'function') {
        window.abrirCancionChat(cancion.tbcancionid);
    }
}

function onPlayerStateChange(event) {
    if (event.data === YT.PlayerState.PLAYING) {

        if (!yaContadaEstaReproduccion) {
            registrarReproduccion();
            yaContadaEstaReproduccion = true;
        }

        iniciarTracking();

    } else if (event.data === YT.PlayerState.ENDED) {
        detenerTracking();
        yaContadaEstaReproduccion = false;

    } else {
        detenerTracking();
    }
}

function fechaLocalString() {
    const d = new Date();
    const p = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ` +
           `${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
}

function registrarReproduccion() {
    if (!cancionActualId) return;

    const formData = new FormData();
    formData.append('cancionId', cancionActualId);
    formData.append('fechaLocal', fechaLocalString());

    peticion('apicancion.php?accion=registrarReproduccion', {
        method: 'POST',
        body: formData
    });
}

function iniciarTracking() {
    if (intervaloEnvio) return;
    intervaloEnvio = setInterval(() => {
        segundosAcumuladosSesion++;
        if (segundosAcumuladosSesion % 10 === 0) {
            enviarTiempo(10);
        }
    }, 1000);
}

function detenerTracking() {
    if (intervaloEnvio) {
        clearInterval(intervaloEnvio);
        intervaloEnvio = null;

        const restante = segundosAcumuladosSesion % 10;
        if (restante > 0) {
            enviarTiempo(restante);
        }
        segundosAcumuladosSesion = 0;
    }
}

function enviarTiempo(segundos) {
    if (!cancionActualId) return;

    const formData = new FormData();
    formData.append('cancionId', cancionActualId);
    formData.append('segundos', segundos);

    peticion('apicancion.php?accion=registrarTiempo', {
        method: 'POST',
        body: formData
    });
}

document.addEventListener('DOMContentLoaded', () => {
    cargarMusica();

    document.getElementById('modalReproductor').addEventListener('hidden.bs.modal', () => {
        detenerTracking();
        cancionActualId = null;
        document.querySelectorAll('.tarjeta-cancion.sonando').forEach(t => t.classList.remove('sonando'));
        if (player && player.stopVideo) {
            player.stopVideo();
        }
        /* Hook mínimo: detiene el chat y limpia la lista al cerrar el modal */
        if (typeof window.cerrarCancionChat === 'function') {
            window.cerrarCancionChat();
        }
    });
});

window.addEventListener('beforeunload', detenerTracking);
