<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$monpetTieneSesionPagina = trim((string) ($_SESSION['documento_usuario'] ?? '')) !== '';
$monpetNombrePerfil = trim((string) ($_SESSION['nombres'] ?? '') . ' ' . (string) ($_SESSION['apellidos'] ?? ''));
if ($monpetNombrePerfil === '') {
    $monpetNombrePerfil = 'Mi cuenta';
}
$monpetInicialPerfil = 'U';
if ($monpetNombrePerfil !== 'Mi cuenta') {
    $monpetLetraPerfil = function_exists('mb_substr')
        ? mb_substr($monpetNombrePerfil, 0, 1, 'UTF-8')
        : substr($monpetNombrePerfil, 0, 1);
    $monpetInicialPerfil = function_exists('mb_strtoupper')
        ? mb_strtoupper($monpetLetraPerfil, 'UTF-8')
        : strtoupper($monpetLetraPerfil);
}
$monpetEscaparPerfil = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis  Detalle del reporte - MonPet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../css/estilo_reportes_detalles.css?v=20261129-menu-ajuste">
    <link rel="stylesheet" href="../css/componentes_compartidos.css?v=20261129-menu-ajuste">
    <link rel="stylesheet" href="../css/footer_compartido.css?v=20261129-menu-ajuste">
</head>

<body>
<header>
    <div class="contenedor-logo">
        <a href="../index.php" aria-label="Ir al inicio de MonPet">
            <div class="icono-logo"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
            <div class="texto-logo">
                <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart" aria-hidden="true"></i></p>
            </div>
        </a>
    </div>

    <?php
    // Los enlaces y botones de visitante se muestran mediante el menú compartido.
    $monpetVisitanteAccionesComoBotones = true;
    require __DIR__ . '/../includes/menu_horizontal.php';
    ?>

    <?php if ($monpetTieneSesionPagina): ?>
        <div class="acciones-usuario">
            <a class="perfil-usuario" href="configuracion.php" aria-label="Abrir mi cuenta">
                <span class="foto-usuario foto-iniciales"><?= $monpetEscaparPerfil($monpetInicialPerfil) ?></span>
                <span class="info-usuario">
                    <strong><?= $monpetEscaparPerfil($monpetNombrePerfil) ?></strong>
                    <small>Mi cuenta</small>
                </span>
            </a>
        </div>
    <?php endif; ?>
