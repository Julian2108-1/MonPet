document.addEventListener('DOMContentLoaded', () => {
    const MAXIMO_FOTOS = 5;
    const TAMANO_MAXIMO = 5 * 1024 * 1024;
    const MIME_POR_EXTENSION = { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png' };

    const formulario = document.getElementById('formulario-reporte');
    const descripcion = document.getElementById('descripcion_reporte');
    const contadorDescripcion = document.querySelector('.contador-descripcion-reporte');
    const inputFotos = document.getElementById('fotos_reporte');
    const vistaPrevia = document.getElementById('vista-previa-fotos');
    const estadoFotos = document.getElementById('estado-archivos-reporte');

    if (descripcion && contadorDescripcion) {
        const actualizarContadorDescripcion = () => {
            contadorDescripcion.textContent = `${descripcion.value.length}/500`;
        };
        descripcion.addEventListener('input', actualizarContadorDescripcion);
        actualizarContadorDescripcion();
    }

    if (inputFotos && vistaPrevia) {
        let fotosSeleccionadas = Array.from(inputFotos.files || []);
        const urlsPrevias = new Set();

        const limpiarUrlsPrevias = () => {
            urlsPrevias.forEach((url) => URL.revokeObjectURL(url));
            urlsPrevias.clear();
        };

        /*
         * El selector devuelve solo la seleccion mas reciente. Se reconstruye
         * FileList desde el arreglo para que vista previa y envio queden iguales.
         */
        const sincronizarInput = () => {
            try {
                const transferencia = new DataTransfer();
                fotosSeleccionadas.forEach((archivo) => transferencia.items.add(archivo));
                inputFotos.files = transferencia.files;
                return true;
            } catch (error) {
                if (estadoFotos) {
                    estadoFotos.textContent = 'Este navegador no permite mantener varios archivos seleccionados. Actualiza el navegador e inténtalo de nuevo.';
                }
                return false;
            }
        };

        const mostrarEstadoFotos = (mensaje) => {
            if (estadoFotos) {
                estadoFotos.textContent = mensaje;
            }
        };

        const renderizarFotos = () => {
            limpiarUrlsPrevias();
            vistaPrevia.replaceChildren();
            vistaPrevia.classList.toggle('con-evidencias', fotosSeleccionadas.length > 0);

            if (!fotosSeleccionadas.length) {
                const icono = document.createElement('i');
                icono.className = 'fa-regular fa-images';
                icono.setAttribute('aria-hidden', 'true');
                const texto = document.createElement('span');
                texto.textContent = 'Las imágenes seleccionadas aparecerán aquí.';
                vistaPrevia.append(icono, texto);
                return;
            }

            const contador = document.createElement('span');
            contador.className = 'contador-evidencias-reporte';
            contador.textContent = `${fotosSeleccionadas.length} de ${MAXIMO_FOTOS} imágenes seleccionadas`;
            vistaPrevia.append(contador);

            fotosSeleccionadas.forEach((archivo, indice) => {
                const tarjeta = document.createElement('div');
                tarjeta.className = 'elemento-vista-previa-foto';

                const imagen = document.createElement('img');
                const urlTemporal = URL.createObjectURL(archivo);
                urlsPrevias.add(urlTemporal);
                imagen.src = urlTemporal;
                imagen.alt = `Vista previa: ${archivo.name}`;

                const detalles = document.createElement('span');
                detalles.className = 'detalle-vista-previa-foto';
                detalles.textContent = `${archivo.name} · ${(archivo.size / (1024 * 1024)).toFixed(2)} MB`;
                detalles.title = archivo.name;

                const quitar = document.createElement('button');
                quitar.type = 'button';
                quitar.className = 'quitar-foto-reporte';
                quitar.setAttribute('aria-label', `Quitar ${archivo.name}`);
                quitar.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
                quitar.addEventListener('click', () => {
                    // Quitar la vista previa tambien quita ese File del envio final.
                    fotosSeleccionadas.splice(indice, 1);
                    sincronizarInput();
                    renderizarFotos();
                    mostrarEstadoFotos(`Imagen eliminada. Puedes agregar otra; quedan ${MAXIMO_FOTOS - fotosSeleccionadas.length} cupos.`);
                });

                tarjeta.append(imagen, detalles, quitar);
                vistaPrevia.append(tarjeta);
            });
        };

        const claveArchivo = (archivo) => [
            archivo.name.toLocaleLowerCase(),
            archivo.size,
            archivo.lastModified,
            archivo.type.toLocaleLowerCase()
        ].join('|');

        const agregarFotos = (archivosNuevos) => {
            let agregadas = 0;
            let duplicadas = 0;
            let rechazadas = 0;
            let excedentes = 0;
            const clavesExistentes = new Set(fotosSeleccionadas.map(claveArchivo));

            // Se agregan archivos validos, sin duplicados y dentro del limite de cinco fotos.
            archivosNuevos.forEach((archivo) => {
                const extension = archivo.name.split('.').pop().toLowerCase();
                const mimeEsperado = MIME_POR_EXTENSION[extension];
                const tipoValido = mimeEsperado && (!archivo.type || archivo.type.toLowerCase() === mimeEsperado);

                if (!tipoValido || archivo.size <= 0 || archivo.size > TAMANO_MAXIMO) {
                    rechazadas += 1;
                    return;
                }

                const clave = claveArchivo(archivo);
                if (clavesExistentes.has(clave)) {
                    duplicadas += 1;
                    return;
                }

                if (fotosSeleccionadas.length >= MAXIMO_FOTOS) {
                    excedentes += 1;
                    return;
                }

                fotosSeleccionadas.push(archivo);
                clavesExistentes.add(clave);
                agregadas += 1;
            });

            const sincronizado = sincronizarInput();
            renderizarFotos();

            const mensajes = [];
            if (agregadas) mensajes.push(`${agregadas} imagen${agregadas === 1 ? '' : 'es'} agregada${agregadas === 1 ? '' : 's'}`);
            if (duplicadas) mensajes.push(`${duplicadas} duplicada${duplicadas === 1 ? '' : 's'} omitida${duplicadas === 1 ? '' : 's'}`);
            if (rechazadas) mensajes.push(`${rechazadas} archivo${rechazadas === 1 ? '' : 's'} rechazado${rechazadas === 1 ? '' : 's'} (usa JPG o PNG de hasta 5 MB)`);
            if (excedentes) mensajes.push(`límite de ${MAXIMO_FOTOS} imágenes alcanzado`);
            if (!mensajes.length) mensajes.push(`Puedes agregar hasta ${MAXIMO_FOTOS - fotosSeleccionadas.length} imágenes más`);
            if (!sincronizado) mensajes.push('No se pudo preparar la carga de archivos');
            mostrarEstadoFotos(mensajes.join('. ') + '.');
        };

        inputFotos.addEventListener('change', () => {
            agregarFotos(Array.from(inputFotos.files || []));
        });

        const zonaCarga = document.querySelector('.zona-subir-evidencias');
        if (zonaCarga) {
            zonaCarga.addEventListener('dragover', (evento) => {
                evento.preventDefault();
                zonaCarga.classList.add('arrastrando');
            });
            zonaCarga.addEventListener('dragleave', () => zonaCarga.classList.remove('arrastrando'));
            zonaCarga.addEventListener('drop', (evento) => {
                evento.preventDefault();
                zonaCarga.classList.remove('arrastrando');
                if (evento.dataTransfer) agregarFotos(Array.from(evento.dataTransfer.files || []));
            });
        }

        window.addEventListener('beforeunload', limpiarUrlsPrevias, { once: true });
        renderizarFotos();

        if (formulario) {
            formulario.addEventListener('submit', (evento) => {
                // Evita enviar si la lista visual no coincide con los archivos reales del input.
                if (fotosSeleccionadas.length > MAXIMO_FOTOS || inputFotos.files.length !== fotosSeleccionadas.length) {
                    evento.preventDefault();
                    mostrarEstadoFotos('No se pudo sincronizar la lista de imágenes. Vuelve a seleccionarlas antes de enviar.');
                }
            });
        }
    }

    const mapaElemento = document.getElementById('mapa-reporte');
    const campoLatitud = document.getElementById('latitud_reporte');
    const campoLongitud = document.getElementById('longitud_reporte');
    const botonGps = document.getElementById('usar_ubicacion_actual');
    const consentimientoCoordenadas = document.getElementById('guardar_coordenadas');
    const estadoUbicacion = document.getElementById('estado-ubicacion-reporte');
    const etiquetaCoordenadas = document.getElementById('coordenadas-mapa-reporte');
    const campoDireccion = document.getElementById('direccion_reporte');
    const campoDepartamento = document.getElementById('departamento_reporte');
    const campoMunicipio = document.getElementById('municipio_reporte');
    const campoBarrio = document.getElementById('barrio_reporte');
    const direccionesGeocodificadas = new Map();

    /*
     * Convierte un punto elegido en el mapa a una dirección aproximada en español.
     * Solo manda coordenadas al endpoint PHP interno; los datos personales no salen.
     * El servidor consulta Nominatim tras validar rangos, usar caché y limitar ritmo global.
     * El campo de dirección queda editable para que la persona corrija el resultado cercano.
     * Si hay datos de barrio, municipio o departamento, también completa esos campos.
     * Un error o punto sin resultado mantiene la dirección manual como alternativa.
     * Se usa solo después de clic o GPS; nunca se ejecuta mientras la persona escribe.
     */
    const geocodificarPunto = async (latitud, longitud) => {
        const clavePunto = `${Number(latitud).toFixed(6)},${Number(longitud).toFixed(6)}`;
        const datosCacheados = direccionesGeocodificadas.get(clavePunto);
        if (estadoUbicacion) estadoUbicacion.textContent = 'Buscando una dirección aproximada para el punto seleccionado…';
        try {
            let datos = datosCacheados;
            if (!datos) {
                const consulta = new URLSearchParams({ lat: String(latitud), lon: String(longitud) });
                const respuesta = await fetch(`../api/index.php/geocoding/reverse?${consulta.toString()}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                });
                datos = await respuesta.json();
                if (!respuesta.ok || !datos.success) throw new Error(datos.mensaje || 'No encontramos una dirección cercana.');
                direccionesGeocodificadas.set(clavePunto, datos);
            }

            if (!campoDireccion || !datos.direccion) throw new Error('No se recibió una dirección legible.');
            campoDireccion.value = datos.direccion;
            const partes = datos.direccion_partes || {};
            const municipio = partes.city || partes.town || partes.village || partes.municipality || '';
            const barrio = partes.neighbourhood || partes.suburb || parts.quarter || '';
            if (campoDepartamento && partes.state) campoDepartamento.value = partes.state;
            if (campoMunicipio && municipio) campoMunicipio.value = municipio;
            if (campoBarrio && barrio) campoBarrio.value = barrio;
            if (estadoUbicacion) estadoUbicacion.textContent = 'Dirección aproximada completada. Verifícala y edítala si hace falta; OpenStreetMap puede devolver el objeto cercano más apropiado.';
        } catch (error) {
            if (estadoUbicacion) estadoUbicacion.textContent = `${error.message || 'No se pudo obtener la dirección.'} Puedes escribirla manualmente.`;
        }
    };

    if (!mapaElemento) return;
    if (!window.L) {
        if (estadoUbicacion) estadoUbicacion.textContent = 'No se pudo cargar el mapa. Puedes completar la ubicación manualmente.';
        if (botonGps && navigator.geolocation) {
            botonGps.addEventListener('click', () => {
                botonGps.disabled = true;
                if (estadoUbicacion) estadoUbicacion.textContent = 'Solicitando permiso para obtener tu ubicación…';
                navigator.geolocation.getCurrentPosition((posicion) => {
                    campoLatitud.value = posicion.coords.latitude.toFixed(6);
                    campoLongitud.value = posicion.coords.longitude.toFixed(6);
                    if (etiquetaCoordenadas) etiquetaCoordenadas.textContent = `Punto marcado: ${campoLatitud.value}, ${campoLongitud.value}`;
                    geocodificarPunto(posicion.coords.latitude, posicion.coords.longitude);
                    botonGps.disabled = false;
                }, () => {
                    if (estadoUbicacion) estadoUbicacion.textContent = 'No se pudo obtener la ubicación. Puedes completar la dirección manualmente.';
                    botonGps.disabled = false;
                }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
            });
        }
        consentimientoCoordenadas?.addEventListener('change', () => {
            if (!consentimientoCoordenadas.checked) {
                if (campoLatitud) campoLatitud.value = '';
                if (campoLongitud) campoLongitud.value = '';
                if (etiquetaCoordenadas) etiquetaCoordenadas.textContent = 'Haz clic en el mapa para marcar el punto';
            }
        });
        return;
    }

    const centroInicial = [4.711, -74.0721];
    mapaElemento.replaceChildren();
    const mapa = L.map(mapaElemento, { zoomControl: false }).setView(centroInicial, 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>'
    }).addTo(mapa);

    let marcador = null;
    const mostrarCoordenada = (latitud, longitud, centrar = true, consultarDireccion = true) => {
        const punto = L.latLng(latitud, longitud);
        if (marcador) marcador.setLatLng(punto);
        else marcador = L.marker(punto).addTo(mapa);

        campoLatitud.value = punto.lat.toFixed(6);
        campoLongitud.value = punto.lng.toFixed(6);
        if (etiquetaCoordenadas) etiquetaCoordenadas.textContent = `Punto marcado: ${punto.lat.toFixed(5)}, ${punto.lng.toFixed(5)}`;
        if (centrar) mapa.setView(punto, Math.max(mapa.getZoom(), 15));
        if (consultarDireccion) geocodificarPunto(punto.lat, punto.lng);
    };

    const latitudGuardada = Number.parseFloat(campoLatitud?.value || '');
    const longitudGuardada = Number.parseFloat(campoLongitud?.value || '');
    if (Number.isFinite(latitudGuardada) && Number.isFinite(longitudGuardada)) {
        mostrarCoordenada(latitudGuardada, longitudGuardada, false, false);
    }

    /*
     * El mapa actualiza el punto propuesto sin dar consentimiento por si solo.
     * La casilla controla si se guarda; al desmarcarla se limpia el punto exacto.
     */
    consentimientoCoordenadas?.addEventListener('change', () => {
        if (!consentimientoCoordenadas.checked) {
            if (marcador) mapa.removeLayer(marcador);
            marcador = null;
            if (campoLatitud) campoLatitud.value = '';
            if (campoLongitud) campoLongitud.value = '';
            if (etiquetaCoordenadas) etiquetaCoordenadas.textContent = 'Haz clic en el mapa para marcar el punto';
        }
    });

    mapa.on('click', (evento) => {
        mostrarCoordenada(evento.latlng.lat, evento.latlng.lng);
    });
    document.getElementById('acercar-mapa-reporte')?.addEventListener('click', () => mapa.zoomIn());
    document.getElementById('alejar-mapa-reporte')?.addEventListener('click', () => mapa.zoomOut());

    if (botonGps) {
        botonGps.addEventListener('click', () => {
            if (!navigator.geolocation) {
                if (estadoUbicacion) estadoUbicacion.textContent = 'Este navegador no ofrece ubicación GPS. Puedes marcar el mapa o escribir la dirección.';
                return;
            }

            botonGps.disabled = true;
            if (estadoUbicacion) estadoUbicacion.textContent = 'Solicitando permiso para obtener tu ubicación…';
            navigator.geolocation.getCurrentPosition((posicion) => {
                mostrarCoordenada(posicion.coords.latitude, posicion.coords.longitude);
                if (estadoUbicacion) estadoUbicacion.textContent = 'Punto GPS obtenido. Marca la casilla si autorizas guardarlo o haz clic en el mapa para ajustarlo.';
                botonGps.disabled = false;
            }, (error) => {
                const mensajes = {
                    1: 'No se concedió permiso de ubicación. Puedes marcar el mapa o escribir la ubicación manualmente.',
                    2: 'No se pudo determinar la ubicación. Puedes marcar el mapa o escribirla manualmente.',
                    3: 'La solicitud de ubicación tardó demasiado. Inténtalo otra vez o completa la ubicación manualmente.'
                };
                if (estadoUbicacion) estadoUbicacion.textContent = mensajes[error.code] || 'No se pudo obtener la ubicación. Puedes continuar manualmente.';
                botonGps.disabled = false;
            }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
        });
    }

    document.querySelector('.boton-seleccionar-mapa')?.addEventListener('click', () => {
        if (estadoUbicacion) estadoUbicacion.textContent = 'Haz clic sobre el mapa para colocar el punto exacto del reporte.';
        mapaElemento.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    window.setTimeout(() => mapa.invalidateSize(), 0);
});
