// Animaciones de interacción de CitaMatch: onda al pulsar y corazones al dar "me gusta".
// Si el sistema pide reducir el movimiento, no se crea ninguna.
(function () {
    var reducido = window.matchMedia('(prefers-reduced-motion: reduce)');
    var CON_ONDA = '.btn, .tarjeta-genero, .tarjeta-cancion, .nav-link:not(.nav-campana), .usuario-pill, .chat-conversacion-boton';
    var COLORES = ['#FF512F', '#DD2476', '#B81E78', '#7A1FA2'];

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

    // Lo usa swipe.js al dar "me gusta" (con el botón o deslizando a la derecha).
    window.lanzarCorazones = function (origen) {
        if (reducido.matches || !origen) return;
        var r = origen.getBoundingClientRect();
        for (var i = 0; i < 8; i++) {
            var c = document.createElement('span');
            c.className = 'corazon-vuela';
            c.setAttribute('aria-hidden', 'true');
            c.textContent = '♥';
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
