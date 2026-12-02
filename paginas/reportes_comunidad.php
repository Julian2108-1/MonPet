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
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/reportes_datos.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';
$documentoActualReporte = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$reportesComunidad = [];
$errorReportesComunidad = false;
try {
    $reportesComunidad = monpetCargarReportes($conexion, null, 100);
} catch (Throwable $error) {
    error_log('MonPet comunidad: ' . $error->getMessage());
    $errorReportesComunidad = true;
}
$normalizarEstadoComunidad = static function ($estado): string {
    $estado = strtolower(trim((string) $estado));
    return strtr($estado, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
};
$conteosEstadoComunidad = ['revision' => 0, 'proceso' => 0, 'resuelto' => 0, 'cerrado' => 0, 'pendiente' => 0];
foreach ($reportesComunidad as $reporteComunidad) {
    $estadoNormalizado = $normalizarEstadoComunidad($reporteComunidad['estado']);
    foreach (array_keys($conteosEstadoComunidad) as $estadoClave) {
        if (strpos($estadoNormalizado, $estadoClave) !== false) { $conteosEstadoComunidad[$estadoClave]++; break; }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de la comunidad - MonPet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../css/estilo_reportes.css?v=20261129-menu-ajuste">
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
            <div class="migas-pan-reportes">
                <a href="../index.php"><i class="fa-solid fa-house"></i>Inicio</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <a href="../paginas/reportes_comunidad.php">Reportes</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
                <span>Reportes Comunidad</span>
            </div>
    <main class="contenedor-reportes">
        <!-- Contenido lateral -->
        <aside class="menu-reportes">
            
            <section class="bloque-comunidad">
                <h2 class="titulo-comunidad">Comunidad</h2>

                <a href="no_disponible.php?seccion=consejos-seguridad" class="enlace-comunidad">
                    <span class="icono-comunidad"><i class="fa-solid fa-shield-cat"></i></span>
                    <span class="texto-enlace">
                        <strong>Consejos de seguridad</strong>
                        <small>Cuida a tu mascota y a tu comunidad</small>
                    </span>
                </a>

                <a href="no_disponible.php?seccion=como-reportar" class="enlace-comunidad">
                    <span class="icono-comunidad"><i class="fa-regular fa-file-lines"></i></span>
                    <span class="texto-enlace">
                        <strong>Cómo reportar</strong>
                        <small>Guía paso a paso para hacer un reporte</small>
                    </span>
                </a>

                <a href="no_disponible.php?seccion=eventos" class="enlace-comunidad">
                    <span class="icono-comunidad"><i class="fa-brands fa-meetup"></i></span>
                    <span class="texto-enlace">
                        <strong>Eventos</strong>
                        <small>Conoce los eventos y campañas</small>
                    </span>
                </a>

                <a href="no_disponible.php?seccion=noticias" class="enlace-comunidad">
                    <span class="icono-comunidad"><i class="fa-regular fa-newspaper"></i></span>
                    <span class="texto-enlace">
                        <strong>Noticias</strong>
                        <small>Entérate de lo último</small>
                    </span>
                </a>

                <a href="no_disponible.php?seccion=blog" class="enlace-comunidad">
                    <span class="icono-comunidad"><i class="fa-solid fa-blog"></i></span>
                    <span class="texto-enlace">
                        <strong>Blog</strong>
                        <small>Artículos y tips útiles</small>
                    </span>
                </a>

            </section>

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

        <!-- Reportes -->
        <section class="contenido-reportes">
            <div class="encabezado-reportes">
                <div class="titulo-seccion">
                    <div class="icono-seccion"><i class="fa-regular fa-heart"></i></div>
                    <div>
                        <h1>Reportes de la comunidad</h1>
                        <p>Aquí puedes ver los reportes hechos por otros usuarios para ayudar a los animales.</p>
                    </div>
                </div>

                <button type="button" class="boton-crear-reporte" id="crearReporte">
                    <span><i class="fa-solid fa-plus"></i></span>
                     Crear reporte
                </button>
            </div>

            <div class="panel-reportes">
                <div class="barra-filtros-reportes">
                    <div class="filtros-estado-reportes">
                        <button type="button" class="filtro-reporte activo" data-filtro-estado="">
                            <i class="fa-regular fa-file-lines"></i>
                            Todos
                            <span><?= count($reportesComunidad) ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="pendiente">
                            <i class="fa-solid fa-circle indicador-revision"></i>
                            Pendientes
                            <span><?= (int) $conteosEstadoComunidad['pendiente'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="revision">
                            <i class="fa-solid fa-circle indicador-revision"></i>
                            En revisión
                            <span><?= (int) $conteosEstadoComunidad['revision'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="proceso">
                            <i class="fa-solid fa-circle indicador-proceso"></i>
                            En proceso
                            <span><?= (int) $conteosEstadoComunidad['proceso'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="resuelto">
                            <i class="fa-solid fa-circle indicador-resuelto"></i>
                            Resueltos
                            <span><?= (int) $conteosEstadoComunidad['resuelto'] ?></span>
                        </button>

                        <button type="button" class="filtro-reporte" data-filtro-estado="cerrado">
                            <i class="fa-solid fa-circle indicador-cerrado"></i>
                            Cerrados
                            <span><?= (int) $conteosEstadoComunidad['cerrado'] ?></span>
                        </button>
                    </div>
                <div class="barra-busqueda">
                    <label class="campo-busqueda">
                        <span class="icono-busqueda">⌕</span>
                        <input type="search" id="buscarReportes" placeholder="Buscar por ubicación, descripción...">
                    </label>

                    <select class="ordenar-reportes" id="ordenarReportes" aria-label="Filtrar por fecha">
  <option value="30">Últimos 30 días</option>
  <option value="7">Últimos 7 días</option>
  <option value="365">Último año</option>
  <option value="0">Todas las fechas</option>
</select>
                </div>

                <div class="lista-reportes" id="listaReportes">
  <?php if (!$reportesComunidad): ?>
    <p role="status"><?= $errorReportesComunidad ? 'No se pudieron cargar los reportes en este momento.' : 'Todavía no hay reportes publicados por la comunidad.' ?></p>
  <?php else: ?>
    <?php foreach ($reportesComunidad as $reporteComunidad): ?>
      <?php
        $tipoNormalizadoComunidad = strtolower(trim((string) $reporteComunidad['tipo']));
        $estadoNormalizadoComunidad = $normalizarEstadoComunidad($reporteComunidad['estado']);
        $estadoClaseComunidad = strpos($estadoNormalizadoComunidad, 'proceso') !== false ? 'estado-proceso' : (strpos($estadoNormalizadoComunidad, 'resuelto') !== false ? 'estado-resuelto' : (strpos($estadoNormalizadoComunidad, 'cerrado') !== false ? 'estado-cerrado' : 'estado-revision'));
        $tipoClaseComunidad = strpos($tipoNormalizadoComunidad, 'perdid') !== false ? 'etiqueta-roja' : 'etiqueta-naranja';
        $fotoComunidad = monpetUrlFotoMascota((string) $reporteComunidad['foto'], '../');
        $fechaComunidad = $reporteComunidad['fecha_reporte'] ?: $reporteComunidad['fecha_creacion'];
        $fechaComunidadTimestamp = strtotime((string) $fechaComunidad);
        $creadoComunidadTimestamp = strtotime((string) $reporteComunidad['fecha_creacion']);
      ?>
      <article class="tarjeta-reporte" data-estado="<?= $monpetEscaparPerfil($estadoNormalizadoComunidad) ?>" data-tipo="<?= $monpetEscaparPerfil($tipoNormalizadoComunidad) ?>" data-ubicacion="<?= $monpetEscaparPerfil($reporteComunidad['ubicacion']) ?>" data-creado="<?= $creadoComunidadTimestamp !== false ? $creadoComunidadTimestamp : 0 ?>" data-mio="<?= $documentoActualReporte !== '' && $documentoActualReporte === $reporteComunidad['documento_usuario'] ? '1' : '0' ?>" data-busqueda="<?= $monpetEscaparPerfil($reporteComunidad['titulo'] . ' ' . $reporteComunidad['descripcion'] . ' ' . $reporteComunidad['ubicacion']) ?>">
        <?php if ($fotoComunidad): ?><img class="imagen-reporte" src="<?= $monpetEscaparPerfil($fotoComunidad) ?>" alt="Foto adjunta al reporte"><?php else: ?><span class="imagen-reporte" role="img" aria-label="Reporte sin fotografía"><i class="fa-solid fa-paw" aria-hidden="true"></i></span><?php endif; ?>
        <div class="informacion-reporte">
          <span class="etiqueta-reporte <?= $tipoClaseComunidad ?>"><?= $monpetEscaparPerfil(strtoupper($reporteComunidad['tipo'])) ?></span>
          <h2><?= $monpetEscaparPerfil($reporteComunidad['titulo']) ?></h2>
          <p><?= $monpetEscaparPerfil($reporteComunidad['descripcion']) ?></p>
          <div class="datos-reporte">
            <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $monpetEscaparPerfil($reporteComunidad['ubicacion'] ?: 'Ubicación no registrada') ?></span>
            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= $fechaComunidadTimestamp !== false ? $monpetEscaparPerfil(date('d/m/Y H:i', $fechaComunidadTimestamp)) : 'Fecha no disponible' ?></span>
          </div>
        </div>
        <div class="acciones-reporte">
          <span class="estado-reporte <?= $estadoClaseComunidad ?>"><?= $monpetEscaparPerfil($reporteComunidad['estado'] ?: 'Pendiente') ?></span>
          <a class="boton-detalles" href="reportes_detalles.php?id=<?= (int) $reporteComunidad['id'] ?>">Ver detalles</a>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
                </div>

                <p class="paginacion-reportes">Mostrando hasta 100 reportes recientes.</p>
            </div>
        </section>

        <!-- Filtros -->
        <aside class="panel-filtros">

            <section class="tarjeta-filtros">
                <h2 class="titulo-filtros"><i class="fa-solid fa-filter"></i>  Filtros</h2>

                <label class="campo-filtro">
                    <span>Tipo de reporte</span>
                    <select id="filtroTipo">
  <option value="">Todos los tipos</option>
  <option value="perdida">Mascota perdida</option>
  <option value="encontrada">Mascota encontrada</option>
  <option value="abandono">Abandono</option>
</select>
                </label>

                <label class="campo-filtro">
                    <span>Estado</span>
                    <select id="filtroEstado">
  <option value="">Todos los estados</option>
  <option value="pendiente">Pendiente</option>
  <option value="revision">En revisión</option>
  <option value="proceso">En proceso</option>
  <option value="resuelto">Resuelto</option>
  <option value="cerrado">Cerrado</option>
</select>
                </label>

                <label class="campo-filtro">
                    <span>Ubicación</span>
                    <select id="filtroUbicacion">
                        <option>Todas las ubicaciones</option>
                        <option>Soacha</option>
                        <option>Ciudad Verde</option>
                        <option>San Mateo</option>
                    </select>
                </label>

                <label class="campo-filtro">
                    <span>Fecha</span>
                    <button type="button" class="selector-fecha" id="filtroFecha">
                        Últimos 30 días
                        <span><i class="fa-regular fa-calendar"></i></span>
                    </button>
                </label>

                <label class="opcion-mis-reportes">
                    <input type="checkbox" id="soloMisReportes" <?= $documentoActualReporte === '' ? 'disabled' : '' ?>>
                    <span>Solo mis reportes</span>
                </label>

                <button type="button" class="boton-aplicar-filtros" id="aplicarFiltros">
                    Aplicar filtros
                </button>

                <button type="button" class="boton-limpiar-filtros" id="limpiarFiltros">
                    Limpiar filtros
                </button>
            </section>

            <section class="tarjeta-consejos">
                <h2 class="titulo-consejos"><i class="fa-solid fa-user-shield"></i> Consejos de seguridad</h2>
                <p>✓ &nbsp; No te expongas al intentar rescatar un animal solo.</p>
                <p>✓ &nbsp; Verifica la zona antes de acercarte.</p>
                <p>✓ &nbsp; Contacta a las autoridades si es necesario.</p>
                <a href="consejos_cuidado.php" class="enlace-consejos">Ver más consejos&nbsp; →</a>
            </section>

            <section class="tarjeta-guia">
                <h2 class="titulo-guia">¿Cómo hacer un reporte?</h2>

                <div class="paso-guia">
                    <span>1</span>
                    <p>Observa y recopila información del caso.</p>
                </div>

                <div class="paso-guia">
                    <span>2</span>
                    <p>Haz clic en “Crear reporte” y completa los datos.</p>
                </div>

                <div class="paso-guia">
                    <span>3</span>
                    <p>Agrega fotos o videos si es posible.</p>
                </div>

                <div class="paso-guia">
                    <span>4</span>
                    <p>Nuestro equipo revisará tu reporte.</p>
                </div>
                <a href="no_disponible.php?seccion=guia-reportes" class="enlace-guia">Ver guía completa&nbsp; →</a>
            </section>
        </aside>
    </main>


<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

    <script src="../js/reportes_comunidad.js" defer></script>
</body>
</html>
