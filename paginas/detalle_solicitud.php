<?php
/**
 * MonPet - Detalle de solicitud de adopción.
 * La página consulta únicamente la solicitud del usuario autenticado.
 * Requiere ../db/conexion.php y una conexión MySQLi en $conexion.
 */
/*
 * conexion.php contiene espacio antes de su bloque PHP. Se amortigua la salida
 * antes de iniciar sesión o cargar la conexión, para que las redirecciones POST
 * y las cabeceras de descarga de esta interfaz no queden bloqueadas.
 */
if (ob_get_level() === 0) {
    ob_start();
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/comunas_solicitud.php';
require_once __DIR__ . '/../includes/esquema_monpet.php';

if (!isset($_SESSION['documento_usuario']) || trim((string) $_SESSION['documento_usuario']) === '') {
    header('Location: ../index.php');
    exit;
}

if (!isset($conexion) || !($conexion instanceof mysqli)) {
    error_log('MonPet: no se encontró una conexión MySQLi válida en $conexion.');
    http_response_code(500);
    exit('No fue posible establecer la conexión con la base de datos. Verifica db/conexion.php.');
}

$conexion->set_charset('utf8mb4');
$documentoUsuario = trim((string) $_SESSION['documento_usuario']);
$esAdministrador = (int) ($_SESSION['rol_id'] ?? 0) === 1;
$solicitudIdEntrada = $_GET['id'] ?? $_GET['soli_adopcion_id'] ?? null;
$solicitudId = null;
$idSolicitudInvalido = false;

if ($solicitudIdEntrada !== null && $solicitudIdEntrada !== '') {
    $solicitudId = filter_var($solicitudIdEntrada, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if ($solicitudId === false) {
        http_response_code(400);
        $idSolicitudInvalido = true;
        $solicitudId = null;
    }
}
if ($esAdministrador && $solicitudId === null && !$idSolicitudInvalido) {
    header('Location: solicitudes.php');
    exit;
}

function monpet_e($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function monpet_texto($valor, string $alternativa = 'No registrado'): string
{
    $texto = trim((string) ($valor ?? ''));
    return $texto !== '' ? monpet_e($texto) : monpet_e($alternativa);
}

/*
 * Convierte las columnas TINYINT opcionales en respuestas legibles de la solicitud.
 * Distingue entre un “No” registrado y una pregunta que no aparece en registros antiguos.
 * Evita mostrar los valores internos 0 y 1 en el detalle de adopción.
 * La función se reutiliza en convivencia, autorización, acuerdo, niños y espacios.
 * Los datos se escapan con el helper HTML usado por toda esta interfaz.
 * No interpreta nulos como una respuesta negativa ni inventa respuestas faltantes.
 * Así el detalle conserva correctamente solicitudes creadas antes de la migración.
 */
function monpet_respuesta_si_no($valor): string
{
    if ($valor === null || $valor === '') return 'No registrado';
    return (int) $valor === 1 ? 'Sí' : 'No';
}


function monpet_stmt_fetch_assoc($stmt): ?array
{
    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return null;
    }

    $fila = [];
    $referencias = [];
    foreach ($metadata->fetch_fields() as $campo) {
        $fila[$campo->name] = null;
        $referencias[] = &$fila[$campo->name];
    }
    $metadata->free();

    call_user_func_array([$stmt, 'bind_result'], $referencias);
    if (!$stmt->fetch()) {
        return null;
    }

    return array_map(static function ($valor) { return $valor; }, $fila);
}

function monpet_stmt_fetch_all($stmt): array
{
    $metadata = $stmt->result_metadata();
    if (!$metadata) {
        return [];
    }

    $fila = [];
    $referencias = [];
    foreach ($metadata->fetch_fields() as $campo) {
        $fila[$campo->name] = null;
        $referencias[] = &$fila[$campo->name];
    }
    $metadata->free();

    call_user_func_array([$stmt, 'bind_result'], $referencias);
    $filas = [];
    while ($stmt->fetch()) {
        $filas[] = array_map(static function ($valor) { return $valor; }, $fila);
    }

    return $filas;
}

function monpet_fecha(?string $fecha): string
{
    if (!$fecha) {
        return 'No registrada';
    }

    try {
        return (new DateTimeImmutable($fecha))->format('d/m/Y - h:i a');
    } catch (Exception $e) {
        return 'No registrada';
    }
}

function monpet_edad(?string $fechaNacimiento): string
{
    if (!$fechaNacimiento || $fechaNacimiento === '0000-00-00') {
        return 'Edad no registrada';
    }

    try {
        $nacimiento = new DateTimeImmutable($fechaNacimiento);
        $hoy = new DateTimeImmutable('today');
        if ($nacimiento > $hoy) {
            return 'Edad no registrada';
        }

        $diferencia = $nacimiento->diff($hoy);
        if ($diferencia->y >= 1) {
            return $diferencia->y . ($diferencia->y === 1 ? ' año' : ' años');
        }
        if ($diferencia->m >= 1) {
            return $diferencia->m . ($diferencia->m === 1 ? ' mes' : ' meses');
        }
        return 'Menos de un mes';
    } catch (Exception $e) {
        return 'Edad no registrada';
    }
}

function monpet_normalizar_estado(string $estado): string
{
    $normalizado = strtolower(trim($estado));
    $normalizado = strtr($normalizado, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u'
    ]);
    return preg_replace('/[^a-z0-9]+/', '-', $normalizado) ?: 'sin-estado';
}

function monpet_estado(string $estado): array
{
    $normalizado = monpet_normalizar_estado($estado);

    $estados = [
        'pendiente' => [
            'Pendiente', 'estado-pendiente', 'fa-hourglass-half',
            'Tu solicitud fue registrada y está pendiente de revisión.'
        ],
        'en-revision' => [
            'En revisión', 'estado-en-revision', 'fa-clock',
            'Tu solicitud se encuentra en revisión.'
        ],
        'en-proceso' => [
            'En proceso', 'estado-en-revision', 'fa-clock',
            'Tu solicitud se encuentra en proceso de revisión.'
        ],
        'aprobada' => [
            'Aprobada', 'estado-aprobada', 'fa-circle-check',
            'El estado registrado para tu solicitud es aprobada.'
        ],
        'aprobado' => [
            'Aprobada', 'estado-aprobada', 'fa-circle-check',
            'El estado registrado para tu solicitud es aprobado.'
        ],
        'rechazada' => [
            'Rechazada', 'estado-rechazada', 'fa-circle-xmark',
            'El estado registrado para tu solicitud es rechazada.'
        ],
        'rechazado' => [
            'Rechazada', 'estado-rechazada', 'fa-circle-xmark',
            'El estado registrado para tu solicitud es rechazado.'
        ],
        'retirada' => [
            'Retirada', 'estado-retirada', 'fa-circle-minus',
            'Esta solicitud figura como retirada.'
        ],
        'cancelada' => [
            'Cancelada', 'estado-retirada', 'fa-circle-minus',
            'Esta solicitud figura como cancelada.'
        ],
        'completada' => [
            'Completada', 'estado-aprobada', 'fa-circle-check',
            'El proceso figura como completado.'
        ]
    ];

    if (isset($estados[$normalizado])) {
        return $estados[$normalizado];
    }

    $etiqueta = trim($estado) !== '' ? ucfirst(strtolower(trim($estado))) : 'Sin estado';
    return [$etiqueta, 'estado-generico', 'fa-circle-info', 'Este es el estado registrado en la plataforma.'];
}

function monpet_ruta_imagen(?string $ruta): ?string
{
    $ruta = trim((string) $ruta);
    if ($ruta === '') {
        return null;
    }

    /*
     * Las imágenes remotas y las rutas públicas absolutas ya tienen un destino
     * definido por la aplicación, así que se conservan tal como vienen guardadas.
     * Para rutas locales relativas se construye primero la URL que corresponde
     * desde la carpeta paginas y luego se comprueba el archivo en el proyecto.
     * La comprobación evita mostrar una etiqueta <img> rota cuando la base de
     * datos apunta a una foto que ya no está en disco; en ese caso el HTML usa
     * el recuadro alternativo con la huella de MonPet que ya existía en la vista.
     */
    if (preg_match('~^(https?://|/)~i', $ruta)) {
        return $ruta;
    }

    $rutaWeb = str_starts_with($ruta, '../') ? $ruta : '../' . ltrim($ruta, '/');
    $raizProyectoImagen = realpath(__DIR__ . '/..');
    $rutaDiscoImagen = realpath(__DIR__ . '/' . $rutaWeb);
    $prefijoProyectoImagen = $raizProyectoImagen !== false
        ? rtrim($raizProyectoImagen, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
        : '';

    if (
        $rutaDiscoImagen === false
        || !is_file($rutaDiscoImagen)
        || $prefijoProyectoImagen === ''
        || strncasecmp($rutaDiscoImagen, $prefijoProyectoImagen, strlen($prefijoProyectoImagen)) !== 0
    ) {
        return null;
    }

    return $rutaWeb;
}

/*
 * Cada retiro requiere token de sesión y una petición POST. El identificador
 * se vuelve a validar en servidor y el UPDATE comprueba dueño y estado permitido
 * en la misma sentencia, para impedir cambios por ID ajeno o solicitudes cerradas.
 * El registro se conserva como historial y la interfaz recibe el resultado por PRG.
 */
if (empty($_SESSION['csrf_cancelar_solicitud'])) {
    $_SESSION['csrf_cancelar_solicitud'] = bin2hex(random_bytes(32));
}
$tokenCancelarSolicitud = (string) $_SESSION['csrf_cancelar_solicitud'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion_solicitud'] ?? '') === 'cancelar') {
    $idAccionValidado = filter_var($_POST['soli_adopcion_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);
    $idAccion = $idAccionValidado === false ? null : (int) $idAccionValidado;
    $redirigirDetalle = static function (?int $id): void {
        $destino = 'detalle_solicitud.php';
        if ($id !== null) {
            $destino .= '?id=' . $id;
        }
        header('Location: ' . $destino);
        exit;
    };

    if ($idAccion === null || !hash_equals($tokenCancelarSolicitud, (string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['flash_detalle_solicitud'] = [
            'tipo' => 'error',
            'texto' => $idAccion === null
                ? 'El identificador de la solicitud no es válido.'
                : 'La sesión del formulario venció. Recarga el detalle e inténtalo de nuevo.'
        ];
        $redirigirDetalle($idAccion);
    }

    try {
        $actualizarSolicitud = $conexion->prepare(
            "UPDATE solicitud_adopcion
             SET estado = 'cancelada', fecha_actualizacion = NOW()
             WHERE soli_adopcion_id = ?
               AND documento_usuario = ?
               AND LOWER(REPLACE(REPLACE(TRIM(estado), '_', '-'), ' ', '-'))
                   IN ('pendiente', 'en-proceso', 'en-revision', 'en-revisión')"
        );
        $actualizarSolicitud->bind_param('is', $idAccion, $documentoUsuario);
        $actualizarSolicitud->execute();
        $cancelada = $actualizarSolicitud->affected_rows === 1;
        $actualizarSolicitud->close();

        if ($cancelada) {
            $_SESSION['flash_detalle_solicitud'] = [
                'tipo' => 'exito',
                'texto' => 'La solicitud se canceló correctamente. El registro se conserva en tu historial.'
            ];
        } else {
            $consultarEstado = $conexion->prepare(
                'SELECT estado FROM solicitud_adopcion
                 WHERE soli_adopcion_id = ? AND documento_usuario = ? LIMIT 1'
            );
            $consultarEstado->bind_param('is', $idAccion, $documentoUsuario);
            $consultarEstado->execute();
            $solicitudPropia = monpet_stmt_fetch_assoc($consultarEstado);
            $consultarEstado->close();

            if (!$solicitudPropia) {
                $_SESSION['flash_detalle_solicitud'] = [
                    'tipo' => 'error',
                    'texto' => 'No encontramos una solicitud cancelable con ese identificador en tu cuenta.'
                ];
            } elseif (in_array(monpet_normalizar_estado((string) $solicitudPropia['estado']), ['cancelada', 'retirada'], true)) {
                $_SESSION['flash_detalle_solicitud'] = [
                    'tipo' => 'error',
                    'texto' => 'Esta solicitud ya se encuentra cancelada o retirada.'
                ];
            } else {
                $_SESSION['flash_detalle_solicitud'] = [
                    'tipo' => 'error',
                    'texto' => 'Esta solicitud ya no se puede cancelar porque su estado cambió.'
                ];
            }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('MonPet - Error al cancelar una solicitud: ' . $e->getMessage());
        $_SESSION['flash_detalle_solicitud'] = [
            'tipo' => 'error',
            'texto' => 'No fue posible cancelar la solicitud. Inténtalo nuevamente.'
        ];
    }

    $redirigirDetalle($idAccion);
}

/*
 * El enlace de descarga pasa por esta misma página para volver a comprobar
 * autenticación y propiedad del adjunto. La ruta se limita al directorio del
 * proyecto con realpath, así que no se sirven archivos externos ni rutas ../.
 */
if (isset($_GET['descargar_archivo'])) {
    $idArchivoValidado = filter_var($_GET['descargar_archivo'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);
    if ($idArchivoValidado === false) {
        http_response_code(400);
        exit('El identificador del archivo no es válido.');
    }

    try {
        $columnasAdjunto = monpetListarColumnas($conexion, 'solicitud_archivo');
        $campoNombreOriginal = in_array('nombre_original', $columnasAdjunto, true)
            ? 'sa.nombre_original'
            : 'NULL AS nombre_original';
        $sqlArchivo = 'SELECT sa.ruta_archivo, ' . $campoNombreOriginal . '
                       FROM solicitud_archivo sa
                       INNER JOIN solicitud_adopcion s ON s.soli_adopcion_id = sa.soli_adopcion_id
                       WHERE sa.solicitud_archivo_id = ?';
        if (!$esAdministrador) {
            $sqlArchivo .= ' AND s.documento_usuario = ?';
        }
        $sqlArchivo .= ' LIMIT 1';
        $consultarArchivo = $conexion->prepare($sqlArchivo);
        if ($esAdministrador) {
            $consultarArchivo->bind_param('i', $idArchivoValidado);
        } else {
            $consultarArchivo->bind_param('is', $idArchivoValidado, $documentoUsuario);
        }
        $consultarArchivo->execute();
        $archivoSolicitado = monpet_stmt_fetch_assoc($consultarArchivo);
        $consultarArchivo->close();
    } catch (Throwable $e) {
        error_log('MonPet - Error al consultar un adjunto de solicitud: ' . $e->getMessage());
        http_response_code(500);
        exit('No fue posible preparar la descarga del archivo.');
    }

    $raizProyecto = realpath(__DIR__ . '/..');
    $rutaGuardada = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) ($archivoSolicitado['ruta_archivo'] ?? ''));
    $rutaEsAbsoluta = preg_match('/^[A-Za-z]:/', $rutaGuardada) === 1
        || str_starts_with($rutaGuardada, DIRECTORY_SEPARATOR);
    $rutaCandidata = $rutaEsAbsoluta
        ? $rutaGuardada
        : ($raizProyecto !== false ? $raizProyecto . DIRECTORY_SEPARATOR . ltrim($rutaGuardada, DIRECTORY_SEPARATOR) : '');
    $archivoReal = $rutaCandidata !== '' ? realpath($rutaCandidata) : false;
    $prefijoPermitido = $raizProyecto !== false ? rtrim($raizProyecto, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : '';

    if (
        !$archivoSolicitado
        || $archivoReal === false
        || !is_file($archivoReal)
        || $prefijoPermitido === ''
        || strncasecmp($archivoReal, $prefijoPermitido, strlen($prefijoPermitido)) !== 0
    ) {
        http_response_code(404);
        exit('No se encontró el archivo solicitado.');
    }

    /*
     * Usa el nombre original guardado al recibir el adjunto para facilitar la descarga.
     * El nombre solo es una etiqueta de descarga; nunca se concatena con la ruta del disco.
     * Se reduce a su último componente y se eliminan controles que podrían alterar cabeceras.
     * Los nombres heredados nulos usan el nombre aleatorio físico como alternativa segura.
     * La versión ASCII evita caracteres problemáticos en clientes de descarga antiguos.
     * filename* conserva el texto UTF-8 que puede mostrar el navegador actual.
     * La ruta real del archivo ya fue verificada antes de construir estos encabezados.
     */
    $nombreOriginalAdjunto = trim((string) ($archivoSolicitado['nombre_original'] ?? ''));
    $nombreBaseAdjunto = $nombreOriginalAdjunto !== '' ? $nombreOriginalAdjunto : basename(str_replace('\\', '/', $archivoReal));
    $nombreArchivoDescarga = basename(str_replace('\\', '/', $nombreBaseAdjunto));
    $nombreArchivoDescarga = preg_replace('/[\x00-\x1F\x7F]/u', '', $nombreArchivoDescarga) ?: 'documento';
    $nombreArchivoAscii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombreArchivoDescarga) ?: 'documento';
    $tipoMimeDescarga = 'application/octet-stream';
    if (class_exists('finfo')) {
        $detectorMime = new finfo(FILEINFO_MIME_TYPE);
        $tipoDetectado = $detectorMime->file($archivoReal);
        if (is_string($tipoDetectado) && $tipoDetectado !== '') {
            $tipoMimeDescarga = $tipoDetectado;
        }
    }

    /* Elimina cualquier espacio emitido por includes antes de escribir el binario descargado. */
    if (ob_get_level() > 0) {
        ob_clean();
    }
    header('Content-Type: ' . $tipoMimeDescarga);
    header('Content-Disposition: attachment; filename="' . $nombreArchivoAscii . '"; filename*=UTF-8\'\'' . rawurlencode($nombreArchivoDescarga));
    header('Content-Length: ' . (string) filesize($archivoReal));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    readfile($archivoReal);
    exit;
}

$camposAdopcionOpcionales = [
    'convivientes',
    'redes_sociales',
    'hay_alergias_o_bebes',
    'convivencia_confirmada',
    'tenencia_vivienda',
    'autorizacion_mascotas',
    'acuerdo_familiar',
    'hay_ninos',
    'edades_ninos',
    'espacios_adecuados',
    'descripcion_espacio_seguro',
];
$columnasSolicitudActuales = monpetListarColumnas($conexion, 'solicitud_adopcion');
$columnasUsuarioActuales = monpetListarColumnas($conexion, 'usuario');
$proyeccionAdopcion = implode(",\n        ", array_map(
    static fn(string $columna): string => in_array($columna, $columnasSolicitudActuales, true)
        ? 'sa.`' . $columna . '` AS `' . $columna . '`'
        : 'NULL AS `' . $columna . '`',
    $camposAdopcionOpcionales
));
$proyeccionTelefono = in_array('telefono', $columnasUsuarioActuales, true)
    ? 'u.telefono AS telefono'
    : 'NULL AS telefono';
$errorConsultaSolicitud = false;
$solicitud = null;

/*
 * Mantiene en la consulta principal los campos base y el JOIN real mascota_id.
 * Las respuestas de la migración 005 se proyectan solo cuando existen en la base activa.
 * Si aún falta esa migración, MySQL devuelve NULL para esos campos y conserva la ficha.
 * El ID de la solicitud continúa filtrado por propietario o por rol administrador.
 * El teléfono también se detecta porque el respaldo anterior no lo declaraba en usuario.
 * Los nombres dinámicos proceden de listas internas cerradas, nunca de parámetros web.
 * Así una extensión pendiente no oculta la mascota asociada ni destruye el diseño.
 */
$sqlBase = "
    SELECT
        sa.soli_adopcion_id,
        sa.comuna,
        sa.sector,
        sa.direccion AS direccion_solicitud,
        sa.sustento_economico,
        sa.observaciones,
        {$proyeccionAdopcion},
        sa.estado AS estado_solicitud,
        sa.fecha_solicitud,
        u.documento_usuario,
        u.nombres,
        u.apellidos,
        u.correo,
        {$proyeccionTelefono},
        u.ciudad AS ciudad_usuario,
        u.pais AS pais_usuario,
        td.nombre AS tipo_documento,
        tv.descripcion_vivienda,
        m.mascota_id,
        m.nombre AS nombre_mascota,
        m.descripcion AS descripcion_mascota,
        m.foto AS foto_mascota,
        m.estado AS estado_mascota,
        m.fecha_nacimiento,
        m.tamano,
        r.nombre AS nombre_raza,
        e.nombre AS nombre_especie,
        ref.nombre AS nombre_refugio,
        ref.ciudad AS ciudad_refugio
    FROM solicitud_adopcion sa
    INNER JOIN usuario u
        ON u.documento_usuario = sa.documento_usuario
    LEFT JOIN tipo_documento td
        ON td.tipo_documento_id = u.tipo_documento_id
    LEFT JOIN tipo_vivienda tv
        ON tv.tipo_vivienda_id = sa.tipo_vivienda_id
    LEFT JOIN mascota m
        ON m.mascota_id = sa.mascota_id
    LEFT JOIN raza r
        ON r.raza_id = m.raza_id
    LEFT JOIN especie e
        ON e.id_especie = r.id_especie
    LEFT JOIN refugio ref
        ON ref.nit = m.nit
";

try {
    if (!$idSolicitudInvalido && $solicitudId !== null) {
        $sql = $sqlBase . ($esAdministrador ? ' WHERE sa.soli_adopcion_id = ? LIMIT 1' : ' WHERE sa.documento_usuario = ? AND sa.soli_adopcion_id = ? LIMIT 1');
        $stmt = $conexion->prepare($sql);
        if ($esAdministrador) {
            $stmt->bind_param('i', $solicitudId);
        } else {
            $stmt->bind_param('si', $documentoUsuario, $solicitudId);
        }
    } elseif (!$idSolicitudInvalido) {
        $sql = $sqlBase . ' WHERE sa.documento_usuario = ? ORDER BY sa.fecha_solicitud DESC, sa.soli_adopcion_id DESC LIMIT 1';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('s', $documentoUsuario);
    }

    $stmt->execute();
    $solicitud = monpet_stmt_fetch_assoc($stmt);
    $stmt->close();
} catch (Throwable $e) {
    error_log('MonPet - Error al consultar detalle de solicitud: ' . $e->getMessage());
    http_response_code(500);
    $errorConsultaSolicitud = true;
    $solicitud = null;
}

if (!$solicitud && !$errorConsultaSolicitud && !$idSolicitudInvalido) {
    http_response_code(404);
}

$archivos = [];
$fechaUltimoArchivo = null;

if ($solicitud) {
    try {
        $columnasAdjunto = monpetListarColumnas($conexion, 'solicitud_archivo');
        $campoNombreOriginalLista = in_array('nombre_original', $columnasAdjunto, true)
            ? 'nombre_original'
            : 'NULL AS nombre_original';
        $stmtArchivos = $conexion->prepare(
            'SELECT solicitud_archivo_id, ruta_archivo, tipo_archivo, ' . $campoNombreOriginalLista . ', fecha_carga
             FROM solicitud_archivo
             WHERE soli_adopcion_id = ?
             ORDER BY fecha_carga DESC, solicitud_archivo_id DESC'
        );
        $idSolicitudArchivos = (int) $solicitud['soli_adopcion_id'];
        $stmtArchivos->bind_param('i', $idSolicitudArchivos);
        $stmtArchivos->execute();
        $archivos = monpet_stmt_fetch_all($stmtArchivos);
        $stmtArchivos->close();

        if (!empty($archivos[0]['fecha_carga'])) {
            $fechaUltimoArchivo = $archivos[0]['fecha_carga'];
        }
    } catch (Throwable $e) {
        error_log('MonPet - Error al consultar archivos de solicitud: ' . $e->getMessage());
        $archivos = [];
    }
}

// El perfil del encabezado se consulta por separado del detalle para que
// la inicial siga apareciendo incluso si el usuario aún no tiene solicitudes.
$nombreUsuario = '';
try {
    $stmtUsuario = $conexion->prepare(
        'SELECT nombres, apellidos FROM usuario WHERE documento_usuario = ? LIMIT 1'
    );
    $stmtUsuario->bind_param('s', $documentoUsuario);
    $stmtUsuario->execute();
    $datosUsuario = monpet_stmt_fetch_assoc($stmtUsuario);
    $stmtUsuario->close();
    if ($datosUsuario) {
        $nombreUsuario = trim(($datosUsuario['nombres'] ?? '') . ' ' . ($datosUsuario['apellidos'] ?? ''));
    }
} catch (mysqli_sql_exception $e) {
    error_log('MonPet - Error al consultar el nombre del usuario: ' . $e->getMessage());
}

preg_match('/^./us', $nombreUsuario, $coincidenciaInicial);
$inicialUsuario = $nombreUsuario !== '' ? strtoupper($coincidenciaInicial[0] ?? substr($nombreUsuario, 0, 1)) : 'U';
$estadoInfo = $solicitud ? monpet_estado((string) $solicitud['estado_solicitud']) : null;
$fotoMascota = $solicitud ? monpet_ruta_imagen($solicitud['foto_mascota'] ?? null) : null;
$fechaEnvio = $solicitud ? monpet_fecha($solicitud['fecha_solicitud'] ?? null) : 'No registrada';
$fechaUltimoArchivoTexto = $fechaUltimoArchivo ? monpet_fecha($fechaUltimoArchivo) : 'Sin documentos adjuntos';

/*
 * La pantalla ofrece cancelación únicamente antes de que la solicitud sea
 * aprobada o cerrada. El mismo normalizador se usa en PHP y en el UPDATE para
 * reconocer variaciones de espacios, guiones, mayúsculas y tildes.
 */
$estadoSolicitudNormalizado = $solicitud
    ? monpet_normalizar_estado((string) $solicitud['estado_solicitud'])
    : '';
$puedeCancelarSolicitud = !$esAdministrador && in_array(
    $estadoSolicitudNormalizado,
    ['pendiente', 'en-revision', 'en-proceso'],
    true
);
$flashDetalleSolicitud = $_SESSION['flash_detalle_solicitud'] ?? null;
unset($_SESSION['flash_detalle_solicitud']);
$nombreSolicitante = $solicitud ? trim((string) $solicitud['nombres'] . ' ' . (string) $solicitud['apellidos']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MonPet - Detalle de solicitud de adopción</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Rancho&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../css/detalle_solicitud.css?v=20261127-cancelacion">
    <link rel="stylesheet" href="../css/componentes_compartidos.css">
    <link rel="stylesheet" href="../css/footer_compartido.css">
</head>
<body>
    <header>
        <div class="contenedor-logo">
            <a href="../index.php" aria-label="Ir al inicio de MonPet">
                <div class="icono-logo"><i class="fa-solid fa-paw"></i></div>
                <div class="texto-logo">
                    <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                    <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart"></i></p>
                </div>
            </a>
        </div>

        <?php require __DIR__ . '/../includes/menu_horizontal.php'; ?>

        <?php require __DIR__ . '/../includes/acciones_usuario.php'; ?>
    </header>

    <div class="zona-principal-cuenta">
        <aside class="barra-lateral-reportes">
            <nav class="navegacion-lateral-reportes" aria-label="Menú de cuenta">
                <a href="../index.php" class="elemento-navegacion-reportes">
                    <i class="fa-solid fa-house"></i><span>Inicio</span>
                </a>
                <a href="configuracion.php" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-user"></i><span>Mi perfil</span>
                </a>
                <a href="favoritos.php" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-star"></i><span>Mis favoritos</span>
                </a>
                <a href="solicitudes.php" class="elemento-navegacion-reportes activo" aria-current="page">
                    <i class="fa-regular fa-file-lines"></i><span>Mis solicitudes</span>
                </a>
                <a href="no_disponible.php?seccion=mis_reportes" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-flag"></i><span>Mis reportes</span>
                </a>
                <a href="no_disponible.php?seccion=mensajes" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-comment-dots"></i><span>Mensajes</span>
                </a>
                <a href="configuracion.php" class="elemento-navegacion-reportes">
                    <i class="fa-solid fa-gear"></i><span>Configuración</span>
                </a>
            </nav>

            <div class="tarjeta-ayuda-reportes">
                <div class="icono-ayuda-reportes"><i class="fa-solid fa-headset"></i></div>
                <div class="informacion-ayuda-reportes">
                    <h3>¿Necesitas ayuda?</h3>
                    <p>Estamos aquí para ayudarte.</p>
                    <a class="enlace-soporte-reportes" href="no_disponible.php?seccion=contacto">Contactar soporte <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </div>
            </div>
        </aside>

        <main class="contenido-detalle-solicitud">
            <nav class="migas-navegacion" aria-label="Ruta de navegación">
                <a href="../index.php" class="enlace-miga"><i class="fa-solid fa-house"></i><span>Inicio</span></a>
                <i class="fa-solid fa-chevron-right separador-miga"></i>
                <span class="enlace-miga">Mi cuenta</span>
                <i class="fa-solid fa-chevron-right separador-miga"></i>
                <a href="solicitudes.php" class="enlace-miga">Mis solicitudes</a>
                <i class="fa-solid fa-chevron-right separador-miga"></i>
                <span class="miga-actual">Detalle de solicitud</span>
            </nav>

            <?php if (is_array($flashDetalleSolicitud) && !empty($flashDetalleSolicitud['texto'])): ?>
                <?php $flashEsExito = ($flashDetalleSolicitud['tipo'] ?? '') === 'exito'; ?>
                <div class="mensaje-accion-solicitud <?= $flashEsExito ? 'exito' : 'error' ?>"
                    role="<?= $flashEsExito ? 'status' : 'alert' ?>">
                    <i class="fa-solid <?= $flashEsExito ? 'fa-circle-check' : 'fa-circle-exclamation' ?>" aria-hidden="true"></i>
                    <span><?= monpet_e($flashDetalleSolicitud['texto']) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$solicitud): ?>
                <section class="mensaje-sin-solicitud" role="<?= $errorConsultaSolicitud ? 'alert' : 'status' ?>">
                    <i class="fa-regular fa-folder-open"></i>
                    <h1><?= $errorConsultaSolicitud ? 'No pudimos cargar la solicitud' : 'No encontramos esta solicitud' ?></h1>
                    <p><?= $errorConsultaSolicitud
                        ? 'La información no está disponible por el momento. Inténtalo más tarde o vuelve a tus solicitudes.'
                        : ($idSolicitudInvalido ? 'El identificador recibido no es válido.' : 'Verifica el identificador o vuelve a la sección de mis solicitudes.') ?></p>
                    <a href="solicitudes.php" class="boton-volver"><i class="fa-solid fa-arrow-left"></i><span>Volver a mis solicitudes</span></a>
                </section>
            <?php else: ?>
                <section class="encabezado-detalle">
                    <div class="titulo-detalle">
                        <div class="icono-titulo"><i class="fa-solid fa-file-lines"></i></div>
                        <div class="texto-encabezado">
                            <h1>Detalle de solicitud de adopción</h1>
                            <p>N.º de solicitud: <strong>#<?= (int) $solicitud['soli_adopcion_id'] ?></strong></p>
                        </div>
                    </div>
                    <a href="solicitudes.php" class="boton-volver">
                        <i class="fa-solid fa-arrow-left"></i><span>Volver a mis solicitudes</span>
                    </a>
                </section>

                <section class="tarjeta-estado-solicitud">
                    <div class="bloque-estado-actual">
                        <h2>Estado actual</h2>
                        <div class="estado-en-revision <?= monpet_e($estadoInfo[1]) ?>">
                            <i class="fa-solid <?= monpet_e($estadoInfo[2]) ?>"></i>
                            <span><?= monpet_e($estadoInfo[0]) ?></span>
                        </div>
                        <p><?= monpet_e($estadoInfo[3]) ?></p>
                        <p class="texto-secundario-estado">Este estado corresponde al valor guardado en tu solicitud.</p>
                    </div>

                    <div class="fechas-solicitud">
                        <div class="dato-fecha">
                            <div class="icono-fecha"><i class="fa-regular fa-calendar"></i></div>
                            <div><h3>Fecha de solicitud</h3><p><?= monpet_e($fechaEnvio) ?></p></div>
                        </div>
                        <div class="dato-fecha">
                            <div class="icono-fecha"><i class="fa-solid fa-paperclip"></i></div>
                            <div><h3>Último documento adjuntado</h3><p><?= monpet_e($fechaUltimoArchivoTexto) ?></p></div>
                        </div>
                    </div>

                    <div class="ilustracion-estado" aria-hidden="true">
                        <img src="../img/bgKYZ01.svg" alt="">
                    </div>
                </section>

                <section class="tarjeta-resumen-solicitud">
                    <div class="resumen-mascota">
                        <h2>Mascota</h2>
                        <?php if (!empty($solicitud['mascota_id'])): ?>
                            <div class="ficha-mascota">
                                <?php if ($fotoMascota): ?>
                                    <img class="foto-mascota" src="<?= monpet_e($fotoMascota) ?>" alt="Fotografía de <?= monpet_e($solicitud['nombre_mascota']) ?>">
                                <?php else: ?>
                                    <div class="foto-mascota foto-mascota-vacia" role="img" aria-label="Mascota sin fotografía"><i class="fa-solid fa-paw"></i></div>
                                <?php endif; ?>
                                <div class="datos-mascota">
                                    <div class="nombre-mascota"><h3><?= monpet_texto($solicitud['nombre_mascota'], 'Mascota sin nombre') ?></h3></div>
                                    <p class="raza-mascota">
                                        <?= monpet_texto($solicitud['nombre_raza'], 'Raza no registrada') ?>
                                        <?php if (!empty($solicitud['nombre_especie'])): ?> · <?= monpet_e($solicitud['nombre_especie']) ?><?php endif; ?>
                                    </p>
                                    <div class="caracteristicas-mascota">
                                        <span><i class="fa-regular fa-clock"></i><?= monpet_e(monpet_edad($solicitud['fecha_nacimiento'] ?? null)) ?></span>
                                        <span><i class="fa-solid fa-paw"></i><?= monpet_texto($solicitud['tamano'], 'Tamaño no registrado') ?></span>
                                    </div>
                                    <p class="ubicacion-mascota"><i class="fa-solid fa-location-dot"></i><?= monpet_texto($solicitud['ciudad_refugio'], 'Ubicación no registrada') ?></p>
                                    <span class="etiqueta-disponible"><?= monpet_texto($solicitud['estado_mascota'], 'Estado no registrado') ?></span>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="dato-no-disponible">La base de datos no tiene una mascota asociada a esta solicitud.</p>
                        <?php endif; ?>
                    </div>

                    <div class="separador-resumen"></div>

                    <div class="resumen-datos-solicitud">
                        <h2>Resumen de la solicitud</h2>
                        <div class="dato-resumen">
                            <h3>Refugio</h3>
                            <p><i class="fa-solid fa-house"></i><?= monpet_texto($solicitud['nombre_refugio'], 'No asociado a un refugio') ?></p>
                        </div>
                        <div class="dato-resumen">
                            <h3>Tipo de vivienda</h3>
                            <p><i class="fa-solid fa-house-user"></i><?= monpet_texto($solicitud['descripcion_vivienda']) ?></p>
                        </div>
                        <div class="dato-resumen">
                            <h3>Solicitante</h3>
                            <p><i class="fa-regular fa-user"></i><?= monpet_texto($nombreSolicitante, 'Usuario') ?></p>
                        </div>
                    </div>
                </section>

                <section class="tarjeta-informacion-solicitud">
                    <div class="pestanas-solicitud">
                        <span class="pestana-activa">Información registrada</span>
                    </div>

                    <div class="fila-datos-solicitud">
                        <article class="bloque-informacion">
                            <h2>Información personal</h2>
                            <div class="fila-dato-personal"><span>Nombre completo</span><strong><?= monpet_texto($nombreSolicitante, 'Usuario') ?></strong></div>
                            <div class="fila-dato-personal"><span>Tipo de documento</span><strong><?= monpet_texto($solicitud['tipo_documento']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Número de documento</span><strong><?= monpet_texto($solicitud['documento_usuario']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Correo electrónico</span><strong><?= monpet_texto($solicitud['correo']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Teléfono</span><strong><?= monpet_texto($solicitud['telefono']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Ciudad</span><strong><?= monpet_texto($solicitud['ciudad_usuario']) ?></strong></div>
                        </article>

                        <article class="bloque-informacion">
                            <h2>Información del hogar</h2>
                            <div class="fila-dato-personal"><span>Comuna</span><strong><?= monpet_texto(monpetEtiquetaComunaSolicitud($solicitud['comuna'])) ?></strong></div>
                            <div class="fila-dato-personal"><span>Sector o barrio</span><strong><?= monpet_texto($solicitud['sector']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Dirección</span><strong><?= monpet_texto($solicitud['direccion_solicitud']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Tipo de vivienda</span><strong><?= monpet_texto($solicitud['descripcion_vivienda']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Sustento económico</span><strong><?= monpet_texto($solicitud['sustento_economico']) ?></strong></div>
                        </article>
                        <!--
                            Este bloque muestra las respuestas familiares de la solicitud actual.
                            Los valores se leen de columnas guardadas en solicitud_adopcion.
                            Las respuestas TINYINT se convierten con el helper Sí/No del servidor.
                            Los campos anulables conservan “No registrado” en solicitudes antiguas.
                            La convivencia solo se informa cuando el hogar declaró alergias o bebés.
                            Redes y descripciones se escapan para que el texto no ejecute HTML.
                            El contenido queda asociado al ID de solicitud consultado y autorizado.
                        -->
                        <article class="bloque-informacion">
                            <h2>Familia y condiciones del hogar</h2>
                            <div class="fila-dato-personal"><span>Con quién vive</span><strong><?= monpet_texto($solicitud['convivientes']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Redes sociales</span><strong><?= monpet_texto($solicitud['redes_sociales']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Personas alérgicas o bebés</span><strong><?= monpet_e(monpet_respuesta_si_no($solicitud['hay_alergias_o_bebes'])) ?></strong></div>
                            <div class="fila-dato-personal"><span>Convivencia confirmada</span><strong><?= (int) ($solicitud['hay_alergias_o_bebes'] ?? 0) === 1 ? monpet_e(monpet_respuesta_si_no($solicitud['convivencia_confirmada'])) : 'No aplica' ?></strong></div>
                            <div class="fila-dato-personal"><span>Vivienda propia o en arriendo</span><strong><?= monpet_texto($solicitud['tenencia_vivienda']) ?></strong></div>
                            <div class="fila-dato-personal"><span>Autorización para mascotas</span><strong><?= monpet_e(monpet_respuesta_si_no($solicitud['autorizacion_mascotas'])) ?></strong></div>
                            <div class="fila-dato-personal"><span>Acuerdo familiar</span><strong><?= monpet_e(monpet_respuesta_si_no($solicitud['acuerdo_familiar'])) ?></strong></div>
                            <div class="fila-dato-personal"><span>Hay niños</span><strong><?= monpet_e(monpet_respuesta_si_no($solicitud['hay_ninos'])) ?></strong></div>
                            <?php if ((int) ($solicitud['hay_ninos'] ?? 0) === 1): ?><div class="fila-dato-personal"><span>Edades</span><strong><?= monpet_texto($solicitud['edades_ninos']) ?></strong></div><?php endif; ?>
                            <div class="fila-dato-personal"><span>Espacios adecuados y seguros</span><strong><?= monpet_e(monpet_respuesta_si_no($solicitud['espacios_adecuados'])) ?></strong></div>
                            <?php if (trim((string) ($solicitud['descripcion_espacio_seguro'] ?? '')) !== ''): ?><div class="fila-dato-personal"><span>Descripción del espacio</span><strong><?= nl2br(monpet_e($solicitud['descripcion_espacio_seguro'])) ?></strong></div><?php endif; ?>
                        </article>
                    </div>

                    <article class="mensaje-adoptante">
                        <h2>Información para adoptar</h2>
                        <div class="texto-mensaje">
                            <i class="fa-solid fa-quote-left" aria-hidden="true"></i>
                            <p><?= nl2br(monpet_texto($solicitud['observaciones'], 'No se registraron observaciones adicionales.')) ?></p>
                        </div>
                    </article>

                    <article class="documentos-adjuntos">
                        <h2>Documentos adjuntos</h2>
                        <?php if (!empty($archivos)): ?>
                            <div class="lista-documentos">
                                <?php foreach ($archivos as $archivo): ?>
                                    <?php
                                        $nombreArchivo = trim((string) ($archivo['nombre_original'] ?? '')) ?: basename(str_replace('\\', '/', (string) $archivo['ruta_archivo']));
                                        $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
                                        $iconoArchivo = $extension === 'pdf' ? 'fa-file-pdf' : (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) ? 'fa-file-image' : 'fa-file-lines');
                                        $tipoArchivo = trim((string) ($archivo['tipo_archivo'] ?? ''));
                                    ?>
                                    <div class="documento-adjunto">
                                        <div class="icono-documento"><i class="fa-regular <?= monpet_e($iconoArchivo) ?>"></i></div>
                                        <div class="datos-documento">
                                            <strong><?= monpet_texto($tipoArchivo, 'Archivo adjunto') ?></strong>
                                            <span><?= monpet_texto($nombreArchivo, 'Nombre no disponible') ?></span>
                                        </div>
                                        <a href="detalle_solicitud.php?id=<?= (int) $solicitud['soli_adopcion_id'] ?>&amp;descargar_archivo=<?= (int) $archivo['solicitud_archivo_id'] ?>" class="boton-descarga" aria-label="Descargar <?= monpet_e($nombreArchivo) ?>">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="dato-no-disponible">Esta solicitud no tiene documentos adjuntos registrados.</p>
                        <?php endif; ?>
                    </article>
                </section>

                <section class="aviso-retiro-solicitud">
                    <div>
                        <h2>¿Deseas cancelar tu solicitud?</h2>
                        <p>
                            <?= $puedeCancelarSolicitud
                                ? 'Puedes cancelar una solicitud que aún está pendiente o en proceso de revisión.'
                                : 'Esta solicitud ya no se puede cancelar desde esta etapa.' ?>
                        </p>
                    </div>
                    <?php if ($puedeCancelarSolicitud): ?>
                        <!-- La confirmación evita un retiro accidental y el POST protegido conserva el historial. -->
                        <form class="form-retirar-solicitud" method="post"
                            action="detalle_solicitud.php?id=<?= (int) $solicitud['soli_adopcion_id'] ?>"
                            onsubmit="return window.confirm('¿Confirmas que deseas cancelar esta solicitud?');">
                            <input type="hidden" name="accion_solicitud" value="cancelar">
                            <input type="hidden" name="soli_adopcion_id" value="<?= (int) $solicitud['soli_adopcion_id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= monpet_e($tokenCancelarSolicitud) ?>">
                            <button type="submit" class="boton-retirar-solicitud">
                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i><span>Cancelar solicitud</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <span class="solicitud-no-cancelable" aria-live="polite">
                            <?= in_array($estadoSolicitudNormalizado, ['cancelada', 'retirada'], true)
                                ? 'Solicitud cancelada'
                                : 'Cancelación no disponible' ?>
                        </span>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>

    <?php require __DIR__ . "/../includes/footer_monpet.php"; ?>
</body>
</html>
