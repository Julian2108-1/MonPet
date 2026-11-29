<?php
/*
 * Página pública para explorar razas con datos del proveedor elegido por especie.
 * El navegador consulta únicamente el proxy PHP de MonPet, nunca recibe claves API.
 * Los resultados, imágenes y consejos aparecen solo si la respuesta externa los incluye.
 * El buscador y selector filtran los datos recibidos sin crear fichas de ejemplo.
 * El panel de detalle vuelve a usar el proxy y solicita información bajo demanda.
 * Los estados de carga, error y resultado vacío aclaran fallos de red o de plan API.
 * La navegación usa el mismo menú compartido que configuración y creación de reporte.
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consejos y cuidados | MonPet</title>
    <link rel="stylesheet" href="../css/consejos_cuidado.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
    <header class="cabecera-consejos">
        <a href="../index.php" class="contenedor-logo"><span class="icono-logo"><i class="fa-solid fa-paw"></i></span><span class="texto-logo"><strong>MonPet</strong><small>Amor que cambia vidas</small></span></a>
        <?php require __DIR__ . '/../includes/menu_horizontal.php'; ?>
    </header>
    <main class="pagina-consejos">
        <section class="portada-consejos">
            <p class="sobrelinea-consejos"><i class="fa-solid fa-heart"></i> Bienestar animal</p>
            <h1>Consejos y cuidados</h1>
            <p>Explora información de razas de perros y gatos, y consulta sus características y recomendaciones cuando el proveedor las ofrece.</p>
        </section>

        <section class="catalogo-consejos" aria-labelledby="titulo-catalogo-consejos">
            <div class="encabezado-catalogo-consejos">
                <div><h2 id="titulo-catalogo-consejos">Razas y características</h2><p>Los datos provienen de TheDogAPI y TheCatAPI. Los resultados son informativos y pueden variar según la cuenta habilitada.</p></div>
                <label class="selector-especie-consejos" for="especie-consejos"><span>Especie</span><select id="especie-consejos"><option value="perro">Perros</option><option value="gato">Gatos</option></select></label>
            </div>
            <label class="busqueda-consejos" for="buscar-raza-consejos"><i class="fa-solid fa-magnifying-glass"></i><input id="buscar-raza-consejos" type="search" placeholder="Buscar por raza o temperamento" autocomplete="off"><button id="limpiar-busqueda-consejos" type="button" aria-label="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i></button></label>
            <p id="estado-catalogo-consejos" class="estado-catalogo-consejos" role="status" aria-live="polite">Cargando razas...</p>
            <div id="tarjetas-razas-consejos" class="tarjetas-razas-consejos" aria-live="polite"></div>
        </section>

        <section class="recomendaciones-generales-consejos">
            <div class="encabezado-generales"><span><i class="fa-solid fa-heart-pulse"></i></span><div><h2>Recomendaciones generales</h2><p>La rutina debe adaptarse a la salud, edad y características individuales del animal.</p></div></div>
            <div class="lista-generales">
                <article><i class="fa-solid fa-stethoscope"></i><h3>Atención veterinaria</h3><p>Consulta con un profesional para definir vacunas, prevención y alimentación apropiadas.</p></article>
                <article><i class="fa-solid fa-bowl-food"></i><h3>Alimentación</h3><p>Elige la dieta con orientación veterinaria y mantén agua limpia disponible.</p></article>
                <article><i class="fa-solid fa-person-walking"></i><h3>Actividad</h3><p>Ajusta el ejercicio a la condición física y edad de tu mascota.</p></article>
                <article><i class="fa-solid fa-soap"></i><h3>Higiene</h3><p>Revisa piel, pelaje, dientes y uñas con la frecuencia que recomiende su veterinario.</p></article>
            </div>
        </section>
    </main>

    <dialog id="detalle-raza-consejos" class="dialogo-raza-consejos" aria-labelledby="titulo-detalle-raza">
        <button id="cerrar-detalle-raza" class="cerrar-detalle-raza" type="button" aria-label="Cerrar detalle"><i class="fa-solid fa-xmark"></i></button>
        <div id="contenido-detalle-raza"></div>
    </dialog>
    <script src="../js/consejos_cuidado.js" defer></script>
</body>
</html>
