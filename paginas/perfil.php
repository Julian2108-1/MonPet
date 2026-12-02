<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

$documentoUsuario = trim((string) ($_SESSION['documento_usuario'] ?? ''));
if ($documentoUsuario === '') {
  header('Location: iniciar_sesion.php');
  exit;
}

require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';

$usuarioPerfil = null;
$conteoFavoritosPerfil = 0;
$conteoSolicitudesPerfil = 0;
$conteoReportesPerfil = 0;
$actividadPerfil = [];
try {
  // La columna telefono se agrega mediante la migración 006. Si esa migración
  // aún no se ejecutó, se presenta como no registrada sin bloquear el perfil.
  $columnaTelefono = $conexion->query("SHOW COLUMNS FROM usuario LIKE 'telefono'");
  $telefonoDisponible = $columnaTelefono instanceof mysqli_result && $columnaTelefono->num_rows > 0;
  if ($columnaTelefono instanceof mysqli_result) {
    $columnaTelefono->free();
  }
  $campoTelefono = $telefonoDisponible ? 'u.telefono' : "''";

  $sqlPerfil = "SELECT u.nombres, u.apellidos, u.correo, $campoTelefono AS telefono,
                         u.ciudad, u.direccion, u.fecha_registro, td.nombre, u.fecha_nacimiento
                  FROM usuario u
                  LEFT JOIN tipo_documento td ON td.tipo_documento_id = u.tipo_documento_id
                  WHERE u.documento_usuario = ?
                  LIMIT 1";
  $consultaPerfil = $conexion->prepare($sqlPerfil);
  $consultaPerfil->bind_param('s', $documentoUsuario);
  $consultaPerfil->execute();
  $consultaPerfil->bind_result(
    $nombresPerfil,
    $apellidosPerfil,
    $correoPerfil,
    $telefonoPerfil,
    $ciudadPerfil,
    $direccionPerfil,
    $fechaRegistroPerfil,
    $tipoDocumentoPerfil,
    $nacimientoPerfil
  );

  if ($consultaPerfil->fetch()) {
    $usuarioPerfil = [
      'nombres' => $nombresPerfil,
      'apellidos' => $apellidosPerfil,
      'correo' => $correoPerfil,
      'telefono' => $telefonoPerfil,
      'ciudad' => $ciudadPerfil,
      'direccion' => $direccionPerfil,
      'fecha_registro' => $fechaRegistroPerfil,
      'tipo_documento' => $tipoDocumentoPerfil,
      'fecha_nacimiento' => $nacimientoPerfil
    ];
  }
  $consultaPerfil->close();

  $consultaConteo = $conexion->prepare('SELECT COUNT(*) FROM mascota_favorito WHERE documento_usuario = ?');
  $consultaConteo->bind_param('s', $documentoUsuario);
  $consultaConteo->execute();
  $consultaConteo->bind_result($conteoFavoritosPerfil);
  $consultaConteo->fetch();
  $consultaConteo->close();

  $consultaConteo = $conexion->prepare("SELECT COUNT(*) FROM solicitud_adopcion WHERE documento_usuario = ? AND LOWER(REPLACE(estado, 'ó', 'o')) IN ('pendiente', 'en revision', 'en proceso')");
  $consultaConteo->bind_param('s', $documentoUsuario);
  $consultaConteo->execute();
  $consultaConteo->bind_result($conteoSolicitudesPerfil);
  $consultaConteo->fetch();
  $consultaConteo->close();

  $consultaConteo = $conexion->prepare('SELECT COUNT(*) FROM reporte WHERE documento_usuario = ?');
  $consultaConteo->bind_param('s', $documentoUsuario);
  $consultaConteo->execute();
  $consultaConteo->bind_result($conteoReportesPerfil);
  $consultaConteo->fetch();
  $consultaConteo->close();

  $consultaActividad = $conexion->prepare("SELECT tipo, referencia_id, titulo, detalle, fecha, imagen FROM (
      SELECT 'favorito' AS tipo, m.mascota_id AS referencia_id, CONCAT('Guardaste a ', m.nombre, ' en tus favoritos') AS titulo,
             CONCAT(COALESCE(e.nombre, 'Mascota'), ' · ', COALESCE(r.nombre, 'Raza no registrada')) AS detalle,
             f.fecha_me_gusta AS fecha, m.foto AS imagen
      FROM mascota_favorito f INNER JOIN mascota m ON m.mascota_id = f.mascota_id
      LEFT JOIN raza r ON r.raza_id = m.raza_id LEFT JOIN especie e ON e.id_especie = r.id_especie
      WHERE f.documento_usuario = ?
      UNION ALL
      SELECT 'solicitud', s.soli_adopcion_id, 'Solicitud de adopción enviada',
             CONCAT('Para ', COALESCE(m.nombre, 'mascota'), ' · ', COALESCE(s.estado, 'pendiente')),
             s.fecha_solicitud, m.foto
      FROM solicitud_adopcion s LEFT JOIN mascota m ON m.mascota_id = s.mascota_id
      WHERE s.documento_usuario = ?
      UNION ALL
      SELECT 'reporte', r.reporte_id, 'Creaste un reporte', CONCAT(COALESCE(r.titulo, r.tipo_reporte), ' · ', COALESCE(r.estado, 'pendiente')),
             r.fecha_creacion, r.foto
      FROM reporte r WHERE r.documento_usuario = ?
  ) AS actividad ORDER BY fecha DESC LIMIT 4");
  $consultaActividad->bind_param('sss', $documentoUsuario, $documentoUsuario, $documentoUsuario);
  $consultaActividad->execute();
  $consultaActividad->bind_result($tipoActividad, $referenciaActividad, $tituloActividad, $detalleActividad, $fechaActividad, $imagenActividad);
  while ($consultaActividad->fetch()) {
    $actividadPerfil[] = ['tipo' => $tipoActividad, 'id' => (int) $referenciaActividad, 'titulo' => $tituloActividad, 'detalle' => $detalleActividad, 'fecha' => $fechaActividad, 'imagen' => $imagenActividad];
  }
  $consultaActividad->close();
} catch (Throwable $error) {
  error_log('MonPet perfil: no se pudo consultar el usuario: ' . $error->getMessage());
  http_response_code(500);
  exit('No fue posible cargar la información de tu perfil. Inténtalo más tarde.');
}

