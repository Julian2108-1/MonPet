<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
$documentoUsuario = trim((string) ($_SESSION['documento_usuario'] ?? ''));
if ($documentoUsuario === '') {
  header('Location: iniciar_sesion.php');
  exit;
}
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
                data-filter="all">Todas <span class="tab-count">5</span></button>
              <button class="notification-tab" type="button" role="tab" aria-selected="false" data-filter="unread">Sin
                leer <span class="tab-count">5</span></button>
              <button class="notification-tab" type="button" role="tab" aria-selected="false" data-filter="read">Leídas
                <span class="tab-count">0</span></button>
            </div>
            <div class="notification-list" id="notification-list" aria-live="polite">
              <article class="notification-card unread" data-id="adoption-luna" data-category="adoption">
                <span class="notification-icon purple"><i class="fa-solid fa-paw" aria-hidden="true"></i></span>
                <div class="notification-copy">
                  <div class="notification-title-line"><span class="unread-dot" aria-hidden="true"></span>
                    <h2>¡Tu solicitud para adoptar a Luna ha sido aprobada!</h2><time datetime="2026-11-24T08:30">Hace
                      30 min</time>
                  </div>
                  <p>Felicidades. Nuestro equipo se pondrá en contacto contigo para los siguientes pasos.</p>
                </div><i class="fa-solid fa-chevron-right notification-chevron" aria-hidden="true"></i>
              </article>
              <article class="notification-card unread" id="report-015" data-id="report-015" data-category="reports">
                <span class="notification-icon green"><i class="fa-solid fa-shield-dog" aria-hidden="true"></i></span>
                <div class="notification-copy">
                  <div class="notification-title-line"><span class="unread-dot" aria-hidden="true"></span>
                    <h2>Tu reporte #RPT-2026-015 está en proceso</h2><time datetime="2026-11-24T06:30">Hace 2
                      horas</time>
                  </div>
                  <p>Hemos asignado tu reporte a nuestro equipo. Te mantendremos informado.</p>
                </div><i class="fa-solid fa-chevron-right notification-chevron" aria-hidden="true"></i>
              </article>
              <article class="notification-card unread" id="adoption-event" data-id="adoption-event"
                data-category="events">
                <span class="notification-icon amber"><i class="fa-solid fa-calendar-days"
                    aria-hidden="true"></i></span>
                <div class="notification-copy">
                  <div class="notification-title-line"><span class="unread-dot" aria-hidden="true"></span>
                    <h2>Nueva jornada de adopción cerca de ti</h2><time datetime="2026-11-23T10:15">Ayer, 10:15 a.
                      m.</time>
                  </div>
                  <p>Este sábado habrá una jornada de adopción en el Parque La Floresta. ¡Te esperamos!</p>
                </div><i class="fa-solid fa-chevron-right notification-chevron" aria-hidden="true"></i>
              </article>
              <article class="notification-card unread" data-id="favorite-buddy" data-category="reminders">
                <span class="notification-icon pink"><i class="fa-solid fa-heart" aria-hidden="true"></i></span>
                <div class="notification-copy">
                  <div class="notification-title-line"><span class="unread-dot" aria-hidden="true"></span>
                    <h2>Buddy fue guardado en tus favoritos</h2><time datetime="2026-11-23T08:45">Ayer, 08:45 a.
                      m.</time>
                  </div>
                  <p>No olvides que puedes enviar tu solicitud de adopción cuando estés lista.</p>
                </div><i class="fa-solid fa-chevron-right notification-chevron" aria-hidden="true"></i>
              </article>
              <article class="notification-card unread" id="message-huellitas" data-id="message-huellitas"
                data-category="messages">
                <span class="notification-icon blue"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
                <div class="notification-copy">
                  <div class="notification-title-line"><span class="unread-dot" aria-hidden="true"></span>
                    <h2>Mensaje nuevo de Refugio Huellitas</h2><time datetime="2026-11-22T18:20">22 nov, 06:20 p.
                      m.</time>
                  </div>
                  <p>Gracias por tu interés en Max. ¿Podemos agendar una visita?</p>
                </div><i class="fa-solid fa-chevron-right notification-chevron" aria-hidden="true"></i>
              </article>
            </div>
            <p class="notification-empty" id="notification-empty" hidden>No hay notificaciones en esta categoría.</p>
            <p class="notifications-end" id="notifications-end">No hay más notificaciones <i class="fa-solid fa-heart"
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
              <label class="setting-row"><span><i class="fa-solid fa-heart" aria-hidden="true"></i>Solicitudes de
                  adopción</span><input type="checkbox" data-setting="adoption" checked><span class="switch"
                  aria-hidden="true"></span></label>
              <label class="setting-row"><span><i class="fa-solid fa-shield-dog" aria-hidden="true"></i>Mis
                  reportes</span><input type="checkbox" data-setting="reports" checked><span class="switch"
                  aria-hidden="true"></span></label>
              <label class="setting-row"><span><i class="fa-solid fa-envelope"
                    aria-hidden="true"></i>Mensajes</span><input type="checkbox" data-setting="messages" checked><span
                  class="switch" aria-hidden="true"></span></label>
              <label class="setting-row"><span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i>Jornadas y
                  eventos</span><input type="checkbox" data-setting="events" checked><span class="switch"
                  aria-hidden="true"></span></label>
              <label class="setting-row"><span><i class="fa-solid fa-bell"
                    aria-hidden="true"></i>Recordatorios</span><input type="checkbox" data-setting="reminders"
                  checked><span class="switch" aria-hidden="true"></span></label>
              <label class="setting-row"><span><i class="fa-solid fa-bullhorn" aria-hidden="true"></i>Novedades de
                  MonPet</span><input type="checkbox" data-setting="news" checked><span class="switch"
                  aria-hidden="true"></span></label>
            </div>
            <p class="settings-saved" id="settings-saved" role="status" aria-live="polite"></p>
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