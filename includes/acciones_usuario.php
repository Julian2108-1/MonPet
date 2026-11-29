<?php
/*
 * Presenta las acciones de cuenta con el mismo formato del encabezado de configuración.
 * En la portada recupera los botones de acceso para visitantes que aún no iniciaron sesión.
 * Para usuarios autenticados usa primero los datos ya consultados por la interfaz anfitriona.
 * Si esa página no tiene el perfil en memoria, consulta nombres por el documento de sesión.
 * Nunca muestra un nombre de ejemplo ni una inicial fija como identidad de una persona.
 * La ruta de configuración se adapta a la portada o a las páginas dentro de /paginas.
 * El nombre y la inicial se escapan antes de insertarse en el HTML.
 */
$monpetDocumentoAcciones = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$monpetRutaActualAcciones = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$monpetEnPaginasAcciones = str_contains($monpetRutaActualAcciones, '/paginas/');
$monpetEsPortadaAcciones = basename($monpetRutaActualAcciones) === 'index.php' && !$monpetEnPaginasAcciones;
$monpetPrefijoCuentaAcciones = $monpetEnPaginasAcciones ? '' : 'paginas/';

if ($monpetDocumentoAcciones === '') {
    if ($monpetEsPortadaAcciones): ?>
        <div class="accion-navegacion" aria-label="Acceso a la cuenta">
            <a href="paginas/iniciar_sesion.php" class="boton-secundario">Iniciar sesión</a>
            <a href="paginas/registrarse.php" class="boton-secundario-reg">Registrarse</a>
        </div>
    <?php endif;
    return;
}

$monpetNombreAcciones = '';
if (isset($usuarioSolicitud) && is_array($usuarioSolicitud)) {
    $monpetNombreAcciones = trim((string) ($usuarioSolicitud['nombres'] ?? '') . ' ' . (string) ($usuarioSolicitud['apellidos'] ?? ''));
} elseif (isset($nombreUsuario) && is_string($nombreUsuario)) {
    $monpetNombreAcciones = trim($nombreUsuario);
}

if ($monpetNombreAcciones === '' && isset($conexion) && $conexion instanceof mysqli) {
    try {
        $consultaAcciones = $conexion->prepare('SELECT nombres, apellidos FROM usuario WHERE documento_usuario = ? LIMIT 1');
        $consultaAcciones->bind_param('s', $monpetDocumentoAcciones);
        $consultaAcciones->execute();
        $consultaAcciones->bind_result($nombresAcciones, $apellidosAcciones);
        if ($consultaAcciones->fetch()) {
            $monpetNombreAcciones = trim((string) $nombresAcciones . ' ' . (string) $apellidosAcciones);
        }
        $consultaAcciones->close();
    } catch (Throwable $error) {
        error_log('MonPet encabezado: no se pudo cargar la identidad de la sesión: ' . $error->getMessage());
    }
}

if ($monpetNombreAcciones === '') {
    return;
}

preg_match('/^./us', $monpetNombreAcciones, $monpetCoincidenciaInicial);
/*
 * Toma el primer carácter del nombre completo sin cortar letras acentuadas.
 * mb_strtoupper conserva correctamente las mayúsculas propias del alfabeto español.
 * En instalaciones sin mbstring se conserva la conversión estándar de PHP.
 * El contenido ya está limitado a un carácter por la expresión regular anterior.
 * La inicial se imprime como texto escapado dentro del círculo de perfil compartido.
 * Así “Ángela” muestra “Á” cuando la extensión está disponible.
 * No se usa una inicial fija si el nombre de la sesión está incompleto.
 */
$monpetCaracterInicialAcciones = $monpetCoincidenciaInicial[0] ?? substr($monpetNombreAcciones, 0, 1);
$monpetInicialAcciones = function_exists('mb_strtoupper')
    ? mb_strtoupper($monpetCaracterInicialAcciones, 'UTF-8')
    : strtoupper($monpetCaracterInicialAcciones);
$monpetEscaparAcciones = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$monpetContenedorAcciones = $monpetEsPortadaAcciones ? 'accion-navegacion' : 'acciones-usuario';
?>
<div class="<?= $monpetContenedorAcciones ?>">
    <a class="perfil-usuario" href="<?= $monpetPrefijoCuentaAcciones ?>configuracion.php" aria-label="Abrir la cuenta de <?= $monpetEscaparAcciones($monpetNombreAcciones) ?>">
        <span class="foto-usuario foto-iniciales" aria-hidden="true"><?= $monpetEscaparAcciones($monpetInicialAcciones) ?></span>
        <span class="info-usuario">
            <strong><?= $monpetEscaparAcciones($monpetNombreAcciones) ?></strong>
            <small>Mi cuenta</small>
        </span>
    </a>
</div>