if ($usuarioPerfil === null) {
  http_response_code(404);
  exit('No se encontró una cuenta asociada a la sesión actual.');
}

$monpetEscapar = static fn($valor): string => htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$monpetNombreCompleto = trim((string) $usuarioPerfil['nombres'] . ' ' . (string) $usuarioPerfil['apellidos']);
$monpetCorreoMostrar = trim((string) ($usuarioPerfil['correo'] ?? '')) ?: 'No registrado';
$monpetTelefonoMostrar = trim((string) ($usuarioPerfil['telefono'] ?? '')) ?: 'No registrado';
$monpetCiudadMostrar = trim((string) ($usuarioPerfil['ciudad'] ?? '')) ?: 'No registrada';
$monpetDireccionMostrar = trim((string) ($usuarioPerfil['direccion'] ?? '')) ?: 'No registrada';
$monpetDocumentoMostrar = $documentoUsuario;
$monpetTipoDocumentoMostrar = trim((string) ($usuarioPerfil['tipo_documento'] ?? '')) ?: 'No registrado';
$fechaRegistroTimestamp = !empty($usuarioPerfil['fecha_registro']) ? strtotime((string) $usuarioPerfil['fecha_registro']) : false;
$monpetFechaRegistroMostrar = $fechaRegistroTimestamp !== false ? date('d/m/Y', $fechaRegistroTimestamp) : 'No disponible';
$fechaNacimientoTimestamp = !empty($usuarioPerfil['fecha_nacimiento']) ? strtotime((string) $usuarioPerfil['fecha_nacimiento']) : false;
$monpetFechaNacimientoMostrar = $fechaNacimientoTimestamp !== false ? date('d/m/Y', $fechaNacimientoTimestamp) : 'No registrada';
$nombreUsuario = $monpetNombreCompleto;

