<?php
/*
 * Menú vertical único de cuenta para MonPet.
 * El contenido y el orden coinciden con el menú de referencia de Configuración.
 * La variable $monpetMenuVerticalActual solo determina el enlace activo.
 */
$monpetMenuVerticalActual = isset($monpetMenuVerticalActual) && is_string($monpetMenuVerticalActual)
    ? $monpetMenuVerticalActual
    : '';

$monpetMenuVerticalItems = [
    ['inicio', '../index.php', 'fa-solid fa-house', 'Inicio'],
    ['perfil', 'perfil.php', 'fa-regular fa-user', 'Mi perfil'],
    ['favoritos', 'favoritos.php', 'fa-regular fa-star', 'Mis favoritos'],
    ['solicitudes', 'solicitudes.php', 'fa-regular fa-file-lines', 'Mis solicitudes'],
    ['reportes', 'perfil_usuario_reportes.php', 'fa-regular fa-flag', 'Mis reportes'],
    ['mensajes', 'no_disponible.php?seccion=mensajes', 'fa-regular fa-comment-dots', 'Mensajes'],
    ['configuracion', 'configuracion.php', 'fa-solid fa-gear', 'Configuración'],
];
?>
<nav class="navegacion-lateral-reportes" aria-label="Menú de usuario">
    <?php foreach ($monpetMenuVerticalItems as [$monpetClaveMenu, $monpetDestinoMenu, $monpetIconoMenu, $monpetEtiquetaMenu]): ?>
        <a
            href="<?= htmlspecialchars($monpetDestinoMenu, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            class="elemento-navegacion-reportes<?= $monpetMenuVerticalActual === $monpetClaveMenu ? ' activo' : '' ?>"
            <?= $monpetMenuVerticalActual === $monpetClaveMenu ? 'aria-current="page"' : '' ?>
        >
            <i class="<?= htmlspecialchars($monpetIconoMenu, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-hidden="true"></i>
            <span><?= htmlspecialchars($monpetEtiquetaMenu, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="tarjeta-ayuda-reportes">
    <div class="icono-ayuda-reportes">
        <i class="fa-solid fa-headset" aria-hidden="true"></i>
    </div>
    <div class="informacion-ayuda-reportes">
        <h3>¿Necesitas ayuda?</h3>
        <p>Estamos aquí para ayudarte.</p>
        <a class="enlace-soporte-reportes" href="no_disponible.php?seccion=contacto">
            Contactar soporte
            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
        </a>
    </div>
</div>
