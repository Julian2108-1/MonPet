<?php
declare(strict_types=1);

/*
 * Recibe el formulario multipart de adopción y guarda sus datos en MySQL.
 * La sesión identifica al solicitante y el token impide envíos ajenos al formulario.
 * Los datos personales editables actualizan el perfil existente, sin duplicar columnas.
 * Las respuestas familiares se guardan en solicitud_adopcion ligadas a la mascota.
 * La cédula y el recibo se validan por extensión, MIME, firma y máximo de 10 MB.
 * Los nombres físicos son aleatorios y la tabla solicitud_archivo conserva cada tipo.
 * La transacción agrupa perfil, solicitud y archivos para evitar estados parciales.
 * Ante un error, se revierten filas, se borran temporales movidos y se muestra el motivo.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../db/conexion.php';

function monpetAdopcionVolver(string $tipo, string $mensaje, ?int $idMascota = null): never
{
    $_SESSION['flash_adopcion'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    $destino = 'solicitud_adopcion.php';
    if ($idMascota !== null) {
        $destino .= '?mascota_id=' . $idMascota;
    }
    header('Location: ' . $destino, true, 303);
    exit;
}

function monpetAdopcionTexto(string $campo, int $maximo): string
{
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        return '';
    }
    $valor = trim($valor);
    return strlen($valor) <= $maximo ? $valor : '';
}

/*
 * Comprueba el archivo temporal sin confiar en el nombre ni en el MIME del navegador.
 * Limita tamaño y tipos a PDF, JPEG o PNG como pide el formulario de adopción.
 * Las imágenes se abren con getimagesize y los PDF deben comenzar con su firma real.
 * El nombre de descarga nunca se reutiliza para construir una ruta del servidor.
 * Los documentos faltantes, parciales o mayores a 10 MB se rechazan antes de moverlos.
 * Esta validación se aplica por separado a la cédula y al recibo de servicio público.
 * Retorna MIME y extensión normalizados para guardarlos y mostrarlos en el detalle.
 */
function monpetValidarAdjuntoAdopcion(array $archivo, bool $obligatorio, int $limiteBytes): array
{
    $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE && !$obligatorio) {
        return ['valido' => true, 'vacio' => true];
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($archivo['tmp_name'] ?? ''))) {
        throw new RuntimeException($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
            ? 'Uno de los archivos supera el límite de carga configurado en PHP.'
            : ($error === UPLOAD_ERR_NO_FILE ? 'Adjunta tanto la cédula como el recibo de servicio público.' : 'No se pudo recibir uno de los documentos. Vuelve a seleccionarlo.'));
    }

    $rutaTemporal = (string) $archivo['tmp_name'];
    $tamano = (int) ($archivo['size'] ?? 0);
    if ($tamano <= 0 || $tamano > $limiteBytes) {
        $limiteMb = max(1, (int) floor($limiteBytes / (1024 * 1024)));
        throw new RuntimeException('Cada documento adjunto debe pesar como máximo ' . $limiteMb . ' MB.');
    }
    $detector = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $detector->file($rutaTemporal);
    $formatos = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($formatos[$mime])) {
        throw new RuntimeException('Usa archivos PDF, JPG o PNG para la cédula y el recibo.');
    }
    if (str_starts_with($mime, 'image/') && @getimagesize($rutaTemporal) === false) {
        throw new RuntimeException('Uno de los archivos de imagen está dañado o no es una imagen válida.');
    }
    if ($mime === 'application/pdf' && file_get_contents($rutaTemporal, false, null, 0, 5) !== '%PDF-') {
        throw new RuntimeException('Uno de los documentos no tiene una firma PDF válida.');
    }
    return ['valido' => true, 'vacio' => false, 'mime' => $mime, 'extension' => $formatos[$mime], 'temporal' => $rutaTemporal, 'nombre_original' => (string) ($archivo['name'] ?? 'documento')];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}
