// Animaciones de CitaMatch: salida entre páginas, posición de la píldora del menú,
// listas en cascada, onda al pulsar y corazones al dar "me gusta".
// Si el sistema pide reducir el movimiento, no se anima nada.
(function () {
    var reducido = window.matchMedia('(prefers-reduced-motion: reduce)');
    var CON_ONDA = '.btn, .tarjeta-genero, .tarjeta-cancion, .chip-genero, .modulo, .usuario-pill, .chat-conversacion-boton';
    var COLORES = ['#FF512F', '#DD2476', '#B81E78', '#7A1FA2'];
    var CLAVE_PILDORA = 'citamatch-pildora';

    function pildoraActiva() {
        var a = document.querySelector('.navbar-cliente .nav-link.activo');
        return a && a.offsetWidth ? a : null; // en el menú plegado del móvil no se ve
    }

    // La llegada de la píldora (el deslizamiento) está en navbar.php, para que ocurra antes de pintar.

    // Al salir por un enlace interno: guardar la píldora y desvanecer el contenido antes de navegar.
    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest('a[href]');
        if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle')) return;
        var href = a.getAttribute('href');
        if (href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
        var url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;

        var p = pildoraActiva();
        if (p) {
            var r = p.getBoundingClientRect();
            sessionStorage.setItem(CLAVE_PILDORA, JSON.stringify({ left: r.left, width: r.width }));
        }
        if (reducido.matches) return;

        e.preventDefault();
        document.body.classList.add('saliendo');
        setTimeout(function () { location.href = url.href; }, 150);
    });

    // Al volver con "Atrás", el navegador puede restaurar la página tal como quedó: quitar el desvanecido.
    window.addEventListener('pageshow', function () {
        document.body.classList.remove('saliendo');
    });

    document.addEventListener('pointerdown', function (e) {
        if (reducido.matches) return;
        var el = e.target.closest(CON_ONDA);
        if (!el) return;
        var r = el.getBoundingClientRect();
        var d = Math.max(r.width, r.height) * 2;
        var onda = document.createElement('span');
        onda.className = 'onda';
        onda.style.width = onda.style.height = d + 'px';
        onda.style.left = (e.clientX - r.left - d / 2) + 'px';
        onda.style.top = (e.clientY - r.top - d / 2) + 'px';
        el.appendChild(onda);
        onda.addEventListener('animationend', function () { onda.remove(); });
    });

    // Listas, tablas y tarjetas entran en cascada: las que trae la página y las que pintan los
    // scripts al cargar o tras una acción del usuario. Lo que llega solo (el refresco periódico
    // de chats y avisos) no se anima, para que no parpadee.
    var EXCLUIR = '.onda, .corazon-vuela, .alert, .chat-fila, .cc-fila, .juego-tarjeta, .modal, .modal-backdrop, .dropdown-menu, script, style, option';
    var hastaCuando = 0;

    function permitir(ms) { hastaCuando = Math.max(hastaCuando, Date.now() + ms); }

    function cascada(elementos) {
        if (reducido.matches) return;
        elementos.forEach(function (el, i) {
            el.animate([{ opacity: 0, transform: 'translateY(12px)' }, { opacity: 1, transform: 'none' }],
                { duration: 360, delay: Math.min(i, 10) * 40, easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)', fill: 'backwards' });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        permitir(2500);
        cascada(Array.prototype.slice.call(document.querySelectorAll('main tbody tr, .contenedor-panel tbody tr, .tarjeta-panel, .ayuda-tarjeta, main .card')));

        new MutationObserver(function (registros) {
            if (Date.now() > hastaCuando) return;
            var porPadre = new Map();
            registros.forEach(function (r) {
                var g = porPadre.get(r.target) || { nuevos: [], antes: '' };
                r.addedNodes.forEach(function (n) { if (n.nodeType === 1 && !n.matches(EXCLUIR)) g.nuevos.push(n); });
                r.removedNodes.forEach(function (n) { g.antes += n.textContent; });
                porPadre.set(r.target, g);
            });
            porPadre.forEach(function (g) {
                var ahora = g.nuevos.map(function (n) { return n.textContent; }).join('');
                if (g.nuevos.length && ahora !== g.antes) cascada(g.nuevos); // mismo contenido repintado: no animar
            });
        }).observe(document.querySelector('main, .contenedor-panel') || document.body,{ childList: true, subtree: true });
    });

    // Lo marcado con .revelar aparece al entrar en pantalla, en cascada si llegan varios a la vez
    document.addEventListener('DOMContentLoaded', function () {
        var pendientes = document.querySelectorAll('.revelar');
        if (!('IntersectionObserver' in window)) {
            pendientes.forEach(function (el) { el.classList.add('visible'); });
            return;
        }
        var io = new IntersectionObserver(function (entradas) {
            var i = 0;
            entradas.forEach(function (e) {
                if (!e.isIntersecting) return;
                e.target.style.transitionDelay = (i++ * 70) + 'ms';
                e.target.classList.add('visible');
                io.unobserve(e.target);
                // Al terminar, devolverle sus propias transiciones (las del hover)
                setTimeout(function (el) { el.classList.remove('revelar'); el.style.transitionDelay = ''; }, 700 + i * 70, e.target);
            });
        }, { threshold: 0.15 });
        pendientes.forEach(function (el) { io.observe(el); });
    });

    ['click', 'submit', 'change', 'input'].forEach(function (tipo) {
        document.addEventListener(tipo, function () { permitir(1500); }, true);
    });

    // Lo usa swipe.js al dar "me gusta" (con el botón o deslizando a la derecha).
    window.lanzarCorazones = function (origen) {
        if (reducido.matches || !origen) return;
        var r = origen.getBoundingClientRect();
        for (var i = 0; i < 8; i++) {
            var c = document.createElement('span');
            c.className = 'corazon-vuela';
            c.setAttribute('aria-hidden', 'true');
            c.innerHTML = '<i class="bi bi-heart-fill"></i>';
            c.style.left = (r.left + r.width / 2) + 'px';
            c.style.top = (r.top + r.height / 2) + 'px';
            c.style.color = COLORES[i % COLORES.length];
            c.style.setProperty('--x', Math.round(Math.random() * 160 - 80) + 'px');
            c.style.setProperty('--y', Math.round(-90 - Math.random() * 90) + 'px');
            c.style.setProperty('--giro', Math.round(Math.random() * 70 - 35) + 'deg');
            c.style.animationDelay = (i * 35) + 'ms';
            document.body.appendChild(c);
            c.addEventListener('animationend', function () { this.remove(); });
        }
    };
})();
