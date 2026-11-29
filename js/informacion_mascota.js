/*
 * Permite compartir la ficha de mascota que está abierta en el navegador.
 * La URL incluye el ID real seleccionado y no modifica ni guarda datos personales.
 * Usa el diálogo nativo de compartir cuando el dispositivo lo ofrece.
 * En escritorio copia el enlace seguro al portapapeles del usuario.
 * Los errores muestran un mensaje claro y mantienen disponible el resto de la ficha.
 * No genera una URL basada en el nombre ni comparte el contenido del formulario.
 * El botón se enlaza únicamente en la página de información de mascota.
 */
document.addEventListener('DOMContentLoaded', () => {
    const boton = document.getElementById('compartir-mascota');
    if (!boton) return;
    boton.addEventListener('click', async () => {
        const compartir = { title: document.title, url: window.location.href };
        try {
            if (navigator.share) {
                await navigator.share(compartir);
            } else if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(compartir.url);
                window.alert('Enlace de la mascota copiado.');
            } else {
                window.prompt('Copia el enlace de esta mascota:', compartir.url);
            }
        } catch (error) {
            if (error.name !== 'AbortError') window.alert('No se pudo compartir el enlace.');
        }
    });
});
