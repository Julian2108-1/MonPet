/*
 * Consulta razas mediante el proxy PHP de MonPet, que conserva privadas las claves.
 * La especie seleccionada determina cuál de las dos API se consulta.
 * Las listas se conservan en memoria durante esta visita para evitar GET repetidos.
 * El buscador filtra nombres y temperamentos recibidos, sin completar campos ausentes.
 * El detalle carga características y recomendaciones únicamente bajo demanda.
 * Todo texto externo se inserta con textContent para evitar inyección de HTML.
 * La interfaz informa carga, errores, respuesta vacía y disponibilidad de funciones.
 */
document.addEventListener('DOMContentLoaded', () => {
    const selectorEspecie = document.getElementById('especie-consejos');
    const campoBusqueda = document.getElementById('buscar-raza-consejos');
    const limpiarBusqueda = document.getElementById('limpiar-busqueda-consejos');
    const estado = document.getElementById('estado-catalogo-consejos');
    const contenedor = document.getElementById('tarjetas-razas-consejos');
    const dialogo = document.getElementById('detalle-raza-consejos');
    const contenidoDetalle = document.getElementById('contenido-detalle-raza');
    const cerrarDetalle = document.getElementById('cerrar-detalle-raza');
    if (!selectorEspecie || !campoBusqueda || !estado || !contenedor || !dialogo || !contenidoDetalle) return;

    const listasPorEspecie = new Map();
    let secuenciaConsulta = 0;
    const textoSeguro = (valor) => String(valor ?? '').trim();
    const mostrarEstado = (mensaje, clase = '') => {
        estado.textContent = mensaje;
        estado.className = `estado-catalogo-consejos ${clase}`.trim();
        estado.hidden = false;
    };

    /*
     * Dibuja una tarjeta solo a partir de una raza devuelta por el proxy.
     * Las características opcionales vacías se omiten, no se reemplazan por ejemplos.
     * La imagen remota solo se enlaza si usa HTTPS y cae fuera del flujo cuando falla.
     * Los identificadores y nombres quedan como dataset escapado por el DOM.
     * El botón abre el endpoint de detalle con especie e ID validados en PHP.
     * El contenido textual usa textContent para respetar la frontera del proveedor.
     * La función retorna el elemento listo para insertar en el catálogo.
     */
    function crearTarjeta(raza) {
        const tarjeta = document.createElement('article');
        tarjeta.className = 'tarjeta-raza-consejos';
        tarjeta.dataset.nombre = textoSeguro(raza.nombre);
        tarjeta.dataset.temperamento = textoSeguro(raza.temperamento);

        const imagen = document.createElement('img');
        const imagenUrl = textoSeguro(raza.imagen);
        if (imagenUrl.startsWith('https://')) {
            imagen.src = imagenUrl;
            imagen.alt = `Fotografía de ${textoSeguro(raza.nombre)}`;
            imagen.loading = 'lazy';
            imagen.addEventListener('error', () => imagen.remove(), { once: true });
        } else {
            imagen.remove();
        }

        const texto = document.createElement('div');
        texto.className = 'texto-tarjeta-raza';
        const titulo = document.createElement('h3');
        titulo.textContent = textoSeguro(raza.nombre) || 'Raza sin nombre';
        texto.append(titulo);
        const rasgos = [
            ['Temperamento', raza.temperamento],
            ['Peso', raza.peso],
            ['Esperanza de vida', raza.esperanza_vida]
        ];
        rasgos.forEach(([etiqueta, valor]) => {
            if (!textoSeguro(valor)) return;
            const detalle = document.createElement('p');
            const fuerte = document.createElement('strong');
            fuerte.textContent = `${etiqueta}: `;
            detalle.append(fuerte, document.createTextNode(textoSeguro(valor)));
            texto.append(detalle);
        });
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'boton-detalle-raza';
        boton.textContent = 'Ver características y cuidados';
        boton.addEventListener('click', () => cargarDetalleRaza(raza));
        texto.append(boton);
        tarjeta.append(imagen, texto);
        return tarjeta;
    }

    /*
     * Presenta el subconjunto que coincide con el nombre o temperamento consultado.
     * El filtrado es local porque el catálogo de esta especie ya se descargó en memoria.
     * Una búsqueda sin coincidencias informa el resultado sin inventar razas.
     * La selección de especie inicia una carga nueva y reemplaza solamente el catálogo.
     * Los resultados permanecen en orden de la API para no crear una clasificación falsa.
     * El estado de carga sigue visible durante la primera consulta al proveedor.
     * Se reutiliza el arreglo temporal para reducir solicitudes repetidas.
     */
    function renderizarCatalogo() {
        const especie = selectorEspecie.value;
        const texto = campoBusqueda.value.trim().toLocaleLowerCase();
        const razas = listasPorEspecie.get(especie) || [];
        const filtradas = razas.filter((raza) => `${raza.nombre || ''} ${raza.temperamento || ''}`.toLocaleLowerCase().includes(texto));
        contenedor.replaceChildren(...filtradas.map(crearTarjeta));
        if (!razas.length) {
            mostrarEstado('La API no devolvió razas para esta especie.', 'sin-resultados');
            return;
        }
        mostrarEstado(filtradas.length ? `${filtradas.length} razas disponibles en esta respuesta.` : 'No encontramos razas que coincidan con tu búsqueda.', filtradas.length ? '' : 'sin-resultados');
    }

    /*
     * Descarga el catálogo de una sola especie usando la ruta PHP interna.
     * Se valida el estado HTTP y el formato JSON antes de acceder a sus razas.
     * Una consulta más nueva invalida respuestas antiguas para evitar mezclar especies.
     * El mensaje del servidor se muestra cuando faltan claves o existe un fallo API.
     * Si no hay resultados, el panel informa vacío y no crea tarjetas ficticias.
     * El arreglo recibido se conserva por especie mientras la página siga abierta.
     * Las claves API no se exponen en la URL ni en el código del navegador.
     */
    async function cargarCatalogo() {
        const especie = selectorEspecie.value;
        const turno = ++secuenciaConsulta;
        contenedor.replaceChildren();
        mostrarEstado(`Cargando razas de ${especie === 'perro' ? 'perros' : 'gatos'}...`, 'cargando');
        if (listasPorEspecie.has(especie)) {
            renderizarCatalogo();
            return;
        }
        try {
            const respuesta = await fetch(`../api/index.php/razas?especie=${encodeURIComponent(especie)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const resultado = await respuesta.json();
            if (turno !== secuenciaConsulta) return;
            if (!respuesta.ok || !resultado.success) throw new Error(resultado.mensaje || 'No se pudo consultar el catálogo de razas.');
            listasPorEspecie.set(especie, Array.isArray(resultado.razas) ? resultado.razas : []);
            if (!listasPorEspecie.get(especie).length) {
                contenedor.replaceChildren();
                mostrarEstado('La API no devolvió razas para esta especie.', 'sin-resultados');
                return;
            }
            renderizarCatalogo();
        } catch (error) {
            if (turno !== secuenciaConsulta) return;
            contenedor.replaceChildren();
            mostrarEstado(error.message || 'No se pudo conectar con el servicio de razas. Puedes intentarlo más tarde.', 'error');
        }
    }

    /*
     * Abre información de una raza al seleccionar su botón de detalle.
     * La consulta utiliza el ID de raza y la especie que ya validó el catálogo.
     * Los datos generales vacíos se omiten en lugar de inferir rasgos de la raza.
     * Los consejos de salud solo aparecen cuando el endpoint de la cuenta los devuelve.
     * Si la función no está habilitada, las características disponibles siguen visibles.
     * El diálogo puede cerrarse con el botón, Escape o el método nativo del navegador.
     * Ningún detalle modifica información de MonPet ni sustituye una consulta veterinaria.
     */
    async function cargarDetalleRaza(razaLista) {
        contenidoDetalle.replaceChildren();
        const cargando = document.createElement('p');
        cargando.textContent = 'Consultando los detalles de la raza...';
        contenidoDetalle.append(cargando);
        dialogo.showModal();
        try {
            const especie = selectorEspecie.value;
            const url = `../api/index.php/razas/detalle?especie=${encodeURIComponent(especie)}&id=${encodeURIComponent(razaLista.id)}`;
            const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.success) throw new Error(resultado.mensaje || 'No se pudo cargar el detalle de esta raza.');
            dibujarDetalle(resultado.raza || razaLista, especie);
        } catch (error) {
            contenidoDetalle.replaceChildren();
            const titulo = document.createElement('h2');
            titulo.textContent = textoSeguro(razaLista.nombre) || 'Detalle de raza';
            const mensaje = document.createElement('p');
            mensaje.textContent = error.message || 'No se pudo consultar la información detallada.';
            contenidoDetalle.append(titulo, mensaje);
        }
    }

    function dibujarDetalle(raza, especie) {
        contenidoDetalle.replaceChildren();
        const titulo = document.createElement('h2');
        titulo.id = 'titulo-detalle-raza';
        titulo.textContent = textoSeguro(raza.nombre) || 'Detalle de raza';
        const marca = document.createElement('p');
        marca.className = 'etiqueta-especie-detalle';
        marca.textContent = especie === 'perro' ? 'Perro' : 'Gato';
        contenidoDetalle.append(titulo, marca);
        const imagenUrl = textoSeguro(raza.imagen);
        if (imagenUrl.startsWith('https://')) {
            const imagen = document.createElement('img');
            imagen.src = imagenUrl;
            imagen.alt = `Fotografía de ${textoSeguro(raza.nombre)}`;
            contenidoDetalle.append(imagen);
        }
        const campos = [
            ['Descripción', raza.descripcion], ['Características físicas', raza.altura], ['Peso aproximado', raza.peso],
            ['Esperanza de vida', raza.esperanza_vida], ['Temperamento', raza.temperamento], ['Actividad', raza.actividad],
            ['Higiene', raza.higiene], ['Origen', raza.origen], ['Grupo', raza.grupo], ['Inteligencia', raza.inteligencia],
            ['Adaptabilidad', raza.adaptabilidad], ['Historia', raza.historia]
        ];
        const lista = document.createElement('dl');
        campos.forEach(([etiqueta, valor]) => {
            if (!textoSeguro(valor)) return;
            const termino = document.createElement('dt');
            termino.textContent = etiqueta;
            const definicion = document.createElement('dd');
            definicion.textContent = textoSeguro(valor);
            lista.append(termino, definicion);
        });
        contenidoDetalle.append(lista);
        if (Array.isArray(raza.consejos) && raza.consejos.length) {
            const tituloConsejos = document.createElement('h3');
            tituloConsejos.textContent = 'Recomendaciones de cuidado disponibles';
            const listaConsejos = document.createElement('ul');
            raza.consejos.forEach((consejo) => {
                const textoConsejo = typeof consejo === 'string' ? consejo : (consejo?.tip || consejo?.description || consejo?.title || consejo?.text || '');
                if (!textoSeguro(textoConsejo)) return;
                const elemento = document.createElement('li');
                elemento.textContent = textoSeguro(textoConsejo);
                listaConsejos.append(elemento);
            });
            if (listaConsejos.childElementCount) contenidoDetalle.append(tituloConsejos, listaConsejos);
        }
        const aviso = document.createElement('p');
        aviso.className = 'nota-detalle-raza';
        aviso.textContent = 'Las características dependen de los datos disponibles en el proveedor y no sustituyen la valoración individual de un veterinario.';
        contenidoDetalle.append(aviso);
    }

    selectorEspecie.addEventListener('change', () => { campoBusqueda.value = ''; cargarCatalogo(); });
    campoBusqueda.addEventListener('input', renderizarCatalogo);
    limpiarBusqueda?.addEventListener('click', () => { campoBusqueda.value = ''; renderizarCatalogo(); campoBusqueda.focus(); });
    cerrarDetalle?.addEventListener('click', () => dialogo.close());
    dialogo.addEventListener('click', (evento) => { if (evento.target === dialogo) dialogo.close(); });
    cargarCatalogo();
});