// Mantener actualizados los datos de cabecera con la información real de la cuenta.
$_SESSION['nombres'] = (string) $usuarioPerfil['nombres'];
$_SESSION['apellidos'] = (string) $usuarioPerfil['apellidos'];
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#7542b8">
  <title>MonPet - Mi perfil</title>
  <link rel="stylesheet" href="../css/estilo_perfil.css?v=20261201-monpet-reference">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="profile-page" id="inicio">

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
    $monpetVisitanteAccionesComoBotones = true;
    require __DIR__ . '/../includes/menu_horizontal.php';
    require __DIR__ . '/../includes/acciones_usuario.php';
    ?>
  </header>


  <main class="main-content profile-main">
    <div class="profile-layout account-layout">
      <aside class="profile-sidebar barra-lateral-reportes account-sidebar" aria-label="Menú de mi cuenta">
        <?php $monpetMenuVerticalActual = 'perfil';
        require __DIR__ . '/../includes/menu_vertical_cuenta.php'; ?>
      </aside>

      <div class="profile-main-column">
        <nav class="migas-pan-reportes account-breadcrumbs" aria-label="Ruta de navegación">
          <a href="../index.php"><i class="fa-solid fa-house" aria-hidden="true"></i> Inicio</a>
          <i class="fa-solid fa-chevron-right separador-miga-reportes" aria-hidden="true"></i>
          <a href="perfil.php">Mi cuenta</a>
          <i class="fa-solid fa-chevron-right separador-miga-reportes" aria-hidden="true"></i>
          <span aria-current="page">Mi perfil</span>
        </nav>

        <div class="profile-heading">
          <div class="profile-heading-title">
            <span class="profile-heading-icon"><i class="fa-regular fa-user" aria-hidden="true"></i></span>
            <div>
              <h1>Mi perfil</h1>
              <p>Gestiona tu información y revisa tu actividad en MonPet.</p>
            </div>
          </div>
          <a class="edit-profile-button" href="configuracion.php#informacion-cuenta"><i class="fa-solid fa-pen"
              aria-hidden="true"></i> Editar perfil</a>
        </div>


        <div class="profile-content" id="perfil-resumen">
          <section class="profile-summary" aria-label="Resumen del perfil">
            <div class="profile-photo-wrap">
              <img id="profile-photo"
                src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=320&h=320&fit=crop&crop=faces"
                alt="Foto de perfil del usuario">
                  <button class="photo-edit-button" id="choose-photo" type="button" disabled title="La cuenta no tiene almacenamiento de foto de perfil" aria-label="La cuenta no tiene almacenamiento de foto de perfil"><i
                  class="fa-solid fa-camera" aria-hidden="true"></i></button>
            </div>
            <div class="profile-identity">
              <h2><span class="profile-name">
                  <?= $monpetEscapar($monpetNombreCompleto) ?>
                </span><i class="fa-solid fa-certificate verified-mark" title="Usuario verificado"
                  aria-label="Usuario verificado"></i></h2>
              <div class="identity-email"><span class="profile-email">
                  <?= $monpetEscapar($monpetCorreoMostrar) ?>
                </span><span class="verified-label">Usuario verificado</span></div>
              <p class="profile-bio">Amante de los animales y comprometida con su bienestar. Quiero ayudar a brindar un
                hogar lleno de amor.</p>
              <p class="identity-detail"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span
                  class="profile-location">
                  <?= $monpetEscapar($monpetCiudadMostrar) ?>
                </span></p>
              <p class="identity-detail"><i class="fa-regular fa-calendar" aria-hidden="true"></i>Miembro desde
                <?= $monpetEscapar($monpetFechaRegistroMostrar) ?>
              </p>
            </div>
            <div class="profile-stats" aria-label="Estadísticas de la cuenta">
              <a class="stat-card" href="favoritos.php"><span class="stat-icon stat-purple"><i class="fa-solid fa-heart"
                  aria-hidden="true"></i></span><span><strong id="favorite-count"><?= (int) $conteoFavoritosPerfil ?></strong><small>Mascotas
                    guardadas</small></span></a>
              <a class="stat-card" href="solicitudes.php"><span class="stat-icon stat-purple"><i
                    class="fa-regular fa-file-lines"
                    aria-hidden="true"></i></span><span><strong><?= (int) $conteoSolicitudesPerfil ?></strong><small>Solicitudes activas</small></span></a>
              <a class="stat-card" href="perfil_usuario_reportes.php"><span class="stat-icon stat-orange"><i
                    class="fa-regular fa-flag" aria-hidden="true"></i></span><span><strong><?= (int) $conteoReportesPerfil ?></strong><small>Reportes
                    realizados</small></span></a>
              <a class="stat-card" href="no_disponible.php?seccion=donaciones"><span class="stat-icon stat-green"><i
                    class="fa-solid fa-paw" aria-hidden="true"></i></span><span><strong>—</strong><small>Donaciones
                    registradas</small></span></a>
            </div>
          </section>

          <div class="profile-details-grid">
            <section class="profile-panel personal-panel">
              <div class="panel-title"><i class="fa-regular fa-user" aria-hidden="true"></i>
                <h2>Información personal</h2>
              </div>
              <dl class="personal-data">
                <div>
                  <dt>Nombre completo:</dt>
                  <dd data-profile-field="name">
                    <?= $monpetEscapar($monpetNombreCompleto) ?>
                  </dd>
                </div>
                <div>
                  <dt>Tipo de documento:</dt>
                  <dd data-profile-field="documentType">
                    <?= $monpetEscapar($monpetTipoDocumentoMostrar) ?>
                  </dd>
                </div>
                <div>
                  <dt>Número de documento:</dt>
                  <dd data-profile-field="documentNumber">
                    <?= $monpetEscapar($monpetDocumentoMostrar) ?>
                  </dd>
                </div>
                <div>
                  <dt>Teléfono:</dt>
                  <dd data-profile-field="phone">
                    <?= $monpetEscapar($monpetTelefonoMostrar) ?>
                  </dd>
                </div>
                <div>
                  <dt>Correo electrónico:</dt>
                  <dd data-profile-field="email">
                    <?= $monpetEscapar($monpetCorreoMostrar) ?>
                  </dd>
                </div>
                <div>
                  <dt>Fecha de nacimiento:</dt>
                  <dd data-profile-field="birthDate">
                    <?= $monpetEscapar($monpetFechaNacimientoMostrar) ?>
                  </dd>
                </div>
                <div>
                  <dt>Dirección:</dt>
                  <dd><span data-profile-field="address">
                      <?= $monpetEscapar($monpetDireccionMostrar) ?>
                    </span><br><span data-profile-field="city">
                      <?= $monpetEscapar($monpetCiudadMostrar) ?>
                    </span></dd>
                </div>
              </dl>
              <div class="privacy-note"><span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
                <div><strong>Tu información está protegida</strong>
                  <p>MonPet cuida tus datos y nunca los compartimos con terceros. Consulta nuestra <a
                      href="no_disponible.php?seccion=terminos">Política de Privacidad</a>.</p>
                </div>
              </div>
            </section>

            <section class="profile-panel activity-panel" id="actividad-reciente">
              <div class="activity-heading">
                <div class="panel-title"><i class="fa-regular fa-clock" aria-hidden="true"></i>
                  <h2>Actividad reciente</h2>
                </div><a href="perfil_usuario_reportes.php">Ver mis reportes</a>
              </div>
              <?php if (!$actividadPerfil): ?>
                <p class="activity-row" role="status">Aún no tienes actividad registrada.</p>
              <?php else: ?>
                <?php foreach ($actividadPerfil as $actividad): ?>
                  <?php
                    $tipo = (string) $actividad['tipo'];
                    $destinoActividad = $tipo === 'solicitud'
                      ? 'detalle_solicitud.php?id=' . (int) $actividad['id']
                      : ($tipo === 'reporte' ? 'reportes_detalles.php?id=' . (int) $actividad['id'] : 'informacion_mascota.php?id=' . (int) $actividad['id']);
                    $iconoActividad = $tipo === 'solicitud' ? 'fa-file-lines' : ($tipo === 'reporte' ? 'fa-flag' : 'fa-heart');
                    $claseActividad = $tipo === 'reporte' ? 'green' : 'purple';
                    $fotoActividad = monpetUrlFotoMascota((string) ($actividad['imagen'] ?? ''), '../');
                    $fechaActividadTimestamp = strtotime((string) ($actividad['fecha'] ?? ''));
                  ?>
                  <a class="activity-row" href="<?= $monpetEscapar($destinoActividad) ?>">
                    <?php if ($fotoActividad): ?>
                      <img src="<?= $monpetEscapar($fotoActividad) ?>" alt="">
                    <?php else: ?>
                      <span class="activity-image-placeholder"><i class="fa-solid fa-paw" aria-hidden="true"></i></span>
                    <?php endif; ?>
                    <span class="activity-type <?= $claseActividad ?>"><i class="fa-regular <?= $iconoActividad ?>" aria-hidden="true"></i></span>
                    <span class="activity-copy"><strong><?= $monpetEscapar($actividad['titulo']) ?></strong><small><?= $monpetEscapar($actividad['detalle']) ?></small></span>
                    <time<?= $fechaActividadTimestamp !== false ? ' datetime="' . $monpetEscapar(date(DATE_ATOM, $fechaActividadTimestamp)) . '"' : '' ?>><?= $fechaActividadTimestamp !== false ? $monpetEscapar(date('d/m/Y', $fechaActividadTimestamp)) : 'Fecha no disponible' ?></time>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
            </section>
          </div>
        </div>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

</body>

</html>
