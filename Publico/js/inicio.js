// Portada del Inicio: columnas de carátulas reales del catálogo que se desplazan despacio.
document.addEventListener('DOMContentLoaded', () => {
    const cont = document.getElementById('portadaDiscos');
    if (!cont) return;

    peticion('apicancion.php?accion=getCanciones').then(res => {
        if (!res.exito) return;
        const ids = res.data
            .map(c => (c.tbcancionurl.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/) || [])[1])
            .filter(Boolean)
            .sort(() => Math.random() - 0.5)
            .slice(0, 18);
        if (ids.length < 6) return;

        for (let col = 0; col < 3; col++) {
            const columna = document.createElement('div');
            columna.className = 'disco-columna';
            const propias = ids.filter((_, i) => i % 3 === col);
            // Se repite la lista para que el desplazamiento no tenga cortes
            propias.concat(propias).forEach(id => {
                const img = document.createElement('img');
                img.src = `https://img.youtube.com/vi/${id}/mqdefault.jpg`;
                img.alt = '';
                img.loading = 'lazy';
                columna.appendChild(img);
            });
            cont.appendChild(columna);
        }
    });
});
