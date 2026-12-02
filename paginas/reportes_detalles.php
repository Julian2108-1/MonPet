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
require_once __DIR__ . '/../includes/mascotas_vista.php';
$documentoReporteDetalle = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$idReporteDetalle = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$reporteDetalle = null;
$fotosReporteDetalle = [];
$mensajeReporteDetalle = '';
$errorReporteDetalle = false;
if ($idReporteDetalle === false || $idReporteDetalle === null) {
    http_response_code(400);
    $mensajeReporteDetalle = 'El identificador de reporte no es válido.';
} else {
    try {
        $consultaDetalleReporte = $conexion->prepare('SELECT reporte_id, tipo_reporte, estado, titulo, descripcion, especie, raza, color, fecha_reporte, foto, ubicacion, direccion_privada, latitud, longitud, documento_usuario, publicar_contacto, nombre_contacto, telefono_contacto, correo_contacto, medio_contacto, fecha_creacion, fecha_actualizacion FROM reporte WHERE reporte_id = ? LIMIT 1');
        $consultaDetalleReporte->bind_param('i', $idReporteDetalle);
        $consultaDetalleReporte->execute();
        $consultaDetalleReporte->bind_result($idDB, $tipoDB, $estadoDB, $tituloDB, $descripcionDB, $especieDB, $razaDB, $colorDB, $fechaDB, $fotoDB, $ubicacionDB, $direccionDB, $latitudDB, $longitudDB, $documentoDB, $publicarDB, $nombreContactoDB, $telefonoContactoDB, $correoContactoDB, $medioContactoDB, $creadoDB, $actualizadoDB);
        if ($consultaDetalleReporte->fetch()) {
            $reporteDetalle = ['id' => (int) $idDB, 'tipo' => $tipoDB, 'estado' => $estadoDB, 'titulo' => $tituloDB, 'descripcion' => $descripcionDB, 'especie' => $especieDB, 'raza' => $razaDB, 'color' => $colorDB, 'fecha' => $fechaDB, 'foto' => $fotoDB, 'ubicacion' => $ubicacionDB, 'direccion' => $direccionDB, 'latitud' => $latitudDB, 'longitud' => $longitudDB, 'documento' => $documentoDB, 'publicar_contacto' => (bool) $publicarDB, 'nombre_contacto' => $nombreContactoDB, 'telefono_contacto' => $telefonoContactoDB, 'correo_contacto' => $correoContactoDB, 'medio_contacto' => $medioContactoDB, 'creado' => $creadoDB, 'actualizado' => $actualizadoDB];
        }
        $consultaDetalleReporte->close();
        if ($reporteDetalle) {
            $consultaFotosReporte = $conexion->prepare('SELECT ruta_foto FROM reporte_foto WHERE reporte_id = ? ORDER BY reporte_foto_id');
            $consultaFotosReporte->bind_param('i', $idReporteDetalle);
            $consultaFotosReporte->execute();
            $consultaFotosReporte->bind_result($rutaFotoReporte);
            while ($consultaFotosReporte->fetch()) $fotosReporteDetalle[] = (string) $rutaFotoReporte;
            $consultaFotosReporte->close();
            if (!empty($reporteDetalle['foto'])) array_unshift($fotosReporteDetalle, (string) $reporteDetalle['foto']);
            $fotosReporteDetalle = array_values(array_unique($fotosReporteDetalle));
        } else {
            http_response_code(404);
            $mensajeReporteDetalle = 'No encontramos ese reporte.';
        }
    } catch (Throwable $error) {
        error_log('MonPet detalle de reporte: ' . $error->getMessage());
        http_response_code(500);
        $errorReporteDetalle = true;
        $mensajeReporteDetalle = 'No fue posible cargar este reporte en este momento.';
    }
}
$esPropietarioReporteDetalle = $reporteDetalle !== null && $documentoReporteDetalle !== '' && hash_equals((string) $reporteDetalle['documento'], $documentoReporteDetalle);
$puedeVerContactoReporteDetalle = $reporteDetalle !== null && ($esPropietarioReporteDetalle || $reporteDetalle['publicar_contacto']);
$ubicacionMostrarReporteDetalle = $reporteDetalle ? ($esPropietarioReporteDetalle && trim((string) $reporteDetalle['direccion']) !== '' ? $reporteDetalle['direccion'] : $reporteDetalle['ubicacion']) : '';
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
    <?php if ($esPropietarioReporteDetalle): ?>
      <a href="perfil_usuario_reportes.php">Mis reportes</a>
    <?php else: ?>
      <a href="reportes_comunidad.php">Reportes Comunidad</a>
    <?php endif; ?>
    <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
    <span>Detalle del reporte</span>
  </div>

  <?php if (!$reporteDetalle): ?>
    <section class="encabezado-reporte"><div class="titulo-reporte-contenedor"><div class="icono-titulo-reporte"><i class="fa-solid fa-flag"></i></div><div><h1>Detalle del reporte</h1><p role="status"><?= $monpetEscaparPerfil($mensajeReporteDetalle) ?></p></div></div><a href="reportes_comunidad.php" class="boton-volver-reportes"><i class="fa-solid fa-arrow-left"></i> Volver a reportes</a></section>
  <?php else: ?>
    <?php
      $fechaIncidenteDetalle = strtotime((string) ($reporteDetalle['fecha'] ?: $reporteDetalle['creado']));
      $fechaCreacionDetalle = strtotime((string) $reporteDetalle['creado']);
      $fechaActualizacionDetalle = strtotime((string) $reporteDetalle['actualizado']);
      $estadoDetalleNormalizado = strtolower(trim((string) $reporteDetalle['estado']));
      $estadoDetalleNormalizado = strtr($estadoDetalleNormalizado, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
      $iconoEstadoDetalle = strpos($estadoDetalleNormalizado, 'resuelt') !== false ? 'fa-circle-check' : (strpos($estadoDetalleNormalizado, 'cerrad') !== false ? 'fa-lock' : 'fa-arrows-rotate');
      $fotoPrincipalReporte = $fotosReporteDetalle ? monpetUrlFotoMascota($fotosReporteDetalle[0], '../') : null;
      $detallesMascotaReporte = array_filter([
        trim((string) $reporteDetalle['especie']),
        trim((string) $reporteDetalle['raza']),
        trim((string) $reporteDetalle['color']),
      ]);
    ?>
    <section class="encabezado-reporte">
      <div class="titulo-reporte-contenedor"><div class="icono-titulo-reporte"><i class="fa-solid fa-flag"></i></div><div><h1><?= $monpetEscaparPerfil($reporteDetalle['titulo']) ?></h1><p>ID del reporte: <strong>#<?= (int) $reporteDetalle['id'] ?></strong></p></div></div>
      <a href="<?= $esPropietarioReporteDetalle ? 'perfil_usuario_reportes.php' : 'reportes_comunidad.php' ?>" class="boton-volver-reportes"><i class="fa-solid fa-arrow-left"></i> Volver a reportes</a>
    </section>

    <section class="tarjeta-resumen-reporte">
      <div class="bloque-estado-reporte">
        <span class="titulo-pequeno-reporte">Estado actual</span>
        <div class="estado-reporte-proceso"><i class="fa-solid <?= $iconoEstadoDetalle ?>"></i><span><?= $monpetEscaparPerfil($reporteDetalle['estado'] ?: 'Pendiente') ?></span></div>
        <p><?= $monpetEscaparPerfil($reporteDetalle['titulo']) ?></p>
        <small>Consulta aquí la información registrada por el usuario.</small>
      </div>
      <div class="separador-resumen-reporte"></div>
      <div class="bloque-fecha-reporte">
        <div class="dato-fecha-reporte"><div class="icono-fecha-reporte"><i class="fa-regular fa-calendar"></i></div><div><span>Fecha del reporte</span><strong><?= $fechaIncidenteDetalle !== false ? $monpetEscaparPerfil(date('d/m/Y H:i', $fechaIncidenteDetalle)) : 'No registrada' ?></strong></div></div>
        <div class="dato-fecha-reporte"><div class="icono-fecha-reporte"><i class="fa-solid fa-arrows-rotate"></i></div><div><span>Última actualización</span><strong><?= $fechaActualizacionDetalle !== false ? $monpetEscaparPerfil(date('d/m/Y H:i', $fechaActualizacionDetalle)) : 'No registrada' ?></strong></div></div>
      </div>
      <div class="icono-escudo-reporte"><i class="fa-solid fa-shield-halved"></i></div>
    </section>

    <section class="fila-informacion-reporte">
      <article class="tarjeta-mascota-reporte">
        <div class="titulo-seccion-tarjeta"><span>Información del animal</span></div>
        <div class="contenido-mascota-reporte">
          <div class="contenedor-imagen-mascota-reporte">
            <?php if ($fotoPrincipalReporte): ?><img src="<?= $monpetEscaparPerfil($fotoPrincipalReporte) ?>" alt="Foto adjunta al reporte"><?php else: ?><span role="img" aria-label="Reporte sin fotografía"><i class="fa-solid fa-paw"></i></span><?php endif; ?>
          </div>
          <div class="datos-mascota-reporte">
            <h2><?= $monpetEscaparPerfil($reporteDetalle['titulo']) ?></h2>
            <?php if ($detallesMascotaReporte): ?><p><?= $monpetEscaparPerfil(implode(' · ', $detallesMascotaReporte)) ?></p><?php endif; ?>
            <span class="etiqueta-mascota-perdida"><?= $monpetEscaparPerfil($reporteDetalle['tipo']) ?></span>
          </div>
        </div>
      </article>
      <article class="tarjeta-ubicacion-reporte">
        <div class="titulo-seccion-tarjeta"><span><i class="fa-solid fa-location-dot"></i> Ubicación del incidente</span></div>
        <div class="direccion-incidente"><p><?= $monpetEscaparPerfil($ubicacionMostrarReporteDetalle ?: 'Ubicación no registrada') ?></p></div>
        <?php if ($esPropietarioReporteDetalle && $reporteDetalle['latitud'] !== null && $reporteDetalle['longitud'] !== null): ?>
          <p><?= $monpetEscaparPerfil((string) $reporteDetalle['latitud']) ?>, <?= $monpetEscaparPerfil((string) $reporteDetalle['longitud']) ?></p>
        <?php endif; ?>
      </article>
    </section>

    <section class="tarjeta-descripcion-detalles">
      <div class="bloque-descripcion-reporte"><h3>Descripción del reporte</h3><p><?= nl2br($monpetEscaparPerfil($reporteDetalle['descripcion'])) ?></p></div>
      <div class="separador-descripcion-detalles"></div>
      <div class="bloque-detalles-reporte">
        <h3>Detalles del reporte</h3>
        <div class="lista-detalles-reporte">
          <div class="dato-detalle"><i class="fa-solid fa-file-lines"></i><span>Tipo de reporte</span><strong><?= $monpetEscaparPerfil($reporteDetalle['tipo']) ?></strong></div>
          <div class="dato-detalle"><i class="fa-regular fa-calendar"></i><span>Fecha del incidente</span><strong><?= $fechaIncidenteDetalle !== false ? $monpetEscaparPerfil(date('d/m/Y', $fechaIncidenteDetalle)) : 'No registrada' ?></strong></div>
          <div class="dato-detalle"><i class="fa-solid fa-user"></i><span>Reportado por</span><strong><?= $esPropietarioReporteDetalle ? 'Tú' : 'Usuario de MonPet' ?></strong></div>
          <div class="dato-detalle"><i class="fa-solid fa-circle-check"></i><span>Estado actual</span><strong class="texto-estado-detalle"><?= $monpetEscaparPerfil($reporteDetalle['estado'] ?: 'Pendiente') ?></strong></div>
          <?php if ($puedeVerContactoReporteDetalle): ?>
            <?php if ($reporteDetalle['nombre_contacto']): ?><div class="dato-detalle"><i class="fa-solid fa-user"></i><span>Contacto</span><strong><?= $monpetEscaparPerfil($reporteDetalle['nombre_contacto']) ?></strong></div><?php endif; ?>
            <?php if ($reporteDetalle['telefono_contacto']): ?><div class="dato-detalle"><i class="fa-solid fa-phone"></i><span>Teléfono de contacto</span><strong><?= $monpetEscaparPerfil($reporteDetalle['telefono_contacto']) ?></strong></div><?php endif; ?>
            <?php if ($reporteDetalle['correo_contacto']): ?><div class="dato-detalle"><i class="fa-regular fa-envelope"></i><span>Correo electrónico</span><strong><?= $monpetEscaparPerfil($reporteDetalle['correo_contacto']) ?></strong></div><?php endif; ?>
            <?php if ($reporteDetalle['medio_contacto']): ?><div class="dato-detalle"><i class="fa-regular fa-comment"></i><span>Método de contacto preferido</span><strong><?= $monpetEscaparPerfil($reporteDetalle['medio_contacto']) ?></strong></div><?php endif; ?>
          <?php else: ?>
            <p role="status">El autor no autorizó publicar sus datos de contacto.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="tarjeta-imagenes-reporte">
      <div class="encabezado-imagenes-reporte"><h3>Imágenes adjuntas</h3></div>
      <div class="contenido-imagenes-reporte">
        <div class="galeria-imagenes-reporte">
          <?php foreach ($fotosReporteDetalle as $fotoReporte): ?>
            <?php $fotoReporteUrl = monpetUrlFotoMascota($fotoReporte, '../'); ?>
            <?php if ($fotoReporteUrl): ?><div class="imagen-adjunta-reporte"><img src="<?= $monpetEscaparPerfil($fotoReporteUrl) ?>" alt="Imagen adjunta al reporte"></div><?php endif; ?>
          <?php endforeach; ?>
          <?php if (!$fotosReporteDetalle): ?><p role="status">Este reporte no tiene fotografías adjuntas.</p><?php endif; ?>
        </div>
      </div>
    </section>

    <section class="tarjeta-historial-reporte">
      <h3>Historial del reporte</h3>
      <div class="linea-tiempo-reporte">
        <div class="evento-historial-reporte">
          <div class="icono-evento-historial"><i class="fa-solid fa-check"></i></div>
          <div class="contenido-evento-historial"><strong>Reporte creado</strong><p>Este es el registro de creación disponible.</p></div>
          <time<?= $fechaCreacionDetalle !== false ? ' datetime="' . $monpetEscaparPerfil(date(DATE_ATOM, $fechaCreacionDetalle)) . '"' : '' ?>><?= $fechaCreacionDetalle !== false ? $monpetEscaparPerfil(date('d/m/Y H:i', $fechaCreacionDetalle)) : 'Fecha no disponible' ?></time>
        </div>
      </div>
      <p role="note">La base de datos no conserva un historial de cambios del reporte.</p>
    </section>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

</body>
</html>
