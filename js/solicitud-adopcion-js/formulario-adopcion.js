/* =========================================================
   MONPET | FORMULARIO DE ADOPCION POR ETAPAS
   ========================================================= */

document.addEventListener("DOMContentLoaded", () => {
    const formulario = document.getElementById("form-crear");
    if (!formulario) return;

    const contenedoresEtapa = Array.from(
        formulario.querySelectorAll(".contenido-etapa-formulario[data-etapa]")
    );

    const indicadores = Array.from(
        document.querySelectorAll(".indicador-etapas-adopcion .etapa-formulario")
    );

    const botonCancelar = document.getElementById("btn-cancelar");
    const enlaceAnterior = document.getElementById("btn-anterior");
    const botonContinuar = document.getElementById("btn-continuar");
    const campoMotivacion = document.getElementById("motivacion-adopcion");
    const campoBarrio = document.getElementById("barrio");
    const listaBarrios = document.getElementById("lista-barrios");
    const estadoConfirmacion = document.getElementById("estado-confirmacion");
    const formularioAutenticado = formulario.dataset.autenticado === "1";
    const grupoConvivencia = document.getElementById("grupo-convivencia-confirmada");
    const grupoEdadesNinos = document.getElementById("grupo-edades-ninos");
    const grupoDescripcionEspacio = document.getElementById("grupo-descripcion-espacio");

    // Carga de documentos (opcional, por ahora solo en el navegador).
    const zonaDocumentos = document.getElementById("zona-documentos");
    const inputDocumentos = document.getElementById("documentos-adopcion");
    const botonSeleccionarDocumentos = document.getElementById("btn-seleccionar-documentos");
    const listaDocumentos = document.getElementById("lista-documentos");

    const MAXIMO_ARCHIVOS = 3;
    const MAXIMO_PESO = 5 * 1024 * 1024; // 5 MB por archivo.
    const EXTENSIONES_PERMITIDAS = new Set(["pdf", "jpg", "jpeg", "png"]);
    let archivosSeleccionados = [];

    /*
     * Muestra las preguntas condicionales y desactiva sus campos ocultos.
     * Alergias o bebés abren la confirmación de convivencia con la mascota.
     * La edad de los niños solo se solicita cuando se responde que sí hay niños.
     * La descripción del espacio se pide solo cuando se declaran zonas adecuadas.
     * Al ocultar cada grupo se deshabilitan sus radios y textos para no enviar basura.
     * La validación del navegador y la del procesador aplican las mismas condiciones.
     * El comportamiento conserva las respuestas relacionadas entre sí y sin ambigüedad.
     */
    function actualizarPreguntasCondicionales() {
        const mostrarConvivencia = formulario.querySelector('[name="hay_alergias_o_bebes"]:checked')?.value === "si";
        const mostrarEdades = formulario.querySelector('[name="hay_ninos"]:checked')?.value === "si";
        const mostrarEspacio = formulario.querySelector('[name="espacios_adecuados"]:checked')?.value === "si";
        [[grupoConvivencia, mostrarConvivencia, "convivencia_confirmada"], [grupoEdadesNinos, mostrarEdades, null], [grupoDescripcionEspacio, mostrarEspacio, null]]
            .forEach(([grupo, mostrar, nombreRadio]) => {
                if (!grupo) return;
                grupo.hidden = !mostrar;
                grupo.querySelectorAll("input, textarea").forEach((campo) => {
                    campo.disabled = !mostrar;
                    if (nombreRadio && campo.type === "radio") campo.required = mostrar;
                    if (campo.id === "edades-ninos" || campo.id === "descripcion-espacio") campo.required = mostrar;
                });
            });
    }
    formulario.querySelectorAll('[name="hay_alergias_o_bebes"], [name="hay_ninos"], [name="espacios_adecuados"]').forEach((campo) => campo.addEventListener("change", actualizarPreguntasCondicionales));
    actualizarPreguntasCondicionales();

    /*
     * Conserva cédula y recibo en controles distintos con límites independientes.
     * El navegador revisa extensión, MIME declarado y tamaño para orientar al usuario.
     * El nombre y formato se muestran al lado del campo que corresponde a ese documento.
     * Los botones de quitar limpian el input y dejan seleccionarlo de nuevo.
     * Una selección inválida se borra inmediatamente y mantiene el campo como obligatorio.
     * El servidor vuelve a verificar MIME real, firma, tamaño y carga HTTP recibida.
     * La interfaz no considera el archivo guardado hasta que PHP confirme la solicitud.
     */
    [["documento-identidad", "nombre-documento-identidad", "quitar-documento-identidad"], ["recibo-servicio", "nombre-recibo-servicio", "quitar-recibo-servicio"]].forEach(([idInput, idEstado, idQuitar]) => {
        const input = document.getElementById(idInput);
        const estado = document.getElementById(idEstado);
        const quitar = document.getElementById(idQuitar);
        if (!input || !estado || !quitar) return;
        const actualizar = () => {
            const archivo = input.files?.[0];
            if (!archivo) {
                estado.textContent = "PDF, JPG o PNG · máximo 10 MB";
                quitar.hidden = true;
                return;
            }
            const extension = archivo.name.split(".").pop().toLowerCase();
            const mimeAceptado = new Set(["application/pdf", "image/jpeg", "image/png"]);
            if (!new Set(["pdf", "jpg", "jpeg", "png"]).has(extension) || (archivo.type && !mimeAceptado.has(archivo.type)) || archivo.size <= 0 || archivo.size > 10 * 1024 * 1024) {
                input.value = "";
                estado.textContent = "Formato no válido o archivo mayor a 10 MB. Elige PDF, JPG o PNG.";
                quitar.hidden = true;
                return;
            }
            estado.textContent = `${archivo.name} · ${extension.toUpperCase()} · ${(archivo.size / (1024 * 1024)).toFixed(2)} MB`;
            quitar.hidden = false;
        };
        input.addEventListener("change", actualizar);
        quitar.addEventListener("click", () => { input.value = ""; actualizar(); invalidarAceptacion(); });
    });

    if (!botonCancelar || !botonContinuar || contenedoresEtapa.length === 0) {
        console.error("MonPet: faltan elementos necesarios del formulario por etapas.");
        return;
    }

    let etapaActual = 1;
    let terminosAceptados = false;

    /* -----------------------------------------------------
       Mostrar una etapa y actualizar el indicador.
       Solo se muestra un enlace discreto para volver y un
       unico boton principal para avanzar.
       ----------------------------------------------------- */
    function mostrarEtapa(numero) {
        etapaActual = numero;

        contenedoresEtapa.forEach((contenedor) => {
            const corresponde = Number(contenedor.dataset.etapa) === numero;
            contenedor.hidden = !corresponde;
            contenedor.setAttribute("aria-hidden", String(!corresponde));
        });

        indicadores.forEach((indicador, indice) => {
            const numeroEtapa = indice + 1;
            const activa = numeroEtapa === numero;
            const completada = numeroEtapa < numero;

            indicador.classList.toggle("etapa-activa", activa);
            indicador.classList.toggle("etapa-completada", completada);

            if (activa) {
                indicador.setAttribute("aria-current", "step");
            } else {
                indicador.removeAttribute("aria-current");
            }
        });

        // El enlace Anterior aparece desde la segunda etapa.
        if (enlaceAnterior) {
            enlaceAnterior.hidden = numero === 1;
            enlaceAnterior.setAttribute("aria-hidden", String(numero === 1));
        }

        // Hay un solo boton principal de navegacion.
        botonContinuar.textContent = numero === 4
            ? (terminosAceptados ? "Condiciones aceptadas" : "Aceptar términos y continuar")
            : "Siguiente";
        botonContinuar.disabled = numero === 4 && terminosAceptados;

        if (estadoConfirmacion) {
            estadoConfirmacion.hidden = !terminosAceptados;
        }

        const etapaVisible = formulario.querySelector(
            `.contenido-etapa-formulario[data-etapa="${numero}"]`
        );
        const primerCampo = etapaVisible?.querySelector(
            'input:not([disabled]), select:not([disabled]), textarea:not([disabled])'
        );

        if (primerCampo) {
            primerCampo.focus({ preventScroll: true });
        }
    }

    /* -----------------------------------------------------
       Encontrar el primer campo invalido de la etapa actual.
       ----------------------------------------------------- */
    function obtenerPrimerCampoInvalido(numero) {
        const contenedor = formulario.querySelector(
            `.contenido-etapa-formulario[data-etapa="${numero}"]`
        );

        if (!contenedor) return null;

        if (numero === 3 && campoMotivacion) {
            const cantidad = campoMotivacion.value.trim().length;
            campoMotivacion.setCustomValidity(
                cantidad > 0 && cantidad < 30
                    ? "Escribe al menos 30 caracteres para continuar."
                    : ""
            );
        }

        const campos = Array.from(
            contenedor.querySelectorAll("input, select, textarea")
        ).filter((campo) => !campo.disabled);

        return campos.find((campo) => !campo.checkValidity()) || null;
    }

    /* -----------------------------------------------------
       Se muestra al intentar avanzar con campos pendientes
       o con una motivacion menor a 30 caracteres.
       ----------------------------------------------------- */
    async function mostrarAlertaCamposIncompletos(campoInvalido) {
        const motivacionCorta = campoInvalido === campoMotivacion &&
            campoMotivacion.value.trim().length < 30;

        const mensaje = motivacionCorta
            ? "La motivación debe tener al menos 30 caracteres."
            : "Debes completar los campos obligatorios de esta etapa antes de continuar.";

        if (window.Swal) {
            await Swal.fire({
                title: "¡Te faltan campos!",
                html: `
                    <img
                        src="../img/perrito_enojado_animado_mejorado.svg"
                        alt="Mascota animada indicando que faltan datos"
                        style="display:block; width:min(190px, 65vw); height:auto; margin:0 auto 14px;"
                    >
                    <p class="texto-alerta">${mensaje}</p>
                `,
                confirmButtonText: "Revisar campos",
                confirmButtonColor: "#8054c7",
                width: 460,
                padding: "24px",
                customClass: {
                    title: "titulo-alerta-campos",
                    htmlContainer: "contenido-alerta",
                    confirmButton: "boton-alerta"
                }
            });
        } else {
            window.alert(mensaje);
        }

        if (campoInvalido) {
            campoInvalido.scrollIntoView({ behavior: "smooth", block: "center" });
            campoInvalido.focus({ preventScroll: true });
        }
    }

    /*
     * Administra hasta tres archivos opcionales de tipo PDF, JPG, JPEG o PNG.
     * El navegador conserva los archivos en el input multipart de esta solicitud.
     * La lista permite retirar un adjunto antes de enviar la etapa final del formulario.
     * Cada documento opcional está limitado a cinco megabytes en esta interfaz.
     * El procesador PHP vuelve a validar firma, MIME, cantidad y tamaño antes de guardar.
     * Los documentos obligatorios de identidad y recibo usan controles separados.
     * La confirmación final explica que los adjuntos viajarán al servidor para revisión.
     */
    function obtenerExtension(nombreArchivo) {
        const partes = nombreArchivo.toLowerCase().split(".");
        return partes.length > 1 ? partes.pop() : "";
    }

    function formatearPeso(bytes) {
        if (bytes < 1024 * 1024) {
            return `${(bytes / 1024).toFixed(0)} KB`;
        }
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    function sincronizarInputDocumentos() {
        if (!inputDocumentos || typeof DataTransfer === "undefined") return;

        try {
            const transferencia = new DataTransfer();
            archivosSeleccionados.forEach((archivo) => transferencia.items.add(archivo));
            inputDocumentos.files = transferencia.files;
        } catch (error) {
            console.warn("MonPet: no fue posible sincronizar la lista de documentos.", error);
        }
    }

    function renderizarListaDocumentos() {
        if (!listaDocumentos) return;

        listaDocumentos.replaceChildren();

        if (archivosSeleccionados.length === 0) {
            const vacio = document.createElement("li");
            vacio.className = "documentos-sin-seleccionar";
            vacio.textContent = "Todavía no has seleccionado documentos.";
            listaDocumentos.appendChild(vacio);
            return;
        }

        archivosSeleccionados.forEach((archivo, indice) => {
            const elemento = document.createElement("li");
            elemento.className = "archivo-seleccionado";

            const informacion = document.createElement("div");
            informacion.className = "informacion-archivo";

            const icono = document.createElement("i");
            icono.className = "fa-regular fa-file-lines icono-archivo";
            icono.setAttribute("aria-hidden", "true");

            const texto = document.createElement("div");
            texto.className = "texto-archivo";

            const nombre = document.createElement("strong");
            nombre.textContent = archivo.name;
            nombre.title = archivo.name;

            const peso = document.createElement("span");
            peso.textContent = formatearPeso(archivo.size);

            texto.append(nombre, peso);
            informacion.append(icono, texto);

            const quitar = document.createElement("button");
            quitar.type = "button";
            quitar.className = "quitar-archivo";
            quitar.setAttribute("aria-label", `Quitar ${archivo.name}`);
            quitar.title = "Quitar archivo";
            quitar.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
            quitar.addEventListener("click", () => {
                archivosSeleccionados.splice(indice, 1);
                sincronizarInputDocumentos();
                renderizarListaDocumentos();
            });

            elemento.append(informacion, quitar);
            listaDocumentos.appendChild(elemento);
        });
    }

    async function mostrarAvisoDocumentos(mensajes) {
        if (!mensajes.length) return;

        const texto = mensajes.join("\n");
        if (window.Swal) {
            await Swal.fire({
                icon: "warning",
                title: "Algunos archivos no se agregaron",
                text: texto,
                confirmButtonText: "Entendido",
                confirmButtonColor: "#8054c7"
            });
        } else {
            window.alert(texto);
        }
    }

    async function agregarDocumentos(archivos) {
        const mensajes = [];

        Array.from(archivos).forEach((archivo) => {
            const extension = obtenerExtension(archivo.name);

            if (!EXTENSIONES_PERMITIDAS.has(extension)) {
                mensajes.push(`${archivo.name}: formato no permitido.`);
                return;
            }

            if (archivo.size > MAXIMO_PESO) {
                mensajes.push(`${archivo.name}: supera el máximo de 5 MB.`);
                return;
            }

            const duplicado = archivosSeleccionados.some((existente) =>
                existente.name === archivo.name &&
                existente.size === archivo.size &&
                existente.lastModified === archivo.lastModified
            );

            if (duplicado) return;

            if (archivosSeleccionados.length >= MAXIMO_ARCHIVOS) {
                mensajes.push(`Solo puedes adjuntar hasta ${MAXIMO_ARCHIVOS} archivos.`);
                return;
            }

            archivosSeleccionados.push(archivo);
        });

        sincronizarInputDocumentos();
        renderizarListaDocumentos();
        await mostrarAvisoDocumentos(mensajes);
    }

    if (inputDocumentos && botonSeleccionarDocumentos) {
        botonSeleccionarDocumentos.addEventListener("click", () => {
            inputDocumentos.click();
        });

        inputDocumentos.addEventListener("change", async () => {
            const seleccionados = Array.from(inputDocumentos.files || []);
            await agregarDocumentos(seleccionados);
        });
    }

    if (zonaDocumentos) {
        ["dragenter", "dragover"].forEach((tipoEvento) => {
            zonaDocumentos.addEventListener(tipoEvento, (evento) => {
                evento.preventDefault();
                evento.stopPropagation();
                zonaDocumentos.classList.add("zona-documentos-activa");
            });
        });

        ["dragleave", "dragend"].forEach((tipoEvento) => {
            zonaDocumentos.addEventListener(tipoEvento, (evento) => {
                evento.preventDefault();
                zonaDocumentos.classList.remove("zona-documentos-activa");
            });
        });

        zonaDocumentos.addEventListener("drop", async (evento) => {
            evento.preventDefault();
            evento.stopPropagation();
            zonaDocumentos.classList.remove("zona-documentos-activa");

            if (evento.dataTransfer?.files?.length) {
                await agregarDocumentos(evento.dataTransfer.files);
            }
        });
    }

    renderizarListaDocumentos();

    /* -----------------------------------------------------
       Construir el resumen final de manera segura con textContent.
       ----------------------------------------------------- */
    function obtenerValor(selector) {
        const campo = formulario.querySelector(selector);
        return campo ? campo.value.trim() : "";
    }

    function escribirResumen(id, valor) {
        const destino = document.getElementById(id);
        if (destino) destino.textContent = valor || "No diligenciado";
    }

    function actualizarResumen() {
        const opcionDocumento = formulario.querySelector("#tipo_documento option:checked");
        const opcionComuna = formulario.querySelector("#comunas-select option:checked");
        const opcionVivienda = formulario.querySelector("#tipo-vivienda option:checked");
        const opcionTenencia = formulario.querySelector("#tenencia-vivienda option:checked");
        const respuesta = (nombre) => formulario.querySelector(`[name="${nombre}"]:checked`)?.value === "si" ? "Sí" : (formulario.querySelector(`[name="${nombre}"]:checked`)?.value === "no" ? "No" : "No aplica");

        const tipoDocumento = opcionDocumento && opcionDocumento.value
            ? opcionDocumento.textContent.trim()
            : "";
        const comuna = opcionComuna && opcionComuna.value
            ? opcionComuna.textContent.trim()
            : "";

        escribirResumen("resumen-nombre", obtenerValor("#nombre-completo"));
        escribirResumen("resumen-correo", obtenerValor("#correo-electronico"));
        escribirResumen("resumen-telefono", obtenerValor("#telefono-contacto"));
        escribirResumen(
            "resumen-documento",
            `${obtenerValor("#numero-documento")}`.trim()
        );
        escribirResumen("resumen-comuna", comuna);
        escribirResumen("resumen-barrio", obtenerValor("#barrio"));
        escribirResumen("resumen-direccion", obtenerValor("#direccion-completa"));
        escribirResumen("resumen-ciudad", obtenerValor("#ciudad"));
        escribirResumen("resumen-tipo-vivienda", opcionVivienda?.value ? opcionVivienda.textContent.trim() : "");
        escribirResumen("resumen-tenencia", opcionTenencia?.value === "propia" ? "Propia" : (opcionTenencia?.value === "arriendo" ? "En arriendo" : ""));
        escribirResumen("resumen-convivientes", obtenerValor("#convivientes"));
        escribirResumen("resumen-alergias", respuesta("hay_alergias_o_bebes"));
        escribirResumen("resumen-convivencia", respuesta("convivencia_confirmada"));
        escribirResumen("resumen-autorizacion", respuesta("autorizacion_mascotas"));
        escribirResumen("resumen-acuerdo", respuesta("acuerdo_familiar"));
        escribirResumen("resumen-ninos", respuesta("hay_ninos") + (obtenerValor("#edades-ninos") ? ` · ${obtenerValor("#edades-ninos")}` : ""));
        escribirResumen("resumen-espacios", respuesta("espacios_adecuados") + (obtenerValor("#descripcion-espacio") ? ` · ${obtenerValor("#descripcion-espacio")}` : ""));
        escribirResumen("resumen-redes", obtenerValor("#redes-sociales"));
        escribirResumen("resumen-motivacion", obtenerValor("#motivacion-adopcion"));
        escribirResumen("resumen-identidad", document.getElementById("documento-identidad")?.files?.[0]?.name || "Cédula sin seleccionar");
        escribirResumen("resumen-recibo", document.getElementById("recibo-servicio")?.files?.[0]?.name || "Recibo sin seleccionar");
        escribirResumen(
            "resumen-documentos",
            archivosSeleccionados.length
                ? archivosSeleccionados.map((archivo) => archivo.name).join(", ")
                : "No adjuntaste documentos"
        );
    }

    /* -----------------------------------------------------
       Mostrar términos y política de privacidad.
       ----------------------------------------------------- */
    async function solicitarAceptacion() {
        if (!window.Swal) {
            window.alert("No se pudo cargar la ventana de confirmación. Verifica la conexión de SweetAlert2.");
            return;
        }

        const resultado = await Swal.fire({
            width: 680,
            padding: "28px",
            customClass: {
                popup: "ventana-confirmacion-monpet",
                title: "titulo-confirmacion-monpet",
                htmlContainer: "contenido-confirmacion-monpet",
                confirmButton: "boton-confirmar-monpet",
                cancelButton: "boton-cancelar-monpet"
            },
            title: "Confirma tu solicitud",
            icon: "question",
            iconColor: "#8054c7",
            html: `
                <p>Antes de continuar, lee y acepta las siguientes condiciones.</p>

                <label class="opcion-confirmacion-monpet">
                    <input type="checkbox" id="aceptar-terminos">
                    <span class="informacion-confirmacion">
                        <strong>Acepto los términos y condiciones.</strong><br>
                        Declaro que he leído y acepto las condiciones aplicables al proceso de adopción.<br>
                        <a href="no_disponible.php?seccion=terminos" target="_blank" rel="noopener noreferrer">Leer términos completos</a>
                    </span>
                </label>

                <label class="opcion-confirmacion-monpet">
                    <input type="checkbox" id="aceptar-privacidad">
                    <span class="informacion-confirmacion">
                        <strong>Acepto la política de privacidad.</strong><br>
                        Autorizo el tratamiento de mis datos personales para gestionar mi solicitud de adopción.<br>
                        <a href="no_disponible.php?seccion=privacidad" target="_blank" rel="noopener noreferrer">Leer política completa</a>
                    </span>
                </label>

                <p class="nota-legal-confirmacion">
                    La aceptación de estas condiciones no significa que la adopción haya sido aprobada.
                </p>
            `,
            showCancelButton: true,
            confirmButtonText: "Aceptar y continuar",
            cancelButtonText: "Volver a revisar",
            confirmButtonColor: "#8054c7",
            cancelButtonColor: "#8a8493",
            reverseButtons: true,
            focusConfirm: false,
            preConfirm: () => {
                const terminos = document.getElementById("aceptar-terminos");
                const privacidad = document.getElementById("aceptar-privacidad");

                if (!terminos?.checked || !privacidad?.checked) {
                    Swal.showValidationMessage(
                        "Debes marcar las dos casillas para continuar."
                    );
                    return false;
                }

                return true;
            }
        });

        if (!resultado.isConfirmed) return;

        terminosAceptados = true;
        const campoAceptaTerminos = document.getElementById("acepta-terminos-servidor");
        const campoAceptaPrivacidad = document.getElementById("acepta-privacidad-servidor");
        if (campoAceptaTerminos) campoAceptaTerminos.value = "1";
        if (campoAceptaPrivacidad) campoAceptaPrivacidad.value = "1";
        botonContinuar.textContent = "Condiciones aceptadas";
        botonContinuar.disabled = true;

        if (estadoConfirmacion) {
            estadoConfirmacion.textContent =
                "Has aceptado los términos y la política de privacidad. MonPet está enviando tu solicitud al servidor.";
            estadoConfirmacion.hidden = false;
        }

        await Swal.fire({
            icon: "success",
            title: "¡Confirmación completada!",
            text: "Aceptaste las condiciones. Tu solicitud se enviará para guardarse junto con los documentos adjuntos.",
            confirmButtonText: "Entendido",
            confirmButtonColor: "#8054c7"
        });
        formulario.submit();
    }

    /* -----------------------------------------------------
       Unico boton principal: avanzar etapa por etapa.
       En etapa 4 abre la aceptación de condiciones.
       ----------------------------------------------------- */
    botonContinuar.addEventListener("click", async () => {
        if (!formularioAutenticado) {
            if (window.Swal) {
                const ingreso = await Swal.fire({
                    icon: "info",
                    title: "Inicia sesión para solicitar",
                    text: "Los datos personales se cargan desde tu cuenta y la solicitud queda asociada a ella.",
                    showCancelButton: true,
                    confirmButtonText: "Iniciar sesión",
                    cancelButtonText: "Seguir viendo"
                });
                if (ingreso.isConfirmed) window.location.href = "iniciar_sesion.php";
            } else {
                window.alert("Inicia sesión para enviar una solicitud asociada a tu cuenta.");
            }
            return;
        }
        if (etapaActual === 4) {
            if (!terminosAceptados) await solicitarAceptacion();
            return;
        }

        const campoInvalido = obtenerPrimerCampoInvalido(etapaActual);
        if (campoInvalido) {
            await mostrarAlertaCamposIncompletos(campoInvalido);
            return;
        }

        const siguiente = etapaActual + 1;
        if (siguiente === 4) actualizarResumen();
        mostrarEtapa(siguiente);
    });

    /* -----------------------------------------------------
       Enlace de texto Anterior (no es un segundo botón).
       Aparece desde la etapa 2.
       ----------------------------------------------------- */
    if (enlaceAnterior) {
        enlaceAnterior.addEventListener("click", (evento) => {
            evento.preventDefault();
            if (etapaActual > 1) {
                mostrarEtapa(etapaActual - 1);
            }
        });
    }

    /* -----------------------------------------------------
       Cancelar y limpiar el formulario.
       ----------------------------------------------------- */
    botonCancelar.addEventListener("click", async () => {
        let confirmarCancelacion = false;

        if (window.Swal) {
            const respuesta = await Swal.fire({
                icon: "warning",
                title: "¿Cancelar la solicitud?",
                text: "Se borrarán los datos que hayas diligenciado en este formulario.",
                showCancelButton: true,
                confirmButtonText: "Sí, cancelar",
                cancelButtonText: "Seguir diligenciando",
                confirmButtonColor: "#8054c7",
                cancelButtonColor: "#8a8493",
                reverseButtons: true
            });
            confirmarCancelacion = respuesta.isConfirmed;
        } else {
            confirmarCancelacion = window.confirm(
                "¿Deseas borrar los datos del formulario?"
            );
        }

        if (!confirmarCancelacion) return;

        formulario.reset();
        terminosAceptados = false;
        document.getElementById("acepta-terminos-servidor").value = "0";
        document.getElementById("acepta-privacidad-servidor").value = "0";
        actualizarPreguntasCondicionales();
        archivosSeleccionados = [];
        if (inputDocumentos) inputDocumentos.value = "";
        sincronizarInputDocumentos();
        renderizarListaDocumentos();

        if (campoMotivacion) campoMotivacion.setCustomValidity("");
        if (campoBarrio) {
            campoBarrio.value = "";
            campoBarrio.disabled = true;
            campoBarrio.placeholder = "Primero elige una comuna...";
        }
        if (listaBarrios) listaBarrios.innerHTML = "";
        if (estadoConfirmacion) {
            estadoConfirmacion.textContent = "";
            estadoConfirmacion.hidden = true;
        }

        botonContinuar.disabled = false;
        mostrarEtapa(1);
    });

    /* Si cambia cualquier dato después de aceptar, debe aceptar otra vez. */
    function invalidarAceptacion() {
        if (!terminosAceptados) return;

        terminosAceptados = false;
        const campoAceptaTerminos = document.getElementById("acepta-terminos-servidor");
        const campoAceptaPrivacidad = document.getElementById("acepta-privacidad-servidor");
        if (campoAceptaTerminos) campoAceptaTerminos.value = "0";
        if (campoAceptaPrivacidad) campoAceptaPrivacidad.value = "0";
        botonContinuar.disabled = false;
        botonContinuar.textContent = etapaActual === 4
            ? "Aceptar términos y continuar"
            : "Siguiente";

        if (estadoConfirmacion) {
            estadoConfirmacion.textContent =
                "Has modificado tus datos. Revisa nuevamente y vuelve a aceptar las condiciones.";
            estadoConfirmacion.hidden = false;
        }
    }

    formulario.addEventListener("input", invalidarAceptacion);
    formulario.addEventListener("change", invalidarAceptacion);

    /*
     * Bloquea un envío directo mientras la persona no haya aceptado las condiciones.
     * El clic final carga los dos consentimientos ocultos y envía el multipart a PHP.
     * El servidor verifica nuevamente token, sesión, aceptación y contenido de archivos.
     * No se informa éxito en el navegador antes de que MySQL confirme el guardado.
     * Si se intenta enviar por teclado o desde otra ruta, se conserva la validación.
     * La navegación por etapas y el resumen siguen funcionando con este mismo formulario.
     * Las respuestas del servidor se muestran al volver mediante el mensaje de sesión.
     */
    formulario.addEventListener("submit", (evento) => {
        if (!terminosAceptados || document.getElementById("acepta-terminos-servidor")?.value !== "1" || document.getElementById("acepta-privacidad-servidor")?.value !== "1") {
            evento.preventDefault();
        }
    });

    mostrarEtapa(1);
});
