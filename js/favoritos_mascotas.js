/*
 * Sincroniza los botones de me gusta de mascotas con el estado guardado en MySQL.
 * Cada botón usa el ID real de mascota renderizado por PHP y un token CSRF de sesión.
 * El servidor decide la identidad del usuario y devuelve el conteo actualizado.
 * La respuesta sustituye el estado visual solo después de confirmar la operación.
 * Una visita sin sesión recibe un aviso y un enlace para iniciar sesión.
 * Los errores de red conservan el estado previo y no simulan una acción guardada.
 * El mismo archivo sirve en portada, detalle de mascota y lista de favoritos.
 */
document.addEventListener('DOMContentLoaded', () => {
    const token = document.querySelector('meta[name="csrf-favoritos"]')?.content || '';
    const dentroDePaginas = /\/paginas\//i.test(window.location.pathname);
    const prefijoAplicacion = dentroDePaginas ? '../' : '';

    document.querySelectorAll('[data-favorito-mascota]').forEach((boton) => {
        const icono = boton.querySelector('i');
        const contador = boton.querySelector('[data-conteo-favorito]');
        const autenticado = boton.dataset.autenticado === '1';

        const pintarEstado = (marcado, cantidad) => {
            boton.dataset.marcado = marcado ? '1' : '0';
            boton.setAttribute('aria-pressed', marcado ? 'true' : 'false');
            boton.setAttribute('aria-label', marcado ? 'Quitar de favoritos' : 'Agregar a favoritos');
            icono?.classList.toggle('fa-solid', marcado);
            icono?.classList.toggle('fa-regular', !marcado);
            if (contador && Number.isFinite(Number(cantidad))) contador.textContent = String(cantidad);
        };

        pintarEstado(boton.dataset.marcado === '1', boton.dataset.cantidad || '0');
        boton.addEventListener('click', async (evento) => {
            evento.preventDefault();
            evento.stopPropagation();
            if (!autenticado) {
                const destino = `${prefijoAplicacion}paginas/iniciar_sesion.php`;
                if (window.Swal) {
                    const resultado = await Swal.fire({
                        icon: 'info',
                        title: 'Inicia sesión para guardar',
                        text: 'Tus mascotas favoritas se guardan en tu cuenta.',
                        showCancelButton: true,
                        confirmButtonText: 'Iniciar sesión',
                        cancelButtonText: 'Seguir viendo'
                    });
                    if (resultado.isConfirmed) window.location.href = destino;
                } else {
                    window.alert('Inicia sesión para guardar esta mascota en tus favoritos.');
                }
                return;
            }

            if (!token) {
                window.alert('La sesión de favoritos venció. Recarga la página e inténtalo nuevamente.');
                return;
            }
            const estadoPrevio = boton.dataset.marcado === '1';
            boton.disabled = true;
            try {
                const respuesta = await fetch(`${prefijoAplicacion}api/index.php/favoritos/mascotas`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                    body: JSON.stringify({
                        mascota_id: Number(boton.dataset.mascotaId),
                        marcado: !estadoPrevio,
                        csrf_token: token
                    })
                });
                const resultado = await respuesta.json();
                if (!respuesta.ok || !resultado.success) throw new Error(resultado.mensaje || 'No se pudo guardar el me gusta.');
                boton.dataset.cantidad = String(resultado.cantidad);
                pintarEstado(resultado.marcado, resultado.cantidad);
                if (boton.dataset.quitarTarjeta === '1' && !resultado.marcado) {
                    boton.closest('[data-tarjeta-mascota]')?.remove();
                    const quedanTarjetas = document.querySelectorAll('[data-tarjeta-mascota]').length;
                    const vacio = document.getElementById('lista-favoritos-vacia');
                    if (vacio && quedanTarjetas === 0) vacio.hidden = false;
                }
            } catch (error) {
                window.alert(error.message || 'No se pudo guardar el me gusta.');
            } finally {
                boton.disabled = false;
            }
        });
    });
});
