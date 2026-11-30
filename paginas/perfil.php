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

$usuarioPerfil = null;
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
                         u.ciudad, u.direccion, u.fecha_registro, td.nombre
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
    $tipoDocumentoPerfil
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
      'tipo_documento' => $tipoDocumentoPerfil
    ];
  }
  $consultaPerfil->close();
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
$monpetFechaNacimientoMostrar = 'No registrada';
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
              <button class="photo-edit-button" id="choose-photo" type="button" aria-label="Cambiar foto de perfil"><i
                  class="fa-solid fa-camera" aria-hidden="true"></i></button>
              <input id="photo-file" type="file" accept="image/*" hidden>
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
                    aria-hidden="true"></i></span><span><strong id="favorite-count">3</strong><small>Mascotas
                    guardadas</small></span></a>
              <a class="stat-card" href="solicitudes.php"><span class="stat-icon stat-purple"><i
                    class="fa-regular fa-file-lines"
                    aria-hidden="true"></i></span><span><strong>2</strong><small>Solicitudes activas</small></span></a>
              <a class="stat-card" href="notificaciones_usuarios.php"><span class="stat-icon stat-orange"><i
                    class="fa-regular fa-flag" aria-hidden="true"></i></span><span><strong>5</strong><small>Reportes
                    realizados</small></span></a>
              <a class="stat-card" href="notificaciones_usuarios.php"><span class="stat-icon stat-green"><i
                    class="fa-solid fa-paw" aria-hidden="true"></i></span><span><strong>12</strong><small>Donaciones
                    realizadas</small></span></a>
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
                </div><a href="notificaciones_usuarios.php">Ver toda mi actividad</a>
              </div>
              <a class="activity-row" href="favoritos.php"><img
                  src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=100&h=100&fit=crop"
                  alt="Labrador"><span class="activity-type purple"><i class="fa-regular fa-heart"
                    aria-hidden="true"></i></span><span class="activity-copy"><strong>Guardaste a “Luna” en tus
                    favoritos</strong><small>Labrador · Hembra · 2 años</small></span><time>Hace 2 días</time></a>
              <a class="activity-row" href="solicitudes.php"><img
                  src="https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=100&h=100&fit=crop"
                  alt="Max"><span class="activity-type purple"><i class="fa-regular fa-file-lines"
                    aria-hidden="true"></i></span><span class="activity-copy"><strong>Solicitud de adopción
                    enviada</strong><small>Para “Max”</small><em class="status-review">En revisión</em></span><time>Hace
                  5 días</time></a>
              <a class="activity-row" href="notificaciones_usuarios.php"><img
                  src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=100&h=100&fit=crop"
                  alt="Gato encontrado"><span class="activity-type green"><i class="fa-regular fa-flag"
                    aria-hidden="true"></i></span><span class="activity-copy"><strong>Reporte
                    realizado</strong><small>Mascota encontrada en la Calle 80</small><em
                    class="status-resolved">Resuelto</em></span><time>Hace 1 semana</time></a>
              <a class="activity-row" href="notificaciones_usuarios.php"><span class="activity-image-placeholder"><i
                    class="fa-regular fa-calendar" aria-hidden="true"></i></span><span class="activity-type purple"><i
                    class="fa-regular fa-calendar" aria-hidden="true"></i></span><span
                  class="activity-copy"><strong>Donación realizada</strong><small>Gracias por ayudar a más
                    peluditos</small></span><time class="activity-amount">$50.000 COP<br><small>Hace 2
                    semanas</small></time></a>
            </section>
          </div>
        </div>
      </div>
    </div>
  </main>

  <dialog class="edit-profile-dialog" id="edit-profile-dialog" aria-labelledby="edit-profile-title">
    <form id="edit-profile-form" method="dialog">
      <div class="dialog-heading">
        <div>
          <h2 id="edit-profile-title">Editar perfil</h2>
          <p>Actualiza tus datos personales.</p>
        </div><button class="dialog-close" type="button" id="close-edit-profile" aria-label="Cerrar">&times;</button>
      </div>
      <div class="edit-fields">
        <label>Nombre completo<input name="name" autocomplete="name" required maxlength="80"></label>
        <label>Correo electrónico<input name="email" type="email" autocomplete="email" required maxlength="120"></label>
        <label>Teléfono<input name="phone" type="tel" autocomplete="tel" maxlength="30"></label>
        <label>Tipo de documento<select name="documentType">
            <option>Cédula de ciudadanía</option>
            <option>Cédula de extranjería</option>
            <option>Pasaporte</option>
          </select></label>
        <label>Número de documento<input name="documentNumber" inputmode="numeric" maxlength="30"></label>
        <label>Fecha de nacimiento<input name="birthDate" type="date"></label>
        <label>Dirección<input name="address" autocomplete="street-address" maxlength="120"></label>
        <label>Ciudad y departamento<input name="city" autocomplete="address-level2" maxlength="100"></label>
      </div>
      <p class="profile-save-message" id="profile-save-message" role="status" aria-live="polite"></p>
      <div class="dialog-actions"><button type="button" class="cancel-edit"
          id="cancel-edit-profile">Cancelar</button><button type="submit" class="save-profile">Guardar cambios</button>
      </div>
    </form>
  </dialog>

  <?php require __DIR__ . '/../includes/footer_monpet.php'; ?>
  <script src="../js/script_perfil.js" defer></script>
</body>

</html>