</header>

    <main class="contenido-detalle-reporte">
            <div class="migas-pan-reportes">
                <a href="../index.php"><i class="fa-solid fa-house"></i>Inicio</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <a href="configuracion.php">Mi cuenta</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <a href="../paginas/perfil_usuario_reportes.php">Mis Reportes</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <span>Detalles del reporte</span>
            </div>

        <section class="encabezado-reporte">
            <div class="titulo-reporte-contenedor">
                <div class="icono-titulo-reporte">
                    <i class="fa-solid fa-flag"></i>
                </div>

                <div>
                    <h1>Detalle del reporte</h1>
                    <p>ID del reporte: <strong>#RPT-2026-0157</strong>
                    </p>
                </div>
            </div>

            <a href="../paginas/perfil_usuario_reportes.php" class="boton-volver-reportes"><i class="fa-solid fa-arrow-left"></i> Volver a Reportes</a>
        </section>

        <section class="tarjeta-resumen-reporte">
            <div class="bloque-estado-reporte">
                <span class="titulo-pequeno-reporte">Estado actual</span>

                <div class="estado-reporte-proceso">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>En proceso</span>
                </div>
                <p>Nuestro equipo está investigando el caso.</p>
                <small>Te notificaremos por correo cuando haya novedades.</small>
            </div>

            <div class="separador-resumen-reporte"></div>
            <div class="bloque-fecha-reporte">
                <div class="dato-fecha-reporte">
                    <div class="icono-fecha-reporte">
                        <i class="fa-regular fa-calendar"></i>
                    </div>

                    <div>
                        <span>Fecha del reporte</span>
                        <strong>25 de julio de 2026 - 06:15 p. m.</strong>
                    </div>
                </div>

                <div class="dato-fecha-reporte">
                    <div class="icono-fecha-reporte">
                        <i class="fa-solid fa-arrows-rotate"></i>
                    </div>
                    <div>
                        <span>Última actualización</span>
                        <strong>27 de julio de 2026 - 09:40 a. m.</strong>
                    </div>
                </div>
            </div>

            <div class="icono-escudo-reporte">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
        </section>

        <section class="fila-informacion-reporte">
            <!-- MASCOTA -->
            <article class="tarjeta-mascota-reporte">
                <div class="titulo-seccion-tarjeta">
                    <span>Mascota reportada</span>
                </div>

                <div class="contenido-mascota-reporte">
                    <div class="contenedor-imagen-mascota-reporte">
                        <img src="../img/buddy.jpg" alt="Buddy, Labrador Retriever">
                    </div>

                    <div class="datos-mascota-reporte">
                        <h2>Buddy <i class="fa-solid fa-circle-check"></i></h2>
                        <p>Labrador Retriever</p>

                        <ul>
                            <li><i class="fa-solid fa-cake-candles"></i> 2 años</li>
                            <li><i class="fa-solid fa-dog"></i> Grande</li>
                            <li><i class="fa-solid fa-palette"></i> Dorado</li>
                            <li><i class="fa-solid fa-paw"></i> Collar azul</li>
                        </ul>

                        <span class="etiqueta-mascota-perdida">
                            Mascota perdida
                        </span>
                    </div>
                </div>
            </article>

            <!-- UBICACIÓN -->
            <article class="tarjeta-ubicacion-reporte">
                <div class="titulo-seccion-tarjeta">
                    <span><i class="fa-solid fa-location-dot"></i> Ubicación del incidente</span>
                </div>

                <div class="direccion-incidente">
                </div>

                <!-- MAPA VISUAL -->
                <div class="mapa-reporte">
                </div>

                <a href="no_disponible.php?seccion=mapa-reporte" class="enlace-google-maps">
                    <i class="fa-solid fa-location-arrow"></i>
                    Ver en Google Maps
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
            </article>
        </section>

        <section class="tarjeta-descripcion-detalles">
            <!-- DESCRIPCIÓN -->
            <div class="bloque-descripcion-reporte">
                <h3>Descripción del reporte</h3>
                <p>Se perdió el día 25 de julio en horas de la tarde mientras jugaba en el parque. <br>Es muy amigable y responde al nombre de Buddy.
                Si lo has visto o lo tienes, por favor contáctame.</p>
            </div>

            <div class="separador-descripcion-detalles"></div>
            <!-- DETALLES -->
            <div class="bloque-detalles-reporte">
                <h3>Detalles del reporte</h3>

                <div class="lista-detalles-reporte">
                    <div class="dato-detalle">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Tipo de reporte</span>
                        <strong>Mascota perdida</strong>
                    </div>

                    <div class="dato-detalle">
                        <i class="fa-regular fa-calendar"></i>
                        <span>Fecha y hora del incidente</span>
                        <strong>25 de julio de 2026 - 04:45 p. m.</strong>
                    </div>

                    <div class="dato-detalle">
                        <i class="fa-solid fa-user"></i>
                        <span>Reportado por</span>
                        <strong>Laura García</strong>
                    </div>

                    <div class="dato-detalle">
                        <i class="fa-solid fa-phone"></i>
                        <span>Teléfono de contacto</span>
                        <strong>+57 300 123 4567</strong>
                    </div>

                    <div class="dato-detalle">
                        <i class="fa-regular fa-envelope"></i>
                        <span>Correo electrónico</span>
                        <strong>laura.garcia@gmail.com</strong>
                    </div>

                    <div class="dato-detalle">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>Método de contacto preferido</span>
                        <strong>WhatsApp</strong>
                    </div>

                    <div class="dato-detalle">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Estado actual</span>
                        <strong class="texto-estado-detalle">En proceso</strong>
                    </div>
                </div>
            </div>
        </section>


        <section class="tarjeta-imagenes-reporte">
            <div class="encabezado-imagenes-reporte">
                <h3>Imágenes adjuntas</h3>
            </div>

            <div class="contenido-imagenes-reporte">
                <div class="galeria-imagenes-reporte">
                    <div class="imagen-adjunta-reporte">
                        <img src="../img/buddy-1.jpg" alt="Buddy perdido">
                    </div>

                    <div class="imagen-adjunta-reporte">
                        <img src="../img/buddy-2.jpg" alt="Buddy jugando">
                    </div>

                    <div class="imagen-adjunta-reporte">
                        <img src="../img/buddy-3.jpg" alt="Buddy sentado">
                    </div>

                    <div class="imagen-adjunta-reporte">
                        <img src="../img/buddy-4.jpg" alt="Buddy de cerca">
                    </div>
                </div>

                <button class="boton-ver-imagenes">
                    <i class="fa-regular fa-images"></i>
                    <span>Ver todas<small>las imágenes (5)</small></span>
                </button>
            </div>
        </section>

        <section class="tarjeta-historial-reporte">
            <h3>Historial del reporte</h3>

            <div class="linea-tiempo-reporte">
                <!-- EVENTO 1 -->
                <div class="evento-historial-reporte">
                    <div class="icono-evento-historial">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <div class="contenido-evento-historial">
                        <strong>Reporte creado</strong>
                        <p>Has creado este reporte correctamente.</p>
                    </div>
                    <time>25 de julio de 2026 - 06:15 p. m.</time>
                </div>

                <!-- EVENTO 2 -->
                <div class="evento-historial-reporte">
                    <div class="icono-evento-historial">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>

                    <div class="contenido-evento-historial">
                        <strong>Reporte en revisión</strong>
                        <p>Nuestro equipo está revisandola información proporcionada.</p>
                    </div>
                    <time>26 de julio de 2026 - 09:22 a. m.</time>
                </div>

                <!-- EVENTO 3 -->
                <div class="evento-historial-reporte">
                    <div class="icono-evento-historial">
                        <i class="fa-solid fa-rotate"></i>
                    </div>

                    <div class="contenido-evento-historial">
                        <strong>Actualización del estado</strong>
                        <p>
                            El estado del reporte ha cambiado a
                            <span>En proceso</span>.
                        </p>
                    </div>
                    <time>27 de julio de 2026 - 09:40 a. m.</time>
                </div>
            </div>
        </section>

        <section class="tarjeta-cancelar-reporte">
            <div>
                <h3>¿Deseas cancelar este reporte?</h3>
                <p>Si ya no es necesario, puedes cerrar este reporte.Ten en cuenta que no podrás reabrirlo después.</p>
            </div>

            <button class="boton-cancelar-reporte">
                <i class="fa-regular fa-trash-can"></i>
                Cancelar reporte
            </button>
        </section>
    </main>

<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

</body>
</html>