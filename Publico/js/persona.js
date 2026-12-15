// Perfil público de otra persona: sus gustos y cuánta afinidad tiene contigo en cada categoría.
(function () {
    'use strict';

    var cont = document.getElementById('personaContenido');

    function crear(etiqueta, clase, texto) {
        var n = document.createElement(etiqueta);
        if (clase) n.className = clase;
        if (texto !== undefined && texto !== null) n.textContent = texto;
        return n;
    }

    function icono(nombre) {
        var i = crear('i', 'bi bi-' + nombre);
        i.setAttribute('aria-hidden', 'true');
        return i;
    }

    function cabecera(p) {
        var c = crear('header', 'persona-cabecera');

        var avatar = crear('span', 'persona-avatar', p.nombre.charAt(0).toUpperCase());
        avatar.setAttribute('aria-hidden', 'true');
        c.appendChild(avatar);

        var datos = crear('div', 'persona-datos');
        datos.appendChild(crear('h1', null, p.nombre));
        if (p.ubicacion) {
            var ub = crear('p', 'persona-ubicacion');
            ub.appendChild(icono('geo-alt'));
            ub.appendChild(document.createTextNode(' ' + p.ubicacion));
            datos.appendChild(ub);
        }
        var acciones = crear('div', 'persona-acciones');
        var mensaje = crear('a', 'btn btn-primary');
        mensaje.href = 'index.php?vista=chat&con=' + p.tbperfilid;
        mensaje.appendChild(icono('chat-dots'));
        mensaje.appendChild(document.createTextNode(' Enviar mensaje'));
        acciones.appendChild(mensaje);
        datos.appendChild(acciones);
        c.appendChild(datos);

        // Medidor de afinidad general
        var medidor = crear('div', 'persona-medidor');
        if (p.afinidad === null) {
            medidor.classList.add('sin-datos');
            medidor.appendChild(crear('strong', null, '—'));
            medidor.appendChild(crear('span', null, 'Aún no hay datos para comparar'));
        } else {
            medidor.style.setProperty('--valor', p.afinidad);
            medidor.appendChild(crear('strong', null, p.afinidad + '%'));
            medidor.appendChild(crear('span', null, 'de afinidad contigo'));
        }
        c.appendChild(medidor);
        return c;
    }

    function categoria(cat) {
        var s = crear('section', 'persona-categoria');
        var titulo = crear('div', 'persona-categoria-titulo');
        titulo.appendChild(crear('h2', null, cat.nombre));
        var af = cat.afinidad;
        titulo.appendChild(crear('span', 'persona-categoria-valor', af ? af.porcentaje + '% en común' : 'Sin comparar'));
        s.appendChild(titulo);

        var barra = crear('div', 'persona-barra');
        var relleno = crear('span');
        relleno.style.setProperty('--valor', af ? af.porcentaje : 0);
        barra.appendChild(relleno);
        s.appendChild(barra);

        var comunes = af ? af.comunes : [];
        if (comunes.length) {
            s.appendChild(crear('p', 'persona-comparten', 'Comparten: ' + comunes.slice(0, 4).join(', ')));
        } else if (!af && cat.gustos.length) {
            s.appendChild(crear('p', 'persona-comparten', 'Completa tus gustos de ' + cat.nombre.toLowerCase() + ' para ver qué tienen en común.'));
        }

        if (!cat.gustos.length) {
            s.appendChild(crear('p', 'persona-vacio', 'Todavía no tiene gustos de ' + cat.nombre.toLowerCase() + ' registrados.'));
            return s;
        }
        var lista = crear('ul', 'persona-gustos');
        cat.gustos.forEach(function (g) {
            var li = crear('li', comunes.indexOf(g.etiqueta) > -1 ? 'en-comun' : '');
            li.appendChild(crear('span', null, g.etiqueta));
            li.appendChild(crear('small', null, g.porcentaje + '%'));
            if (li.className) li.title = 'También te gusta';
            lista.appendChild(li);
        });
        s.appendChild(lista);
        return s;
    }

    function fotografia(f) {
        var s = crear('section', 'persona-fotografia');
        s.appendChild(crear('h2', null, 'Retos de foto'));
        if (!f) {
            s.appendChild(crear('p', 'persona-vacio', 'Todavía no ha participado en retos de foto.'));
            return s;
        }
        var dl = crear('dl');
        [['Retos', f.totalRetos], ['Podios', f.totalPodios], ['Promedio', f.promedioGeneral], ['Estilo', f.estilo || 'Libre']].forEach(function (par) {
            var d = crear('div');
            d.appendChild(crear('dt', null, par[0]));
            d.appendChild(crear('dd', null, String(par[1])));
            dl.appendChild(d);
        });
        s.appendChild(dl);
        return s;
    }

    peticion('apipersona.php?accion=getPerfil&id=' + encodeURIComponent(window.PERSONA_ID || 0))
        .then(function (res) {
            cont.innerHTML = '';
            if (!res.exito) {
                cont.appendChild(crear('p', 'persona-estado', res.mensaje || 'No se pudo cargar el perfil.'));
                return;
            }
            var p = res.data;
            document.title = 'CitaMatch - ' + p.nombre;
            cont.appendChild(cabecera(p));
            var grid = crear('div', 'persona-grid');
            p.categorias.forEach(function (c) { grid.appendChild(categoria(c)); });
            grid.appendChild(fotografia(p.fotografia));
            cont.appendChild(grid);
        })
        .catch(function () {
            cont.innerHTML = '';
            cont.appendChild(crear('p', 'persona-estado', 'Sin conexión con el servidor. Recarga la página para intentarlo de nuevo.'));
        });
})();
