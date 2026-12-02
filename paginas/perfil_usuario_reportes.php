<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$documentoReportesUsuario = trim((string) ($_SESSION['documento_usuario'] ?? ''));
if ($documentoReportesUsuario === '') {
    header('Location: iniciar_sesion.php');
    exit;
}
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/reportes_datos.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';
$reportesUsuario = [];
$errorReportesUsuario = false;
try {
    $reportesUsuario = monpetCargarReportes($conexion, $documentoReportesUsuario);
} catch (Throwable $error) {
    error_log('MonPet mis reportes: ' . $error->getMessage());
    $errorReportesUsuario = true;
}
$normalizarEstadoReporte = static function ($estado): string {
    $estado = strtolower(trim((string) $estado));
    return strtr($estado, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
};
$conteosEstadosReporte = ['pendiente' => 0, 'revision' => 0, 'proceso' => 0, 'resuelto' => 0, 'cerrado' => 0];
foreach ($reportesUsuario as $reporteUsuario) {
    $estadoNormalizado = $normalizarEstadoReporte($reporteUsuario['estado']);
    foreach (array_keys($conteosEstadosReporte) as $estadoClave) {
        if (strpos($estadoNormalizado, $estadoClave) !== false) { $conteosEstadosReporte[$estadoClave]++; break; }
    }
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
                        <button type="button" class="filtro-reporte activo" data-filtro-estado="">
                            <i class="fa-regular fa-file-lines"></i>
                            Todos
                            <span><?= count($reportesUsuario) ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="pendiente">
                            <i class="fa-solid fa-circle indicador-revision"></i>
                            Pendientes
                            <span><?= (int) $conteosEstadosReporte['pendiente'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="revision">
                            <i class="fa-solid fa-circle indicador-revision"></i>
                            En revisión
                            <span><?= (int) $conteosEstadosReporte['revision'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="proceso">
                            <i class="fa-solid fa-circle indicador-proceso"></i>
                            En proceso
                            <span><?= (int) $conteosEstadosReporte['proceso'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="resuelto">
                            <i class="fa-solid fa-circle indicador-resuelto"></i>
                            Resueltos
                            <span><?= (int) $conteosEstadosReporte['resuelto'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="cerrado">
                            <i class="fa-solid fa-circle indicador-cerrado"></i>
                            Cerrados
                            <span><?= (int) $conteosEstadosReporte['cerrado'] ?></span>
                        </button>
                    </div>

                    <div class="herramientas-busqueda-reportes">
                        <div class="campo-busqueda-reportes">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" id="buscarMisReportes" placeholder="Buscar en mis reportes...">
                        </div>

                        <select class="selector-orden-reportes" id="ordenMisReportes">
                            <option>Más recientes</option>
                            <option>Más antiguos</option>
                            <option>Estado</option>
                        </select>
                    </div>
                </div>

                <div class="listado-reportes" id="listadoMisReportes">
  <?php if (!$reportesUsuario): ?>
    <p class="fila-reporte" role="status"><?= $errorReportesUsuario ? 'No se pudieron cargar tus reportes en este momento.' : 'Todavía no has creado reportes.' ?></p>
  <?php else: ?>
    <?php foreach ($reportesUsuario as $reporteUsuario): ?>
      <?php
        $tipoReporteUsuario = strtolower(trim((string) $reporteUsuario['tipo']));
        $estadoReporteUsuario = $normalizarEstadoReporte($reporteUsuario['estado']);
        $claseEstadoUsuario = strpos($estadoReporteUsuario, 'proceso') !== false ? 'estado-en-proceso' : (strpos($estadoReporteUsuario, 'resuelto') !== false ? 'estado-resuelto' : (strpos($estadoReporteUsuario, 'cerrado') !== false ? 'estado-cerrado' : 'estado-en-revision'));
        $claseTipoUsuario = strpos($tipoReporteUsuario, 'perdid') !== false ? 'reporte-perdida' : (strpos($tipoReporteUsuario, 'abandon') !== false ? 'reporte-abandono' : 'reporte-resuelto');
        $iconoTipoUsuario = strpos($tipoReporteUsuario, 'abandon') !== false ? 'fa-triangle-exclamation' : (strpos($tipoReporteUsuario, 'encontr') !== false ? 'fa-circle-check' : 'fa-paw');
        $fotoReporteUsuario = monpetUrlFotoMascota((string) $reporteUsuario['foto'], '../');
        $fechaReporteUsuario = $reporteUsuario['fecha_reporte'] ?: $reporteUsuario['fecha_creacion'];
        $fechaReporteUsuarioTimestamp = strtotime((string) $fechaReporteUsuario);
      ?>
      <?php $creadoReporteUsuarioTimestamp = strtotime((string) $reporteUsuario['fecha_creacion']); ?>
      <article class="fila-reporte" data-estado="<?= $monpetEscaparPerfil($estadoReporteUsuario) ?>" data-tipo="<?= $monpetEscaparPerfil($tipoReporteUsuario) ?>" data-ubicacion="<?= $monpetEscaparPerfil($reporteUsuario['ubicacion']) ?>" data-creado="<?= $creadoReporteUsuarioTimestamp !== false ? $creadoReporteUsuarioTimestamp : 0 ?>" data-busqueda="<?= $monpetEscaparPerfil($reporteUsuario['titulo'] . ' ' . $reporteUsuario['descripcion'] . ' ' . $reporteUsuario['ubicacion']) ?>">
        <div class="imagen-reporte">
          <?php if ($fotoReporteUsuario): ?><img src="<?= $monpetEscaparPerfil($fotoReporteUsuario) ?>" alt="Foto adjunta al reporte"><?php else: ?><span aria-label="Reporte sin fotografía"><i class="fa-solid fa-paw" aria-hidden="true"></i></span><?php endif; ?>
        </div>
        <div class="icono-tipo-reporte <?= $claseTipoUsuario ?>"><i class="fa-solid <?= $iconoTipoUsuario ?>" aria-hidden="true"></i></div>
        <div class="informacion-principal-reporte">
          <h2><?= $monpetEscaparPerfil($reporteUsuario['titulo']) ?></h2>
          <p><?= $monpetEscaparPerfil($reporteUsuario['descripcion']) ?></p>
          <div class="datos-reporte">
            <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= $monpetEscaparPerfil($reporteUsuario['ubicacion'] ?: 'Ubicación no registrada') ?></span>
            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i><?= $fechaReporteUsuarioTimestamp !== false ? $monpetEscaparPerfil(date('d/m/Y H:i', $fechaReporteUsuarioTimestamp)) : 'Fecha no disponible' ?></span>
          </div>
        </div>
        <div class="estado-reporte <?= $claseEstadoUsuario ?>">
          <span class="etiqueta-estado-reporte"><?= $monpetEscaparPerfil($reporteUsuario['estado'] ?: 'Pendiente') ?></span>
          <p>Estado registrado para este reporte.</p>
        </div>
        <div class="acciones-reporte">
          <a href="reportes_detalles.php?id=<?= (int) $reporteUsuario['id'] ?>" class="boton-ver-detalles">Ver detalles</a>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

<script src="../js/reportes_comunidad.js" defer></script>

</body>
</html>
