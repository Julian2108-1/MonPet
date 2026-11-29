<?php
declare(strict_types=1);

/*
 * Esta pantalla muestra solicitudes reales y siempre limita la consulta a la cuenta activa.
 * Los nombres, estados, fechas, fotos y datos de ubicación proceden de MySQL.
 * No se insertan tarjetas de ejemplo cuando la cuenta todavía no tiene solicitudes.
 * Los filtros y la búsqueda se convierten en condiciones preparadas del servidor.
 * Las rutas de detalle incluyen el identificador, y detalle_solicitud.php vuelve a verificar
 * que la persona autenticada sea dueña de la solicitud antes de revelar datos privados.
 * Las rutas de navegación que no tienen módulo implementado apuntan a una página 404 real.
 * Si falla la base de datos, la pantalla responde con error y registra el motivo técnico.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('America/Bogota');
$documentoUsuario = trim((string) ($_SESSION['documento_usuario'] ?? ''));
if ($documentoUsuario === '') {
    header('Location: iniciar_sesion.php');
    exit;
}

require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';
require_once __DIR__ . '/../includes/comunas_solicitud.php';

if (!isset($conexion) || !($conexion instanceof mysqli)) {
    error_log('MonPet solicitudes: no hay conexión MySQLi disponible.');
    http_response_code(500);
    exit('No fue posible consultar tus solicitudes. Inténtalo de nuevo más tarde.');
}
$conexion->set_charset('utf8mb4');

function monpetSolicitudesEscapar($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/*
 * Obtiene resultados MySQLi sin depender de get_result ni de mysqlnd en el servidor.
 * Los alias elegidos por la consulta se conservan para que las tarjetas usen nombres claros.
 * Cada fila se copia a valores ordinarios antes de avanzar el cursor preparado.
 * La función sirve tanto para consultar el listado como para contar solicitudes.
 * No modifica el statement ni ejecuta SQL dinámico recibido directamente del navegador.
 * El llamador construye las consultas con placeholders y valida los parámetros antes.
 * La salida queda como arreglo vacío si el statement no expone columnas.
 */
function monpetSolicitudesFetchAll(mysqli_stmt $stmt): array
{
    $metadata = $stmt->result_metadata();
    if (!$metadata) return [];
    $fila = [];
    $referencias = [];
    foreach ($metadata->fetch_fields() as $campo) {
        $fila[$campo->name] = null;
        $referencias[] = &$fila[$campo->name];
    }
    $metadata->free();
    call_user_func_array([$stmt, 'bind_result'], $referencias);
    $resultados = [];
    while ($stmt->fetch()) {
        $resultados[] = array_map(static fn($valor) => $valor, $fila);
    }
    return $resultados;
}

/*
 * Enlaza una cantidad variable de valores a una consulta preparada de MySQLi.
 * MySQLi exige referencias incluso cuando la lista de parámetros se arma en ejecución.
 * Esta función construye esas referencias de forma explícita para evitar warnings de PHP.
 * El tipo y los valores se originan en las validaciones de filtros de esta misma página.
 * Los valores siguen llegando al motor como parámetros y no se interpolan en el SQL.
 * La lista conserva el orden de placeholders definido por la consulta preparada.
 * Devuelve el resultado de bind_param para que el llamador pueda manejar errores.
 */
function monpetSolicitudesBind(mysqli_stmt $stmt, string $tipos, array &$valores): bool
{
    $argumentos = [$tipos];
    foreach ($valores as &$valor) $argumentos[] = &$valor;
    unset($valor);
    return call_user_func_array([$stmt, 'bind_param'], $argumentos);
}

/*
 * Clasifica únicamente el texto de estado ya guardado en la solicitud.
 * La clasificación se usa para filtros visuales y no cambia la base de datos.
 * Se reconocen variantes comunes que ya existen en registros de la plataforma.
 * Un valor nuevo o desconocido conserva su etiqueta original como estado genérico.
 * El mensaje no promete una entrevista, aprobación ni notificación que no figure en MySQL.
 * Los nombres de clase se limitan a estilos existentes en solicitudes_1.css.
 * De esta forma los estados antiguos también aparecen con una presentación legible.
 */
