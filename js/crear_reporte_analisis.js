/*
 * Gestiona la foto privada de análisis de raza por separado de las evidencias del reporte.
 * No transmite el archivo hasta que la persona pulsa Analizar y acepta el envío externo.
 * Valida especie, tipo de imagen y peso en la interfaz antes de hacer la petición AJAX.
 * El servidor vuelve a validar token, consentimiento, MIME real y tamaño del archivo.
 * Las razas recibidas se muestran como sugerencias y solo se aplican tras una acción explícita.
 * La imagen de análisis nunca se agrega al formulario principal ni a reporte_foto.
 * Los errores de configuración o del proveedor se muestran sin bloquear la creación manual.
 */
(() => {
    const formularioAnalisis = document.getElementById('form-analisis-mascota');
    const archivoAnalisis = document.getElementById('foto_analisis');
    const especieReporte = document.getElementById('especie_reporte');
    const consentimiento = document.getElementById('consentimiento-analisis-raza');
    const botonAnalizar = document.getElementById('boton-analizar-raza');
    const estadoAnalisis = document.getElementById('estado-analisis-raza');
    const listaSugerencias = document.getElementById('sugerencias-analisis-raza');
    const vistaPrevia = document.getElementById('vista-previa-analisis');
    const campoRaza = document.getElementById('raza_reporte');

    if (!formularioAnalisis || !archivoAnalisis || !especieReporte || !botonAnalizar || !campoRaza) return;

    /*
     * Recuerda qué texto se copió automáticamente para no borrar una edición manual.
     * Al cambiar foto o especie, solo limpia el valor si todavía coincide con la sugerencia.
     * La función de aplicar dispara eventos estándar para que otros controles reciban el cambio.
     * El límite coincide con maxlength del campo raza_reporte en el formulario principal.
     * Un bloqueo corto distingue la escritura automática de la edición hecha por la persona.
     * Así se conserva la libertad de corregir, reemplazar o quitar el texto sugerido.
     * La raza nunca se guarda aquí: el formulario principal sigue siendo quien la envía.
     */
    let urlVistaPrevia = '';
    let sugerenciaAutomaticaActual = '';
    let aplicandoSugerenciaAutomatica = false;

    const aplicarRaza = (nombre) => {
        const valor = nombre.trim().slice(0, 100);
        if (!valor) return;
        aplicandoSugerenciaAutomatica = true;
        campoRaza.value = valor;
        campoRaza.dispatchEvent(new Event('input', { bubbles: true }));
        campoRaza.dispatchEvent(new Event('change', { bubbles: true }));
        aplicandoSugerenciaAutomatica = false;
        sugerenciaAutomaticaActual = valor;
    };

    const quitarSugerenciaAnterior = () => {
        if (sugerenciaAutomaticaActual && campoRaza.value.trim() === sugerenciaAutomaticaActual) {
            aplicandoSugerenciaAutomatica = true;
            campoRaza.value = '';
            campoRaza.dispatchEvent(new Event('input', { bubbles: true }));
            aplicandoSugerenciaAutomatica = false;
        }
        sugerenciaAutomaticaActual = '';
    };

    campoRaza.addEventListener('input', () => {
        if (!aplicandoSugerenciaAutomatica && campoRaza.value.trim() !== sugerenciaAutomaticaActual) {
            sugerenciaAutomaticaActual = '';
        }
    });

    /*
     * Mantiene la vista previa local mientras la persona revisa la foto elegida.
     * La URL temporal se crea en el navegador y no representa una subida al servidor.
     * Al reemplazar o quitar la foto, libera la URL anterior para no retener memoria.
     * La vista previa se oculta si el archivo no parece una imagen aceptada.
     * La comprobación real de contenido se repite en el servidor antes de usar la API.
     * Cambiar de especie limpia resultados anteriores para evitar sugerencias incompatibles.
     * El campo de raza manual permanece editable en todo momento.
     */
    archivoAnalisis.addEventListener('change', () => {
        quitarSugerenciaAnterior();
        if (urlVistaPrevia) URL.revokeObjectURL(urlVistaPrevia);
        urlVistaPrevia = '';
        const archivo = archivoAnalisis.files?.[0];
        vistaPrevia.hidden = true;
        if (!archivo) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type) || archivo.size > 10 * 1024 * 1024) {
            estadoAnalisis.textContent = 'Selecciona una imagen JPG, PNG o WebP de máximo 10 MB.';
            archivoAnalisis.value = '';
            return;
        }
        urlVistaPrevia = URL.createObjectURL(archivo);
        vistaPrevia.src = urlVistaPrevia;
        vistaPrevia.hidden = false;
        estadoAnalisis.textContent = 'Foto seleccionada. La imagen solo se enviará si aceptas y pulsas Analizar foto.';
        listaSugerencias.hidden = true;
        listaSugerencias.replaceChildren();
    });

    especieReporte.addEventListener('change', () => {
        quitarSugerenciaAnterior();
        listaSugerencias.hidden = true;
        listaSugerencias.replaceChildren();
        if (estadoAnalisis) estadoAnalisis.textContent = '';
    });

    /*
     * Construye un multipart con los campos mínimos requeridos por el endpoint de razas.
     * La especie procede del selector visible y la autorización debe estar marcada.
     * La imagen se envía al proxy PHP, que agrega la clave privada del proveedor.
     * La respuesta no se guarda; se convierte en botones para que la persona elija.
     * Si el proveedor no tiene la función habilitada, se informa y se deja el formulario intacto.
     * El botón muestra progreso para evitar peticiones repetidas mientras responde el servicio.
     * La primera raza reconocible completa el campo y los botones ofrecen alternativas.
     */
    botonAnalizar.addEventListener('click', async () => {
        const archivo = archivoAnalisis.files?.[0];
        if (!archivo) {
            estadoAnalisis.textContent = 'Primero selecciona una foto para analizar.';
            archivoAnalisis.focus();
            return;
        }
        if (!['perro', 'gato'].includes(especieReporte.value)) {
            estadoAnalisis.textContent = 'Selecciona primero si el animal es perro o gato.';
            especieReporte.focus();
            return;
        }
        if (!consentimiento?.checked) {
            estadoAnalisis.textContent = 'Marca el consentimiento para enviar temporalmente la foto al servicio externo.';
            consentimiento?.focus();
            return;
        }

        const datos = new FormData(formularioAnalisis);
        datos.set('especie', especieReporte.value);
        datos.set('consentimiento_externo', '1');
        datos.set('foto_analisis', archivo, archivo.name);
        botonAnalizar.disabled = true;
        botonAnalizar.setAttribute('aria-busy', 'true');
        estadoAnalisis.textContent = 'Analizando la foto…';
        listaSugerencias.hidden = true;
        listaSugerencias.replaceChildren();

        try {
            const respuesta = await fetch('../api/razas/analizar', {
                method: 'POST',
                body: datos,
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.success) {
                throw new Error(resultado.mensaje || 'No se pudo analizar la foto. Puedes completar la raza manualmente.');
            }

            const sugerencias = (Array.isArray(resultado.sugerencias) ? resultado.sugerencias : [])
                .filter((sugerencia) => sugerencia && typeof sugerencia.nombre === 'string' && sugerencia.nombre.trim());
            if (sugerencias.length === 0) {
                estadoAnalisis.textContent = resultado.mensaje || 'No se obtuvo una sugerencia concluyente. Puedes escribir la raza manualmente.';
                return;
            }

            /*
             * Usa la primera respuesta reconocible para completar el campo que persiste en MySQL.
             * Las opciones restantes permiten corregir la elección sin volver a subir la foto.
             * El nombre se recorta al tamaño que admite el input y sigue siendo texto editable.
             * El control para quitarlo cubre el caso de quien prefiera ingresar una raza manual.
             * Si el servicio no devuelve nombres válidos, el bloque anterior deja el campo intacto.
             * No se muestra porcentaje ni se presenta el resultado como un pedigree confirmado.
             * El reporte mantiene su envío principal separado de esta solicitud temporal.
             */
            const razaDetectada = sugerencias[0].nombre.trim();
            aplicarRaza(razaDetectada);
            estadoAnalisis.textContent = `Se completó el campo de raza con “${razaDetectada}”. Puedes editarlo, elegir otra sugerencia o quitarla.`;
            sugerencias.forEach((sugerencia) => {
                if (!sugerencia || typeof sugerencia.nombre !== 'string' || !sugerencia.nombre.trim()) return;
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'boton-sugerencia-raza';
                boton.textContent = `Usar ${sugerencia.nombre}`;
                boton.addEventListener('click', () => {
                    aplicarRaza(sugerencia.nombre);
                    estadoAnalisis.textContent = `El campo de raza contiene “${sugerencia.nombre}”. Puedes editarlo antes de enviar.`;
                });
                listaSugerencias.append(boton);
            });
            const quitarBoton = document.createElement('button');
            quitarBoton.type = 'button';
            quitarBoton.className = 'boton-sugerencia-raza boton-quitar-sugerencia-raza';
            quitarBoton.textContent = 'Quitar sugerencia';
            quitarBoton.addEventListener('click', () => {
                aplicandoSugerenciaAutomatica = true;
                campoRaza.value = '';
                campoRaza.dispatchEvent(new Event('input', { bubbles: true }));
                aplicandoSugerenciaAutomatica = false;
                sugerenciaAutomaticaActual = '';
                estadoAnalisis.textContent = 'Se quitó la sugerencia. Puedes escribir la raza manualmente.';
            });
            listaSugerencias.append(quitarBoton);
            listaSugerencias.hidden = listaSugerencias.childElementCount === 0;
        } catch (error) {
            estadoAnalisis.textContent = error instanceof Error
                ? error.message
                : 'No se pudo analizar la foto. Puedes completar la raza manualmente.';
        } finally {
            botonAnalizar.disabled = false;
            botonAnalizar.removeAttribute('aria-busy');
        }
    });
})();
