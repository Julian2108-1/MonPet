<?php
/*
 * Menú horizontal compartido de MonPet.
 * Conserva destinos y permisos; puede mostrar accesos de visitante como botones
 * cuando la página que lo incluye activa $monpetVisitanteAccionesComoBotones.
 */
$monpetScriptActual = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$monpetEstaEnCarpetaPaginas = str_contains($monpetScriptActual, '/paginas/');
$monpetEsPortadaMenu = basename($monpetScriptActual) === 'index.php' && !$monpetEstaEnCarpetaPaginas;
$monpetEsCrearReporte = basename($monpetScriptActual) === 'crear_reporte.php';
$monpetPrefijoPaginas = $monpetEstaEnCarpetaPaginas ? '' : 'paginas/';
$monpetHrefInicio = $monpetEstaEnCarpetaPaginas ? '../index.php' : 'index.php';
$monpetTieneSesion = trim((string) ($_SESSION['documento_usuario'] ?? '')) !== '';
$monpetVisitanteAccionesComoBotones = isset($monpetVisitanteAccionesComoBotones)
    && $monpetVisitanteAccionesComoBotones === true;
$monpetMostrarBotonesVisitante = !$monpetTieneSesion
    && !$monpetEsPortadaMenu
    && ($monpetEsCrearReporte || $monpetVisitanteAccionesComoBotones);
$monpetMostrarEnlacesVisitante = !$monpetTieneSesion
    && !$monpetEsPortadaMenu
    && !$monpetEsCrearReporte
    && !$monpetVisitanteAccionesComoBotones;
$monpetMenuItems = [
    ['Inicio', $monpetHrefInicio],
    ['Adopción', $monpetHrefInicio . '#mascotas'],
    ['Reportes', $monpetPrefijoPaginas . 'reportes_comunidad.php'],
    ['Refugios', $monpetPrefijoPaginas . 'no_disponible.php?seccion=refugios'],
    ['Jornadas', $monpetPrefijoPaginas . 'no_disponible.php?seccion=jornadas'],
    ['Nosotros', $monpetPrefijoPaginas . 'no_disponible.php?seccion=nosotros'],
    ['Consejos de cuidado', $monpetPrefijoPaginas . 'consejos_cuidado.php'],
];
?>
<nav class="links-navegacion" aria-label="Navegación principal">
    <ul>
        <?php foreach ($monpetMenuItems as [$monpetEtiquetaMenu, $monpetDestinoMenu]): ?>
            <li><a href="<?= htmlspecialchars($monpetDestinoMenu, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($monpetEtiquetaMenu, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></li>
        <?php endforeach; ?>
        <?php if ($monpetMostrarEnlacesVisitante): ?>
            <li><a href="<?= htmlspecialchars($monpetPrefijoPaginas . 'iniciar_sesion.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Iniciar sesión</a></li>
            <li><a href="<?= htmlspecialchars($monpetPrefijoPaginas . 'registrarse.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Registrarse</a></li>
        <?php endif; ?>
    </ul>
</nav>

<?php if ($monpetMostrarBotonesVisitante): ?>
    <div class="accion-navegacion" aria-label="Acciones de visitante">
        <a class="boton-secundario" href="<?= htmlspecialchars($monpetPrefijoPaginas . 'iniciar_sesion.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Iniciar sesión</a>
        <a class="boton-secundario-reg" href="<?= htmlspecialchars($monpetPrefijoPaginas . 'registrarse.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Registrarse</a>
    </div>
<?php endif; ?>
