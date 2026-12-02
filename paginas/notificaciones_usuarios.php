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
$notificacionesUsuario = [];
$errorNotificaciones = false;
try {
  $consultaNotificaciones = $conexion->prepare("SELECT categoria, referencia, titulo, detalle, fecha, imagen FROM (
      SELECT 'adoption' AS categoria, s.soli_adopcion_id AS referencia,
             CONCAT('Solicitud de adopción ', COALESCE(s.estado, 'pendiente')) AS titulo,
             CONCAT('Para ', COALESCE(m.nombre, 'mascota')) AS detalle, s.fecha_solicitud AS fecha, m.foto AS imagen
      FROM solicitud_adopcion s LEFT JOIN mascota m ON m.mascota_id = s.mascota_id WHERE s.documento_usuario = ?
      UNION ALL
      SELECT 'reports', r.reporte_id, CONCAT('Reporte ', COALESCE(r.estado, 'pendiente')),
             COALESCE(r.titulo, r.tipo_reporte), r.fecha_creacion, r.foto
      FROM reporte r WHERE r.documento_usuario = ?
      UNION ALL
      SELECT 'reminders', m.mascota_id, CONCAT('Guardaste a ', m.nombre, ' en tus favoritos'),
             CONCAT('Revisa la ficha de ', m.nombre), f.fecha_me_gusta, m.foto
      FROM mascota_favorito f INNER JOIN mascota m ON m.mascota_id = f.mascota_id WHERE f.documento_usuario = ?
  ) AS eventos ORDER BY fecha DESC LIMIT 100");
  $consultaNotificaciones->bind_param('sss', $documentoUsuario, $documentoUsuario, $documentoUsuario);
  $consultaNotificaciones->execute();
  $consultaNotificaciones->bind_result($categoriaNotificacion, $referenciaNotificacion, $tituloNotificacion, $detalleNotificacion, $fechaNotificacion, $imagenNotificacion);
  while ($consultaNotificaciones->fetch()) {
    $notificacionesUsuario[] = ['categoria' => $categoriaNotificacion, 'id' => (int) $referenciaNotificacion, 'titulo' => $tituloNotificacion, 'detalle' => $detalleNotificacion, 'fecha' => $fechaNotificacion, 'imagen' => $imagenNotificacion];
  }
  $consultaNotificaciones->close();
} catch (Throwable $error) {
  error_log('MonPet notificaciones: ' . $error->getMessage());
  $errorNotificaciones = true;
}
$escaparNotificacion = static fn($dato): string => htmlspecialchars((string) ($dato ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$monpetNombreUsuario = trim((string) ($_SESSION['nombres'] ?? '') . ' ' . (string) ($_SESSION['apellidos'] ?? ''));
$nombreUsuario = $monpetNombreUsuario;
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#7542b8">
  <title>MonPet - Notificaciones</title>
  <link rel="stylesheet" href="../css/estilo_notificaciones_usuarios.css?v=20261201-monpet-reference">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="notifications-page" id="inicio">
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


  <main class="main-content notifications-main">
    <div class="notifications-layout">
      <aside class="notifications-sidebar barra-lateral-reportes account-sidebar" aria-label="Menú de mi cuenta">
        <?php $monpetMenuVerticalActual = '';
        require __DIR__ . '/../includes/menu_vertical_cuenta.php'; ?>
      </aside>

      <div class="notification-content">
        <nav class="migas-pan-reportes account-breadcrumbs" aria-label="Ruta de navegación">
          <a href="../index.php"><i class="fa-solid fa-house" aria-hidden="true"></i> Inicio</a>
          <i class="fa-solid fa-chevron-right separador-miga-reportes" aria-hidden="true"></i>
          <a href="perfil.php">Mi cuenta</a>
          <i class="fa-solid fa-chevron-right separador-miga-reportes" aria-hidden="true"></i>
          <span aria-current="page">Notificaciones</span>
        </nav>
        <div class="notification-center">
          <div class="notifications-heading">
            <div class="notifications-title"><span class="notifications-title-icon"><i class="fa-solid fa-bell"
                  aria-hidden="true"></i></span>
              <div>
                <h1>Notificaciones</h1>
                <p>Mantente al día con todo lo que pasa en MonPet.</p>
              </div>
            </div>
            <button type="button" class="mark-all-read" id="mark-all-read"><i class="fa-solid fa-list-check"
                aria-hidden="true"></i> Marcar todas como leídas</button>
          </div>
          <section class="notifications-panel" id="notifications-list">
            <div class="notification-tabs" role="tablist" aria-label="Filtrar notificaciones">
              <button class="notification-tab active" type="button" role="tab" aria-selected="true"
                data-filter="all">Todas <span class="tab-count"><?= count($notificacionesUsuario) ?></span></button>
              <button class="notification-tab" type="button" role="tab" aria-selected="false" data-filter="unread">Sin
                leer <span class="tab-count"><?= count($notificacionesUsuario) ?></span></button>
              <button class="notification-tab" type="button" role="tab" aria-selected="false" data-filter="read">Leídas
                <span class="tab-count" data-count="read">0</span></button>
            </div>
            <div class="notification-list" id="notification-list" aria-live="polite">
  <?php foreach ($notificacionesUsuario as $notificacion): ?>
    <?php
      $categoria = (string) $notificacion['categoria'];
      $rutaNotificacion = $categoria === 'adoption'
        ? 'detalle_solicitud.php?id=' . (int) $notificacion['id']
        : ($categoria === 'reports' ? 'reportes_detalles.php?id=' . (int) $notificacion['id'] : 'informacion_mascota.php?id=' . (int) $notificacion['id']);
      $iconoNotificacion = $categoria === 'adoption' ? 'fa-paw' : ($categoria === 'reports' ? 'fa-shield-dog' : 'fa-heart');
      $colorNotificacion = $categoria === 'adoption' ? 'purple' : ($categoria === 'reports' ? 'green' : 'pink');
      $fechaNotificacionTimestamp = strtotime((string) $notificacion['fecha']);
    ?>
    <article class="notification-card unread" data-id="<?= $escaparNotificacion($categoria . '-' . $notificacion['id']) ?>" data-category="<?= $escaparNotificacion($categoria) ?>" data-href="<?= $escaparNotificacion($rutaNotificacion) ?>">
      <span class="notification-icon <?= $colorNotificacion ?>"><i class="fa-solid <?= $iconoNotificacion ?>" aria-hidden="true"></i></span>
      <div class="notification-copy">
        <div class="notification-title-line"><span class="unread-dot" aria-hidden="true"></span>
          <h2><?= $escaparNotificacion($notificacion['titulo']) ?></h2>
          <time<?= $fechaNotificacionTimestamp !== false ? ' datetime="' . $escaparNotificacion(date(DATE_ATOM, $fechaNotificacionTimestamp)) . '"' : '' ?>><?= $fechaNotificacionTimestamp !== false ? $escaparNotificacion(date('d/m/Y H:i', $fechaNotificacionTimestamp)) : 'Fecha no disponible' ?></time>
        </div>
        <p><?= $escaparNotificacion($notificacion['detalle']) ?></p>
      </div>
      <i class="fa-solid fa-chevron-right notification-chevron" aria-hidden="true"></i>
    </article>
  <?php endforeach; ?></div>
            <p class="notification-empty" id="notification-empty" hidden><?php if ($errorNotificaciones): ?>No se pudieron cargar tus eventos en este momento.<?php else: ?>No hay eventos recientes de adopción, reportes o favoritos.<?php endif; ?></p>
            <p class="notifications-end" id="notifications-end">Se muestran eventos derivados de adopciones, reportes y favoritos <i class="fa-solid fa-heart"
                aria-hidden="true"></i></p>
          </section>
        </div>

        <aside class="notification-settings-column">
          <section class="notification-settings" id="notification-settings">
            <div class="settings-heading"><i class="fa-solid fa-sliders" aria-hidden="true"></i>
              <div>
                <h2>Configuración de notificaciones</h2>
                <p>Elige sobre qué temas deseas recibir notificaciones.</p>
              </div>
            </div>
            <div class="settings-options">
  <label class="setting-row"><span><i class="fa-solid fa-heart" aria-hidden="true"></i>Solicitudes de adopción</span><input type="checkbox" data-setting="adoption" checked><span class="switch" aria-hidden="true"></span></label>
  <label class="setting-row"><span><i class="fa-solid fa-shield-dog" aria-hidden="true"></i>Mis reportes</span><input type="checkbox" data-setting="reports" checked><span class="switch" aria-hidden="true"></span></label>
  <label class="setting-row"><span><i class="fa-solid fa-bell" aria-hidden="true"></i>Favoritos</span><input type="checkbox" data-setting="reminders" checked><span class="switch" aria-hidden="true"></span></label>
</div>
            <p class="settings-saved" id="settings-saved" role="status" aria-live="polite">Los eventos se derivan de MySQL; el estado de lectura y estas preferencias se guardan solo en este navegador.</p>
          </section>
          <section class="notifications-promo">
            <div class="promo-visual"><img
                src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=180&h=160&fit=crop"
                alt="Perro en adopción" loading="lazy"><img
                src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=150&h=150&fit=crop"
                alt="Gato en adopción" loading="lazy"><span><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
            </div>
            <div>
              <h2>Activa las notificaciones</h2>
              <p>Así no te perderás ninguna oportunidad para cambiar una vida.</p>
            </div>
          </section>
        </aside>
      </div>
    </div>
  </main>
  <script src="../js/script_notificaciones_usuarios.js" defer></script>
  <?php require __DIR__ . '/../includes/footer_monpet.php'; ?>
</body>

</html>