$documentoSesion = trim((string) ($_SESSION['documento_usuario'] ?? ''));
if ($documentoSesion === '') {
    header('Location: iniciar_sesion.php');
    exit;
}
$idMascota = filter_var($_POST['mascota_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$idMascota = $idMascota === false ? null : (int) $idMascota;
$tokenSesion = (string) ($_SESSION['csrf_solicitud_adopcion'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, (string) ($_POST['csrf_token'] ?? ''))) {
    monpetAdopcionVolver('error', 'La sesión del formulario venció. Recarga la página y vuelve a enviar la solicitud.', $idMascota);
}
if (($_POST['acepta_terminos'] ?? '') !== '1' || ($_POST['acepta_privacidad'] ?? '') !== '1') {
    monpetAdopcionVolver('error', 'Para enviar la solicitud debes aceptar los términos y la política de privacidad.', $idMascota);
}

$nombreCompleto = preg_replace('/\s+/u', ' ', monpetAdopcionTexto('nombre_completo', 201)) ?? '';
$trozosNombre = preg_split('/\s+/u', $nombreCompleto, 2, PREG_SPLIT_NO_EMPTY) ?: [];
$nombres = (string) ($trozosNombre[0] ?? '');
$apellidos = (string) ($trozosNombre[1] ?? '');
$correo = monpetAdopcionTexto('correo_electronico', 150);
$telefono = monpetAdopcionTexto('telefono', 20);
$ciudad = monpetAdopcionTexto('ciudad', 100);
$direccion = monpetAdopcionTexto('direccion', 150);
$comunaSeleccionada = monpetAdopcionTexto('comuna', 10);
/*
 * Convierte el valor corto del selector de comunas en la etiqueta que ve la persona.
 * El formulario conserva los IDs numéricos para cargar los barrios dependientes con JavaScript.
 * El servidor acepta solo las opciones presentadas y no confía en una comuna enviada a mano.
 * La solicitud almacena el nombre legible para que el detalle no muestre únicamente un número.
 * Las etiquetas coinciden con las opciones actuales de solicitud_adopcion.php.
 * Una opción ausente produce un error de validación antes de actualizar el perfil.
 * Los registros antiguos con el valor numérico siguen siendo legibles en sus pantallas.
 */
$etiquetasComuna = [
    '1' => 'Comuna 1 - Compartir',
    '2' => 'Comuna 2 - Soacha Central',
    '3' => 'Comuna 3 - La Despensa',
    '4' => 'Comuna 4 - Cazucá',
    '5' => 'Comuna 5 - San Mateo',
    '6' => 'Comuna 6 - San Humberto',
];
$comuna = $etiquetasComuna[$comunaSeleccionada] ?? '';
$barrio = monpetAdopcionTexto('barrio', 100);
$motivacion = monpetAdopcionTexto('motivacion', 1000);
$convivientes = monpetAdopcionTexto('convivientes', 2000);
$redes = monpetAdopcionTexto('redes_sociales', 500);
$edades = monpetAdopcionTexto('edades_ninos', 120);
$descripcionEspacio = monpetAdopcionTexto('descripcion_espacio_seguro', 3000);
$tenencia = monpetAdopcionTexto('tenencia_vivienda', 20);
$tipoVivienda = filter_var($_POST['tipo_vivienda_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$tipoVivienda = $tipoVivienda === false ? null : (int) $tipoVivienda;
$aSiNo = static function (string $campo): ?int {
    $valor = $_POST[$campo] ?? null;
    return $valor === 'si' ? 1 : ($valor === 'no' ? 0 : null);
};
$alergias = $aSiNo('hay_alergias_o_bebes');
$convivencia = $aSiNo('convivencia_confirmada');
$autorizacion = $aSiNo('autorizacion_mascotas');
$acuerdo = $aSiNo('acuerdo_familiar');
$hayNinos = $aSiNo('hay_ninos');
$espacios = $aSiNo('espacios_adecuados');

$errores = [];
if ($idMascota === null) $errores[] = 'No se indicó una mascota válida.';
if ($nombres === '' || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) $errores[] = 'Revisa tu nombre y correo electrónico.';
if (!preg_match('/^[0-9+() .-]{7,20}$/', $telefono)) $errores[] = 'Ingresa un teléfono válido.';
if ($ciudad === '' || $direccion === '' || $comuna === '' || $barrio === '') $errores[] = 'Completa ciudad y dirección de residencia.';
if ($redes !== '') {
    $enlacesSociales = preg_split('/[,;\r\n]+/u', $redes, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($enlacesSociales) > 2) {
        $errores[] = 'Indica como máximo dos enlaces de redes sociales.';
    }
    foreach ($enlacesSociales as $enlaceSocial) {
        $enlaceSocial = trim($enlaceSocial);
        $esquemaSocial = strtolower((string) parse_url($enlaceSocial, PHP_URL_SCHEME));
        if (!filter_var($enlaceSocial, FILTER_VALIDATE_URL) || !in_array($esquemaSocial, ['http', 'https'], true)) {
            $errores[] = 'Los enlaces sociales deben ser URLs completas que comiencen por http:// o https://.';
            break;
        }
    }
}
if (strlen($motivacion) < 30) $errores[] = 'La motivación debe tener al menos 30 caracteres.';
if ($tipoVivienda === null || !in_array($tenencia, ['propia', 'arriendo'], true)) $errores[] = 'Selecciona el tipo y la tenencia de la vivienda.';
if ($autorizacion === null || $acuerdo === null || $hayNinos === null || $espacios === null || $alergias === null) $errores[] = 'Responde las preguntas obligatorias del hogar.';
if ($alergias === 1 && $convivencia === null) $errores[] = 'Indica si las personas alérgicas o los bebés han confirmado que pueden convivir con la mascota.';
if ($hayNinos === 1 && $edades === '') $errores[] = 'Indica las edades de los niños que viven en el hogar.';
if ($espacios === 1 && $descripcionEspacio === '') $errores[] = 'Describe el espacio seguro donde vivirá la mascota.';
if (isset($_FILES['documento_identidad'], $_FILES['recibo_servicio'])) {
    try {
        $adjuntos = [
            ['archivo' => monpetValidarAdjuntoAdopcion($_FILES['documento_identidad'], true, 10 * 1024 * 1024), 'tipo' => 'Documento de identidad'],
            ['archivo' => monpetValidarAdjuntoAdopcion($_FILES['recibo_servicio'], true, 10 * 1024 * 1024), 'tipo' => 'Recibo de servicio público'],
        ];
    } catch (RuntimeException $errorArchivo) {
        $errores[] = $errorArchivo->getMessage();
    }
} else {
    $adjuntos = [];
    $errores[] = 'Adjunta tanto la cédula como el recibo de servicio público.';
}
/*
 * Conserva los documentos complementarios que ya ofrecía la tercera etapa del formulario.
 * Cada carga opcional usa el mismo control de MIME y firma que los archivos obligatorios.
 * Se aceptan como máximo tres archivos adicionales y cada uno puede pesar hasta 5 MB.
 * Los espacios vacíos que genera un selector multiple se ignoran sin crear filas vacías.
 * Los archivos válidos se guardan en la misma carpeta privada y transacción de la solicitud.
 * Su tipo queda marcado como adicional para que el detalle los distinga de cédula y recibo.
 * Un archivo inválido detiene el envío antes de modificar perfil, solicitud o disco.
 */
if (isset($_FILES['documentos']) && is_array($_FILES['documentos']['name'] ?? null)) {
    $cargaOpcional = $_FILES['documentos'];
    $cantidadOpcionales = count($cargaOpcional['name']);
    if ($cantidadOpcionales > 3) {
        $errores[] = 'Puedes adjuntar máximo 3 documentos adicionales.';
    } else {
        for ($indiceOpcional = 0; $indiceOpcional < $cantidadOpcionales; $indiceOpcional++) {
            $archivoOpcional = [
                'name' => $cargaOpcional['name'][$indiceOpcional] ?? '',
                'type' => $cargaOpcional['type'][$indiceOpcional] ?? '',
                'tmp_name' => $cargaOpcional['tmp_name'][$indiceOpcional] ?? '',
                'error' => $cargaOpcional['error'][$indiceOpcional] ?? UPLOAD_ERR_NO_FILE,
                'size' => $cargaOpcional['size'][$indiceOpcional] ?? 0,
            ];
            try {
                $validacionOpcional = monpetValidarAdjuntoAdopcion($archivoOpcional, false, 5 * 1024 * 1024);
                if (empty($validacionOpcional['vacio'])) {
                    $adjuntos[] = ['archivo' => $validacionOpcional, 'tipo' => 'Documento adicional'];
                }
            } catch (RuntimeException $errorOpcional) {
                $errores[] = $errorOpcional->getMessage();
            }
        }
    }
}

if ($errores) monpetAdopcionVolver('error', implode(' ', $errores), $idMascota);

$archivosMovidos = [];
$conexion->begin_transaction();
try {
    $mascota = $conexion->prepare("SELECT mascota_id FROM mascota WHERE mascota_id = ? AND LOWER(TRIM(estado)) = 'disponible' LIMIT 1 FOR UPDATE");
    $mascota->bind_param('i', $idMascota);
    $mascota->execute();
    $mascota->store_result();
    $disponible = $mascota->num_rows === 1;
    $mascota->close();
    if (!$disponible) throw new RuntimeException('Esta mascota ya no aparece disponible para adopciÃ³n.');

    $duplicada = $conexion->prepare("SELECT soli_adopcion_id FROM solicitud_adopcion WHERE documento_usuario = ? AND mascota_id = ? AND (LOWER(estado) IN ('pendiente', 'en proceso') OR LOWER(estado) LIKE 'en revi%') LIMIT 1");
    $duplicada->bind_param('si', $documentoSesion, $idMascota);
    $duplicada->execute();
    $duplicada->store_result();
    $yaSolicitoMascota = $duplicada->num_rows > 0;
    $duplicada->close();
    if ($yaSolicitoMascota) throw new RuntimeException('Ya tienes una solicitud activa para esta mascota.');
    if (!$disponible) throw new RuntimeException('Esta mascota ya no aparece disponible para adopción.');

    $vivienda = $conexion->prepare('SELECT tipo_vivienda_id FROM tipo_vivienda WHERE tipo_vivienda_id = ? LIMIT 1');
    $vivienda->bind_param('i', $tipoVivienda);
    $vivienda->execute();
    $vivienda->store_result();
    $viviendaValida = $vivienda->num_rows === 1;
    $vivienda->close();
    if (!$viviendaValida) throw new RuntimeException('El tipo de vivienda seleccionado ya no está disponible.');

    $actualizarPerfil = $conexion->prepare('UPDATE usuario SET nombres = ?, apellidos = ?, correo = ?, telefono = ?, ciudad = ?, direccion = ? WHERE documento_usuario = ?');
    $actualizarPerfil->bind_param('sssssss', $nombres, $apellidos, $correo, $telefono, $ciudad, $direccion, $documentoSesion);
    $actualizarPerfil->execute();
    $actualizarPerfil->close();

    $insertar = $conexion->prepare('INSERT INTO solicitud_adopcion
        (documento_usuario, comuna, sector, direccion, tipo_vivienda_id, sustento_economico, observaciones, mascota_id,
         convivientes, redes_sociales, hay_alergias_o_bebes, convivencia_confirmada, tenencia_vivienda,
         autorizacion_mascotas, acuerdo_familiar, hay_ninos, edades_ninos, espacios_adecuados, descripcion_espacio_seguro,
         acepta_terminos, acepta_privacidad, fecha_aceptacion)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $observaciones = '';
    $aceptaTerminos = 1;
    $aceptaPrivacidad = 1;
    $fechaAceptacion = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
    $tiposInsercion = 'ssssississiisiiisis' . 'iis';
    $insertar->bind_param($tiposInsercion, $documentoSesion, $comuna, $barrio, $direccion, $tipoVivienda, $motivacion, $observaciones, $idMascota, $convivientes, $redes, $alergias, $convivencia, $tenencia, $autorizacion, $acuerdo, $hayNinos, $edades, $espacios, $descripcionEspacio, $aceptaTerminos, $aceptaPrivacidad, $fechaAceptacion);
    $insertar->execute();
    $idSolicitud = (int) $conexion->insert_id;
    $insertar->close();

    $directorioRelativo = 'uploads/solicitudes/' . $idSolicitud;
    $directorioAbsoluto = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $directorioRelativo);
    if (!is_dir($directorioAbsoluto) && !mkdir($directorioAbsoluto, 0750, true) && !is_dir($directorioAbsoluto)) {
        throw new RuntimeException('No se pudo preparar el almacenamiento privado de documentos.');
    }
    $guardarArchivo = $conexion->prepare('INSERT INTO solicitud_archivo (soli_adopcion_id, ruta_archivo, tipo_archivo, nombre_original) VALUES (?, ?, ?, ?)');
    foreach ($adjuntos as $adjunto) {
        $nombreSeguro = bin2hex(random_bytes(20)) . '.' . $adjunto['archivo']['extension'];
        $rutaRelativa = $directorioRelativo . '/' . $nombreSeguro;
        $destino = $directorioAbsoluto . DIRECTORY_SEPARATOR . $nombreSeguro;
        if (!move_uploaded_file($adjunto['archivo']['temporal'], $destino)) {
            throw new RuntimeException('No se pudo guardar uno de los documentos adjuntos.');
        }
        $archivosMovidos[] = $destino;
        $tipo = $adjunto['tipo'] . ' (' . $adjunto['archivo']['mime'] . ')';
        $nombreOriginal = preg_replace('/[\x00-\x1F\x7F]/u', '', basename((string) ($adjunto['archivo']['nombre_original'] ?? 'documento')));
        $nombreOriginal = function_exists('mb_substr') ? mb_substr($nombreOriginal, 0, 255, 'UTF-8') : substr($nombreOriginal, 0, 255);
        $guardarArchivo->bind_param('isss', $idSolicitud, $rutaRelativa, $tipo, $nombreOriginal);
        $guardarArchivo->execute();
    }
    $guardarArchivo->close();
    $conexion->commit();
    unset($_SESSION['csrf_solicitud_adopcion']);
    $_SESSION['flash_detalle_solicitud'] = ['tipo' => 'exito', 'texto' => 'Tu solicitud fue guardada y quedó asociada a tu cuenta.'];
    header('Location: detalle_solicitud.php?id=' . $idSolicitud, true, 303);
    exit;
} catch (Throwable $error) {
    $conexion->rollback();
    foreach ($archivosMovidos as $ruta) if (is_file($ruta)) @unlink($ruta);
    error_log('MonPet adopción: ' . $error->getMessage());
    monpetAdopcionVolver('error', $error instanceof RuntimeException ? $error->getMessage() : 'No fue posible guardar la solicitud. Verifica tu conexión e inténtalo nuevamente.', $idMascota);
}
