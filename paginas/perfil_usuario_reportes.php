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
    <title>Mis reportes - MonPet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../css/estilo_perfil_reportes.css?v=20261129-menu-ajuste">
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
            <button class="boton-notificaciones" type="button" aria-label="Notificaciones">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
            </button>
            <button class="boton-mensajes" type="button" aria-label="Mensajes">
                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                <span class="contador-alertas">2</span>
            </button>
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

    <div class="contenedor-principal-reportes">
        <aside class="barra-lateral-reportes">
            <nav class="navegacion-lateral-reportes">

                <a href="../index.php" class="elemento-navegacion-reportes">
                    <i class="fa-solid fa-house"></i>
                    <span>Inicio</span>
                </a>

                <a href="configuracion.php" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-user"></i>
                    <span>Mi perfil</span>
                </a>

                <a href="favoritos.php" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-star"></i>
                    <span>Mis favoritos</span>
                </a>

                <a href="solicitudes.php" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-file-lines"></i>
                    <span>Mis solicitudes</span>
                </a>

                <a href="perfil_usuario_reportes.php" class="elemento-navegacion-reportes activo">
                    <i class="fa-regular fa-flag"></i>
                    <span>Mis reportes</span>
                </a>

                <a href="no_disponible.php?seccion=mensajes" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-comment-dots"></i>
                    <span>Mensajes</span>

                    <span class="contador-mensajes-reportes">3</span>
                </a>

                <a href="configuracion.php" class="elemento-navegacion-reportes">
                    <i class="fa-solid fa-gear"></i>
                    <span>Configuración</span>
                </a>

            </nav>


            <!-- Ayuda -->
            <div class="tarjeta-ayuda-reportes">
                <div class="icono-ayuda-reportes">
                    <i class="fa-solid fa-headset"></i>
                </div>

                <div class="informacion-ayuda-reportes">
                    <h3>¿Necesitas ayuda?</h3>
                    <p>Estamos aquí para ayudarte.</p>
                    <a href="no_disponible.php?seccion=contacto" class="enlace-soporte-reportes">Contactar soporte <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </div>
            </div>
        </aside>
        <main class="contenido-principal-reportes">
            <div class="migas-pan-reportes">
                <a href="../index.php"><i class="fa-solid fa-house"></i>Inicio</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <a href="configuracion.php">Mi cuenta</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <span>Mis reportes</span>
            </div>

            <!-- Encabezado -->
            <section class="encabezado-reportes">
                <div class="titulo-seccion-reportes">
                    <div class="icono-titulo-reportes">
                        <i class="fa-regular fa-file-lines"></i>
                    </div>

                    <div class="texto-titulo-reportes">
                        <h1>Mis reportes</h1>
                        <p>Consulta el estado de los reportes que has realizado.</p>
                    </div>
                </div>

                <!-- Mensaje informativo -->
                <div class="mensaje-informativo-reportes">
                    <div class="icono-mensaje-reportes">
                        <i class="fa-solid fa-shield-dog"></i>
                    </div>

                    <div class="contenido-mensaje-reportes">
                        <h3>Tu reporte puede cambiar una vida</h3>
                        <p>Gracias por ayudarnos a construir una comunidad más segura para todos.</p>
                    </div>

                    <div class="decoracion-pata-reportes">
                        <i class="fa-solid fa-paw"></i>
                    </div>
                </div>
            </section>

            <section class="panel-reportes">
                <!-- Filtros -->
                <div class="barra-filtros-reportes">
                    <div class="filtros-estado-reportes">
                        <button class="filtro-reporte activo">
                            <i class="fa-regular fa-file-lines"></i>
                            Todos
                            <span>6</span>
                        </button>

                        <button class="filtro-reporte">
                            <i class="fa-solid fa-circle indicador-revision"></i>
                            En revisión
                            <span>2</span>
                        </button>

                        <button class="filtro-reporte">
                            <i class="fa-solid fa-circle indicador-proceso"></i>
                            En proceso
                            <span>2</span>
                        </button>

                        <button class="filtro-reporte">
                            <i class="fa-solid fa-circle indicador-resuelto"></i>
                            Resueltos
                            <span>1</span>
                        </button>

                        <button class="filtro-reporte">
                            <i class="fa-solid fa-circle indicador-cerrado"></i>
                            Cerrados
                            <span>1</span>
                        </button>
                    </div>

                    <div class="herramientas-busqueda-reportes">
                        <div class="campo-busqueda-reportes">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" placeholder="Buscar en mis reportes...">
                        </div>

                        <select class="selector-orden-reportes">
                            <option>Más recientes</option>
                            <option>Más antiguos</option>
                            <option>Estado</option>
                        </select>
                    </div>
                </div>

                <div class="listado-reportes">
                    <!-- REPORTE 1 -->
                    <article class="fila-reporte">
                        <div class="imagen-reporte">
                            <img src="../img/buddy.jpg" alt="Mascota perdida">
                        </div>

                        <div class="icono-tipo-reporte reporte-perdida">
                            <i class="fa-solid fa-paw"></i>
                        </div>

                        <div class="informacion-principal-reporte">
                            <h2>Mascota perdida</h2>
                            <p>Se perdió en el parque principal de Soacha.</p>
                            <div class="datos-reporte">
                                <span>
                                    <i class="fa-solid fa-location-dot"></i>
                                    Soacha, Cundinamarca
                                </span>

                                <span>
                                    <i class="fa-regular fa-calendar"></i>
                                    28 de julio de 2026 · 10:30 a. m.
                                </span>
                            </div>
                        </div>

                        <div class="estado-reporte estado-en-revision">
                            <span class="etiqueta-estado-reporte">
                                <i class="fa-regular fa-clock"></i>
                                En revisión
                            </span>
                            <p>Hemos recibido tu reporte y está siendo revisado por nuestro equipo.</p>
                        </div>

                        <div class="acciones-reporte">
                            <a href="../paginas/reportes_detalles.php" class="boton-ver-detalles">Ver detalles</a>
                            <button class="boton-mas-opciones" aria-label="Más opciones">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                        </div>
                    </article>

                    <!-- REPORTE 2 -->
                    <article class="fila-reporte">
                        <div class="imagen-reporte">
                            <img src="../img/perro-reporte-2.jpg" alt="Mascota abandonada">
                        </div>

                        <div class="icono-tipo-reporte reporte-abandono">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>

                        <div class="informacion-principal-reporte">
                            <h2>Mascota abandonada</h2>
                            <p>Perro abandonado en la vía principal.</p>

                            <div class="datos-reporte">
                                <span>
                                    <i class="fa-solid fa-location-dot"></i>
                                    Madrid, Cundinamarca
                                </span>

                                <span>
                                    <i class="fa-regular fa-calendar"></i>
                                    20 de julio de 2026 · 08:40 a. m.
                                </span>
                            </div>
                        </div>

                        <div class="estado-reporte estado-en-proceso">
                            <span class="etiqueta-estado-reporte">
                                <i class="fa-solid fa-arrows-rotate"></i>
                                En proceso
                            </span>
                            <p>Nuestro equipo ya está investigando el caso.Gracias por tu reporte.</p>
                        </div>

                        <div class="acciones-reporte">
                            <a href="../paginas/reportes_detalles.php" class="boton-ver-detalles">Ver detalles</a>
                            <button class="boton-mas-opciones" aria-label="Más opciones">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                        </div>
                    </article>


                    <!-- REPORTE 3 -->
                    <article class="fila-reporte">
                        <div class="imagen-reporte">
                            <img src="../img/perro-reporte-3.jpg" alt="Mascota encontrada">
                        </div>

                        <div class="icono-tipo-reporte reporte-resuelto">
                            <i class="fa-regular fa-circle-check"></i>
                        </div>

                        <div class="informacion-principal-reporte">
                            <h2>Mascota encontrada</h2>
                            <p>Encontré este perrito deambulando solo.</p>

                            <div class="datos-reporte">
                                <span>
                                    <i class="fa-solid fa-location-dot"></i>
                                    Mosquera, Cundinamarca
                                </span>

                                <span>
                                    <i class="fa-regular fa-calendar"></i>
                                    15 de julio de 2026 · 11:20 a. m.
                                </span>
                            </div>
                        </div>

                        <div class="estado-reporte estado-resuelto">
                            <span class="etiqueta-estado-reporte">
                                <i class="fa-regular fa-circle-check"></i>
                                Resuelto
                            </span>
                            <p>El caso fue resuelto. ¡Gracias por ayudarnos a reunirlo con su familia!</p>
                        </div>

                        <div class="acciones-reporte">
                            <a href="../paginas/reportes_detalles.php" class="boton-ver-detalles">Ver detalles</a>
                            <button class="boton-mas-opciones" aria-label="Más opciones">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                        </div>
                    </article>

                </div>
            </section>
        </main>
    </div>

<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

</body>
</html>