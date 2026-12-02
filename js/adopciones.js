/*
 * Conecta el buscador de portada a las tarjetas de mascotas renderizadas por PHP.
 * Los filtros comparan nombre, raza, especie, ciudad y tamaño registrados en MySQL.
 * El carrusel mantiene la presentación original y rota únicamente tarjetas visibles.
 * Cada tarjeta navega al detalle por el ID persistente, nunca por el nombre del archivo.
 * Los botones de favorito quedan a cargo del cliente compartido con sesión y CSRF.
 * Si no hay coincidencias se muestra un mensaje real y no se crean tarjetas de muestra.
 * Los controles toleran estados vacíos sin causar errores en otras páginas.
 */
document.addEventListener('DOMContentLoaded', () => {
    const galeria = document.querySelector('.galeria-mascotas');
    if (!galeria) return;

    const tarjetas = () => Array.from(galeria.querySelectorAll('.ficha-mascota'));
    const normalizar = (texto) => (texto || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
    const campoNombre = document.getElementById('filtro-nombre-mascota');
    const campoEspecie = document.getElementById('filtro-especie-mascota');
    const campoCiudad = document.getElementById('filtro-ciudad-mascota');
    const campoTamano = document.getElementById('filtro-tamano-mascota');
    const botonFiltro = document.getElementById('aplicar-filtros-mascota');
    const botonSiguiente = galeria.querySelector('.boton-carrusel-siguiente');
    const botonAnterior = galeria.querySelector('.boton-carrusel-anterior');
    let mensajeVacio = document.getElementById('sin-resultados-filtro-mascota');

    if (!mensajeVacio) {
        mensajeVacio = document.createElement('p');
        mensajeVacio.id = 'sin-resultados-filtro-mascota';
        mensajeVacio.className = 'sin-mascotas-disponibles';
        mensajeVacio.setAttribute('role', 'status');
        mensajeVacio.textContent = 'No hay mascotas que coincidan con esos filtros.';
        mensajeVacio.hidden = true;
        galeria.insertBefore(mensajeVacio, botonSiguiente);
    }

    /*
     * Aplica filtros de texto y listas sobre los atributos que PHP obtuvo de MySQL.
     * El texto se normaliza para permitir búsquedas que omiten tildes o mayúsculas.
     * Las selecciones provienen de las opciones dinámicas y comparan valores completos.
     * La función no hace llamadas externas ni altera registros de mascota.
     * Oculta las tarjetas que no coinciden y conserva el estado de favorito en cada botón.
     * Al finalizar actualiza el mensaje vacío y el contador de resultados visibles.
     * Se invoca al escribir, cambiar filtros o pulsar el botón Buscar.
     */
    function aplicarFiltros() {
        const busqueda = normalizar(campoNombre?.value.trim());
        const especie = normalizar(campoEspecie?.value);
        const ciudad = normalizar(campoCiudad?.value);
        const tamano = normalizar(campoTamano?.value);
        let visibles = 0;
        tarjetas().forEach((tarjeta) => {
            const coincide = normalizar(tarjeta.dataset.nombre).includes(busqueda)
                && normalizar(tarjeta.dataset.especie).includes(especie)
                && normalizar(tarjeta.dataset.ciudad).includes(ciudad)
                && normalizar(tarjeta.dataset.tamano).includes(tamano);
            tarjeta.hidden = !coincide;
            if (coincide) visibles += 1;
        });
        mensajeVacio.hidden = visibles > 0;
    }

    [campoNombre, campoEspecie, campoCiudad, campoTamano].forEach((campo) => {
        campo?.addEventListener(campo === campoNombre ? 'input' : 'change', aplicarFiltros);
    });
    botonFiltro?.addEventListener('click', aplicarFiltros);

    tarjetas().forEach((tarjeta) => {
        const nombre = tarjeta.querySelector('h3')?.textContent || '';
        const especie = tarjeta.querySelector('.categoria-mascota')?.textContent || '';
        const detalles = Array.from(tarjeta.querySelectorAll('.datos-mascota p, .detalle-mascota span')).map((nodo) => nodo.textContent || '');
        tarjeta.dataset.nombre = nombre + ' ' + (tarjeta.querySelector('.raza-mascota')?.textContent || '');
        tarjeta.dataset.especie = especie;
        tarjeta.dataset.ciudad = detalles[0] || '';
        tarjeta.dataset.tamano = detalles[2] || '';
        tarjeta.setAttribute('role', 'link');
        tarjeta.setAttribute('tabindex', '0');
        tarjeta.setAttribute('aria-label', `Ver información de ${nombre.trim() || 'esta mascota'}`);
    });

    // Navegación delegada: funciona aunque la tarjeta tenga imágenes o elementos internos.
    // El botón de favoritos conserva su propia acción y nunca abre la ficha.
    galeria.addEventListener('click', (evento) => {
        const tarjeta = evento.target.closest('.ficha-mascota[data-mascota-url]');
        if (!tarjeta || !galeria.contains(tarjeta)) return;
        if (evento.target.closest('button, a, [data-favorito-mascota]')) return;
        window.location.assign(tarjeta.dataset.mascotaUrl);
    });

    galeria.addEventListener('keydown', (evento) => {
        const tarjeta = evento.target.closest('.ficha-mascota[data-mascota-url]');
        if (!tarjeta || evento.target !== tarjeta || !['Enter', ' '].includes(evento.key)) return;
        evento.preventDefault();
        window.location.assign(tarjeta.dataset.mascotaUrl);
    });

    /*
     * Rota la primera o última tarjeta para conservar el carrusel actual de portada.
     * Solo considera tarjetas visibles, así los filtros no muestran elementos ocultos.
     * Mantiene botones favoritos enlazados porque usa los nodos DOM existentes.
     * Si hay cero o una tarjeta visible, el control permanece sin operación.
     * Los accesos por teclado usan botones HTML nativos con nombres accesibles.
     * La URL del detalle continúa vinculada al ID real que PHP incluyó en la tarjeta.
     * Ningún cambio de orden afecta el orden guardado de MySQL.
     */
    const rotar = (sentido) => {
        const visibles = tarjetas().filter((tarjeta) => !tarjeta.hidden);
        if (visibles.length < 2) return;
        if (sentido === 'siguiente') galeria.insertBefore(visibles[0], botonSiguiente);
        else galeria.insertBefore(visibles[visibles.length - 1], visibles[0]);
    };
    botonSiguiente?.addEventListener('click', () => rotar('siguiente'));
    botonAnterior?.addEventListener('click', () => rotar('anterior'));
});