function monpetSolicitudesEstado(string $estado): array
{
    $normalizado = strtolower(trim($estado));
    $normalizado = strtr($normalizado, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    $normalizado = preg_replace('/[^a-z0-9]+/', '-', $normalizado) ?: '';
    if (in_array($normalizado, ['pendiente', 'en-revision', 'revision'], true)) {
        return ['revision', 'estado-revision', 'fa-clock', 'Tu solicitud está pendiente de revisión.'];
    }
    if (in_array($normalizado, ['en-proceso', 'entrevista', 'entrevista-agendada'], true)) {
        return ['proceso', 'estado-entrevista', 'fa-comments', 'La solicitud figura en proceso.'];
    }
    if (in_array($normalizado, ['aprobada', 'aprobado', 'completada', 'completado'], true)) {
        return ['resueltas', 'estado-aprobada', 'fa-circle-check', 'Este es el estado registrado para la solicitud.'];
    }
    if (in_array($normalizado, ['rechazada', 'rechazado', 'cancelada', 'cancelado', 'retirada', 'retirado', 'cerrada', 'cerrado'], true)) {
        return ['cerradas', 'estado-rechazada', 'fa-circle-xmark', 'Este es el estado registrado para la solicitud.'];
    }
    $etiqueta = trim($estado) !== '' ? ucfirst(trim($estado)) : 'Sin estado';
    return ['otros', 'estado-revision', 'fa-circle-info', 'Estado registrado en tu solicitud.'];
}

function monpetSolicitudesFecha(?string $fecha): string
{
    if (!$fecha) return 'Fecha no registrada';
    try {
        return (new DateTimeImmutable($fecha))->format('d/m/Y - h:i a');
    } catch (Throwable $error) {
        return 'Fecha no registrada';
    }
}

$filtroEntrada = $_GET['estado'] ?? 'todos';
$filtro = is_string($filtroEntrada) ? $filtroEntrada : 'todos';
$filtrosPermitidos = ['todos', 'revision', 'proceso', 'resueltas', 'cerradas'];
if (!in_array($filtro, $filtrosPermitidos, true)) $filtro = 'todos';
$busquedaEntrada = $_GET['buscar'] ?? '';
$busqueda = is_string($busquedaEntrada) ? trim($busquedaEntrada) : '';
if (strlen($busqueda) > 100) $busqueda = substr($busqueda, 0, 100);
$ordenEntrada = $_GET['orden'] ?? 'recientes';
$orden = is_string($ordenEntrada) ? $ordenEntrada : 'recientes';
if (!in_array($orden, ['recientes', 'antiguos', 'estado'], true)) $orden = 'recientes';
$ordenSql = [
    'recientes' => 'sa.fecha_solicitud DESC, sa.soli_adopcion_id DESC',
    'antiguos' => 'sa.fecha_solicitud ASC, sa.soli_adopcion_id ASC',
    'estado' => 'sa.estado ASC, sa.fecha_solicitud DESC, sa.soli_adopcion_id DESC',
][$orden];

$condiciones = ['sa.documento_usuario = ?'];
$tiposParametros = 's';
$parametros = [$documentoUsuario];
$estadoSqlNormalizado = "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(sa.estado), '_', '-'), ' ', '-'), 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u'))";
$filtrosSql = [
    'revision' => "$estadoSqlNormalizado IN ('pendiente', 'en-revision', 'revision')",
    'proceso' => "$estadoSqlNormalizado IN ('en-proceso', 'entrevista', 'entrevista-agendada')",
    'resueltas' => "$estadoSqlNormalizado IN ('aprobada', 'aprobado', 'completada', 'completado')",
    'cerradas' => "$estadoSqlNormalizado IN ('rechazada', 'rechazado', 'cancelada', 'cancelado', 'retirada', 'retirado', 'cerrada', 'cerrado')",
];
if ($filtro !== 'todos') $condiciones[] = $filtrosSql[$filtro];
if ($busqueda !== '') {
    $condiciones[] = '(m.nombre LIKE ? OR r.nombre LIKE ? OR sa.comuna LIKE ? OR sa.sector LIKE ?)';
    $patronBusqueda = '%' . $busqueda . '%';
    $tiposParametros .= 'ssss';
    array_push($parametros, $patronBusqueda, $patronBusqueda, $patronBusqueda, $patronBusqueda);
}
$whereSql = implode(' AND ', $condiciones);
$paginaActual = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$paginaActual = $paginaActual === false ? 1 : (int) $paginaActual;
$porPagina = 10;
$conteos = ['todos' => 0, 'revision' => 0, 'proceso' => 0, 'resueltas' => 0, 'cerradas' => 0];
$solicitudes = [];
$totalFiltrado = 0;
$totalPaginas = 1;

try {
    $consultaConteos = $conexion->prepare('SELECT estado, COUNT(*) AS total FROM solicitud_adopcion WHERE documento_usuario = ? GROUP BY estado');
    $consultaConteos->bind_param('s', $documentoUsuario);
    $consultaConteos->execute();
    foreach (monpetSolicitudesFetchAll($consultaConteos) as $filaConteo) {
        $categoria = monpetSolicitudesEstado((string) ($filaConteo['estado'] ?? ''))[0];
        $cantidad = (int) ($filaConteo['total'] ?? 0);
        $conteos['todos'] += $cantidad;
        if (isset($conteos[$categoria])) $conteos[$categoria] += $cantidad;
    }
    $consultaConteos->close();

    $sqlCuenta = "SELECT COUNT(*) AS total FROM solicitud_adopcion sa
        LEFT JOIN mascota m ON m.mascota_id = sa.mascota_id
        LEFT JOIN raza r ON r.raza_id = m.raza_id
        WHERE $whereSql";
    $cuenta = $conexion->prepare($sqlCuenta);
    monpetSolicitudesBind($cuenta, $tiposParametros, $parametros);
    $cuenta->execute();
    $filaCuenta = monpetSolicitudesFetchAll($cuenta)[0] ?? [];
    $totalFiltrado = (int) ($filaCuenta['total'] ?? 0);
    $cuenta->close();

    $totalPaginas = max(1, (int) ceil($totalFiltrado / $porPagina));
    $paginaActual = min($paginaActual, $totalPaginas);
    $offset = ($paginaActual - 1) * $porPagina;
    $sqlSolicitudes = "SELECT sa.soli_adopcion_id, sa.estado, sa.fecha_solicitud, sa.comuna, sa.sector,
            m.nombre AS nombre_mascota, m.foto AS foto_mascota, m.fecha_nacimiento, m.tamano,
            r.nombre AS nombre_raza, e.nombre AS nombre_especie
        FROM solicitud_adopcion sa
        LEFT JOIN mascota m ON m.mascota_id = sa.mascota_id
        LEFT JOIN raza r ON r.raza_id = m.raza_id
        LEFT JOIN especie e ON e.id_especie = r.id_especie
        WHERE $whereSql
        ORDER BY $ordenSql
        LIMIT ? OFFSET ?";
    $consulta = $conexion->prepare($sqlSolicitudes);
    $tiposConsulta = $tiposParametros . 'ii';
    $parametrosConsulta = [...$parametros, $porPagina, $offset];
    monpetSolicitudesBind($consulta, $tiposConsulta, $parametrosConsulta);
    $consulta->execute();
    $solicitudes = monpetSolicitudesFetchAll($consulta);
    $consulta->close();
} catch (Throwable $error) {
    error_log('MonPet solicitudes: error al consultar solicitudes propias: ' . $error->getMessage());
    http_response_code(500);
    exit('No fue posible cargar tus solicitudes. Verifica la conexión de la base de datos.');
}

$nombreUsuario = trim((string) ($_SESSION['nombres'] ?? '') . ' ' . (string) ($_SESSION['apellidos'] ?? ''));
$inicialUsuario = strtoupper(substr($nombreUsuario !== '' ? $nombreUsuario : 'U', 0, 1));
$parametrosPagina = ['estado' => $filtro, 'buscar' => $busqueda, 'orden' => $orden];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis solicitudes - MonPet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/solicitudes_1.css">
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
        <?php require __DIR__ . '/../includes/menu_horizontal.php'; ?>
        <div class="perfil-header">
            <a href="configuracion.php" class="usuario-perfil">
                <span class="foto-usuario foto-iniciales" aria-hidden="true"><?= monpetSolicitudesEscapar($inicialUsuario) ?></span>
                <span class="info-usuario"><strong><?= monpetSolicitudesEscapar($nombreUsuario ?: 'Mi cuenta') ?></strong><small>Ver perfil</small></span>
            </a>
        </div>
    </header>

    <div class="contenedor-principal-reportes">
        <aside class="barra-lateral-reportes">
            <nav class="navegacion-lateral-reportes" aria-label="Menú de usuario">
                <a href="../index.php" class="elemento-navegacion-reportes"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Inicio</span></a>
                <a href="favoritos.php" class="elemento-navegacion-reportes"><i class="fa-regular fa-star" aria-hidden="true"></i><span>Mis favoritos</span></a>
                <a href="solicitudes.php" class="elemento-navegacion-reportes activo" aria-current="page"><i class="fa-regular fa-file-lines" aria-hidden="true"></i><span>Mis solicitudes</span></a>
                <a href="no_disponible.php?seccion=mis-reportes" class="elemento-navegacion-reportes"><i class="fa-regular fa-flag" aria-hidden="true"></i><span>Mis reportes</span></a>
                <a href="no_disponible.php?seccion=mensajes" class="elemento-navegacion-reportes"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i><span>Mensajes</span></a>
                <a href="configuracion.php" class="elemento-navegacion-reportes"><i class="fa-solid fa-gear" aria-hidden="true"></i><span>Configuración</span></a>
            </nav>
            <div class="tarjeta-ayuda-reportes">
                <div class="icono-ayuda-reportes"><i class="fa-solid fa-headset" aria-hidden="true"></i></div>
                <div class="informacion-ayuda-reportes"><h3>¿Necesitas ayuda?</h3><p>Estamos aquí para ayudarte.</p><a href="no_disponible.php?seccion=contacto" class="enlace-soporte-reportes">Contactar soporte <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></div>
            </div>
        </aside>

        <main class="contenido-principal-reportes">
            <div class="migas-pan-reportes">
                <a href="../index.php"><i class="fa-solid fa-house" aria-hidden="true"></i> Inicio</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes" aria-hidden="true"></i>
                <a href="configuracion.php">Mi cuenta</a>
                <i class="fa-solid fa-chevron-right separador-miga-reportes" aria-hidden="true"></i>
                <span>Mis solicitudes</span>
            </div>

            <div class="encabezado-seccion">
                <div class="titulo-pagina">
                    <div class="circulo-icono"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></div>
                    <div><h2>Mis solicitudes</h2><p>Consulta el estado de tus solicitudes de adopción.</p></div>
                </div>
                <div class="banner-agradecimiento">
                    <i class="fa-solid fa-heart icono-corazon-banner" aria-hidden="true"></i>
                    <div><strong>Gracias por querer cambiar una vida <i class="fa-solid fa-heart" aria-hidden="true"></i></strong><p>Consulta aquí la información registrada para tu cuenta.</p></div>
                </div>
            </div>

            <section class="barra-filtros-reportes" aria-label="Filtros de solicitudes">
                <div class="filtros-estado-reportes">
                    <?php foreach (['todos' => 'Todos', 'revision' => 'En revisión', 'proceso' => 'En proceso', 'resueltas' => 'Resueltas', 'cerradas' => 'Cerradas'] as $claveFiltro => $etiquetaFiltro): ?>
                        <a class="filtro-reporte <?= $filtro === $claveFiltro ? 'activo' : '' ?>" href="?<?= http_build_query([...$parametrosPagina, 'estado' => $claveFiltro, 'pagina' => 1]) ?>" <?= $filtro === $claveFiltro ? 'aria-current="page"' : '' ?>>
                            <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                            <?= monpetSolicitudesEscapar($etiquetaFiltro) ?>
                            <span><?= (int) ($conteos[$claveFiltro] ?? 0) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <form class="herramientas-busqueda-reportes" method="get" action="solicitudes.php">
                    <input type="hidden" name="estado" value="<?= monpetSolicitudesEscapar($filtro) ?>">
                    <label class="campo-busqueda-reportes" for="buscar-solicitudes">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input id="buscar-solicitudes" type="search" name="buscar" value="<?= monpetSolicitudesEscapar($busqueda) ?>" placeholder="Buscar por mascota o ubicación">
                    </label>
                    <label class="selector-orden-label" for="orden-solicitudes">Ordenar</label>
                    <select class="selector-orden-reportes" id="orden-solicitudes" name="orden" onchange="this.form.submit()">
                        <option value="recientes" <?= $orden === 'recientes' ? 'selected' : '' ?>>Más recientes</option>
                        <option value="antiguos" <?= $orden === 'antiguos' ? 'selected' : '' ?>>Más antiguos</option>
                        <option value="estado" <?= $orden === 'estado' ? 'selected' : '' ?>>Estado</option>
                    </select>
                    <button type="submit" class="boton-buscar-solicitudes">Buscar</button>
                </form>
            </section>

            <section class="lista-solicitudes" aria-label="Solicitudes registradas">
                <?php if (!$solicitudes): ?>
                    <div class="caja-blanca estado-vacio-solicitudes" role="status">
                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                        <h3><?= $busqueda !== '' || $filtro !== 'todos' ? 'No hay solicitudes que coincidan' : 'Todavía no tienes solicitudes' ?></h3>
                        <p><?= $busqueda !== '' || $filtro !== 'todos' ? 'Prueba con otra búsqueda o cambia el filtro.' : 'Cuando envíes una solicitud de adopción, podrás consultar aquí su estado.' ?></p>
                        <?php if ($busqueda !== '' || $filtro !== 'todos'): ?><a class="btn-ver-detalles" href="solicitudes.php">Ver todas mis solicitudes</a><?php else: ?><a class="btn-ver-detalles" href="../index.php#mascotas">Conocer mascotas</a><?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($solicitudes as $solicitud): ?>
                        <?php
                        [$categoriaEstado, $claseEstado, $iconoEstado, $descripcionEstado] = monpetSolicitudesEstado((string) ($solicitud['estado'] ?? ''));
                        $fotoMascota = monpetUrlFotoMascota(isset($solicitud['foto_mascota']) ? (string) $solicitud['foto_mascota'] : null, '../');
                        $nombreMascota = trim((string) ($solicitud['nombre_mascota'] ?? '')) ?: 'Mascota no disponible';
                        $razaMascota = trim((string) ($solicitud['nombre_raza'] ?? '')) ?: (string) ($solicitud['nombre_especie'] ?? 'Raza no registrada');
                        $localidad = implode(', ', array_filter([trim((string) ($solicitud['sector'] ?? '')), monpetEtiquetaComunaSolicitud($solicitud['comuna'] ?? '')]));
                        ?>
                        <article class="caja-blanca tarjeta-solicitud">
                            <div class="col-foto">
                                <?php if ($fotoMascota): ?><img src="<?= monpetSolicitudesEscapar($fotoMascota) ?>" alt="Fotografía de <?= monpetSolicitudesEscapar($nombreMascota) ?>" class="foto-tarjeta" loading="lazy">
                                <?php else: ?><div class="foto-tarjeta foto-tarjeta-vacia" role="img" aria-label="Mascota sin fotografía"><i class="fa-solid fa-paw" aria-hidden="true"></i></div><?php endif; ?>
                            </div>
                            <div class="col-detalles">
                                <h3><?= monpetSolicitudesEscapar($nombreMascota) ?></h3>
                                <p class="raza"><?= monpetSolicitudesEscapar($razaMascota) ?></p>
                                <p class="datos-mascota"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= monpetSolicitudesEscapar(monpetEdadMascota(isset($solicitud['fecha_nacimiento']) ? (string) $solicitud['fecha_nacimiento'] : null)) ?><?php if (!empty($solicitud['tamano'])): ?> &nbsp; <i class="fa-solid fa-paw" aria-hidden="true"></i> <?= monpetSolicitudesEscapar($solicitud['tamano']) ?><?php endif; ?></p>
                                <?php if ($localidad !== ''): ?><p class="ubicacion"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= monpetSolicitudesEscapar($localidad) ?></p><?php endif; ?>
                            </div>
                            <div class="col-envio">
                                <small>Solicitud enviada</small>
                                <p class="fecha-envio"><?= monpetSolicitudesEscapar(monpetSolicitudesFecha(isset($solicitud['fecha_solicitud']) ? (string) $solicitud['fecha_solicitud'] : null)) ?></p>
                                <a href="detalle_solicitud.php?id=<?= (int) $solicitud['soli_adopcion_id'] ?>" class="btn-ver-detalles">Ver detalles</a>
                            </div>
                            <div class="col-estado <?= monpetSolicitudesEscapar($claseEstado) ?>">
                                <div class="caja-icono-estado"><i class="fa-solid <?= monpetSolicitudesEscapar($iconoEstado) ?>" aria-hidden="true"></i></div>
                                <div><strong><?= monpetSolicitudesEscapar((string) ($solicitud['estado'] ?? '') ?: 'Sin estado') ?></strong><p><?= monpetSolicitudesEscapar($descripcionEstado) ?></p></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <?php if ($totalPaginas > 1): ?>
                <nav class="paginacion-solicitudes" aria-label="Páginas de solicitudes">
                    <?php if ($paginaActual > 1): ?><a href="?<?= http_build_query([...$parametrosPagina, 'pagina' => $paginaActual - 1]) ?>">Anterior</a><?php endif; ?>
                    <span>Página <?= (int) $paginaActual ?> de <?= (int) $totalPaginas ?></span>
                    <?php if ($paginaActual < $totalPaginas): ?><a href="?<?= http_build_query([...$parametrosPagina, 'pagina' => $paginaActual + 1]) ?>">Siguiente</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
