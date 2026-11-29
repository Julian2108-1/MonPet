<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../db/conexion.php';

if (!isset($conexion) || !($conexion instanceof mysqli)) {
    http_response_code(500);
    exit('No fue posible establecer la conexión con la base de datos.');
}

$conexion->set_charset('utf8mb4');

function escapar_reporte($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

function valor_reporte(string $campo, string $predeterminado = ''): string
{
    return escapar_reporte($_POST[$campo] ?? $predeterminado);
}

function longitud_texto_reporte(string $texto): int
{
    return function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
}

/*
 * Cloudinary firma cada solicitud del lado del servidor para que la API Secret
 * nunca llegue al navegador. Los parámetros se ordenan antes de calcular SHA-1,
 * siguiendo el formato de firma de la API de carga autenticada de Cloudinary.
 */
function firma_cloudinary_reporte(array $parametros, string $apiSecret): string
{
    ksort($parametros);
    $partes = [];
    foreach ($parametros as $nombre => $valor) {
        if ($valor !== '' && $valor !== null) {
            $partes[] = $nombre . '=' . $valor;
        }
    }
    return sha1(implode('&', $partes) . $apiSecret);
}

/*
 * Envía un archivo temporal validado a Cloudinary mediante cURL seguro.
 * La respuesta solo se acepta si trae URL HTTPS y public_id, pues ambos valores
 * son necesarios para mostrar la foto y poder borrarla si falla MySQL.
 */
function subir_foto_cloudinary_reporte(
    string $archivoTemporal,
    string $mime,
    string $cloudName,
    string $apiKey,
    string $apiSecret
): array {
    $timestamp = time();
    $parametros = ['folder' => 'monpet/reportes', 'timestamp' => $timestamp];
    $firma = firma_cloudinary_reporte($parametros, $apiSecret);
    $nombreArchivo = bin2hex(random_bytes(12)) . '.' . ($mime === 'image/png' ? 'png' : 'jpg');
    $urlApi = 'https://api.cloudinary.com/v1_1/' . rawurlencode($cloudName) . '/image/upload';
    $curl = curl_init($urlApi);

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_POSTFIELDS => [
            'file' => new CURLFile($archivoTemporal, $mime, $nombreArchivo),
            'api_key' => $apiKey,
            'timestamp' => $timestamp,
            'folder' => 'monpet/reportes',
            'signature' => $firma,
        ],
    ]);

    $respuesta = curl_exec($curl);
    $codigoHttp = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $errorCurl = curl_error($curl);
    curl_close($curl);

    if ($respuesta === false || $codigoHttp < 200 || $codigoHttp >= 300) {
        error_log('Fallo de carga de foto a Cloudinary. HTTP ' . $codigoHttp . ' ' . $errorCurl);
        throw new RuntimeException('No se pudo subir una de las imágenes al almacenamiento externo.');
    }

    $datos = json_decode($respuesta, true);
    $urlSegura = is_array($datos) ? (string)($datos['secure_url'] ?? '') : '';
    $publicId = is_array($datos) ? (string)($datos['public_id'] ?? '') : '';
    if ($urlSegura === '' || !str_starts_with($urlSegura, 'https://') || $publicId === '') {
        throw new RuntimeException('Cloudinary devolvió una referencia de imagen incompleta.');
    }

    return ['url' => $urlSegura, 'public_id' => $publicId, 'mime' => $mime];
}

/*
 * Intenta eliminar una foto ya subida cuando el registro asociado falla.
 * Si el proveedor no responde, se registra el public_id para que el incidente
 * pueda rastrearse sin escribir credenciales ni datos de contacto en el log.
 */
function eliminar_foto_cloudinary_reporte(
    string $publicId,
    string $cloudName,
    string $apiKey,
    string $apiSecret
): bool {
    $timestamp = time();
    $parametros = ['public_id' => $publicId, 'timestamp' => $timestamp];
    $urlApi = 'https://api.cloudinary.com/v1_1/' . rawurlencode($cloudName) . '/image/destroy';
    $curl = curl_init($urlApi);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_POSTFIELDS => [
            'public_id' => $publicId,
            'api_key' => $apiKey,
            'timestamp' => $timestamp,
            'signature' => firma_cloudinary_reporte($parametros, $apiSecret),
        ],
    ]);
    $respuesta = curl_exec($curl);
    $codigoHttp = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    $datos = is_string($respuesta) ? json_decode($respuesta, true) : null;
    $eliminada = $codigoHttp >= 200 && $codigoHttp < 300
        && is_array($datos)
        && in_array(($datos['result'] ?? ''), ['ok', 'not found'], true);
    if (!$eliminada) {
        error_log('No se pudo limpiar una foto huérfana de Cloudinary: ' . $publicId);
    }
    return $eliminada;
}

$documentoUsuario = isset($_SESSION['documento_usuario'])
    ? trim((string)$_SESSION['documento_usuario'])
    : '';
$usuarioAutenticado = false;
$nombreUsuario = 'Usuario';
$inicialUsuario = 'U';
$correoUsuario = '';
$telefonoUsuario = '';

if ($documentoUsuario !== '') {
    try {
        /*
         * La cabecera compartida usa la misma identidad que configuracion.php:
         * el documento de la sesión busca una cuenta en la tabla usuario.
         * Se conservan los nombres y apellidos de la persona autenticada.
         * El avatar muestra la primera letra del nombre, no una foto inventada.
         * La inicial se calcula en UTF-8 para conservar letras acentuadas.
         * El valor de sesión solo identifica la cuenta; la consulta confirma
         * que el usuario todavía exista antes de habilitar el envío del reporte.
         */
        $consultaUsuario = $conexion->prepare(
            'SELECT nombres, apellidos, correo, telefono
             FROM usuario WHERE documento_usuario = ? LIMIT 1'
        );
        $consultaUsuario->bind_param('s', $documentoUsuario);
        $consultaUsuario->execute();
        $consultaUsuario->bind_result($nombresUsuario, $apellidosUsuario, $correoUsuario, $telefonoUsuario);
        if ($consultaUsuario->fetch()) {
            $usuarioAutenticado = true;
            $nombreUsuario = trim($nombresUsuario . ' ' . $apellidosUsuario);
            if ($nombreUsuario === '') {
                $nombreUsuario = 'Usuario';
            }

            $primeraLetra = function_exists('mb_substr')
                ? mb_substr($nombreUsuario, 0, 1, 'UTF-8')
                : substr($nombreUsuario, 0, 1);
            $inicialUsuario = function_exists('mb_strtoupper')
                ? mb_strtoupper($primeraLetra, 'UTF-8')
                : strtoupper($primeraLetra);
        }
        $consultaUsuario->close();
    } catch (Throwable $error) {
        error_log('Error consultando el usuario de Crear reporte: ' . $error->getMessage());
    }
}

if (empty($_SESSION['csrf_token_reporte'])) {
    $_SESSION['csrf_token_reporte'] = bin2hex(random_bytes(32));
}
$tokenCsrf = $_SESSION['csrf_token_reporte'];
if (empty($_SESSION['csrf_analisis_mascota'])) {
    $_SESSION['csrf_analisis_mascota'] = bin2hex(random_bytes(32));
}
$tokenAnalisisMascota = (string) $_SESSION['csrf_analisis_mascota'];
$erroresReporte = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$usuarioAutenticado) {
        $erroresReporte[] = 'Debes iniciar sesión con una cuenta válida para crear un reporte.';
    }

    $tokenRecibido = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($tokenCsrf, $tokenRecibido)) {
        $erroresReporte[] = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
    }

    $tipoReporte = trim((string)($_POST['tipo_reporte'] ?? ''));
    $tituloReporte = trim((string)($_POST['titulo_reporte'] ?? ''));
    $descripcionReporte = trim((string)($_POST['descripcion_reporte'] ?? ''));
    $especieReporte = trim((string)($_POST['especie_reporte'] ?? ''));
    $razaReporte = trim((string)($_POST['raza_reporte'] ?? ''));
    $colorReporte = trim((string)($_POST['color_reporte'] ?? ''));
    $fechaReporte = trim((string)($_POST['fecha_reporte'] ?? ''));
    $estadoAnimal = trim((string)($_POST['estado_animal'] ?? ''));
    $direccionPrivadaReporte = trim((string)($_POST['direccion_reporte'] ?? ''));
    $departamentoReporte = trim((string)($_POST['departamento_reporte'] ?? ''));
    $municipioReporte = trim((string)($_POST['municipio_reporte'] ?? ''));
    $barrioReporte = trim((string)($_POST['barrio_reporte'] ?? ''));
    $nombreContacto = trim((string)($_POST['nombre_contacto'] ?? ''));
    $telefonoContacto = trim((string)($_POST['telefono_contacto'] ?? ''));
    $correoContacto = trim((string)($_POST['correo_contacto'] ?? ''));
    $medioContacto = trim((string)($_POST['medio_contacto'] ?? ''));
    $publicarContacto = isset($_POST['publicar_contacto']) && $_POST['publicar_contacto'] === '1' ? 1 : 0;

    /*
     * El texto de ubicacion guardara solo una referencia general del lugar.
     * La direccion exacta y las coordenadas se guardan en columnas privadas.
     * Las vistas de comunidad pueden seguir mostrando ubicacion sin revelar
     * domicilio o punto GPS de la persona que crea el reporte.
     */
    $ubicacionReporte = implode(', ', array_filter(
        [$departamentoReporte, $municipioReporte, $barrioReporte],
        static fn($parte) => $parte !== ''
    ));

    if (!in_array($tipoReporte, ['perdida', 'encontrada'], true)) {
        $erroresReporte[] = 'Selecciona si la mascota está perdida o fue encontrada.';
    }
    if ($tituloReporte === '' || longitud_texto_reporte($tituloReporte) > 150) {
        $erroresReporte[] = 'El título es obligatorio y no debe superar los 150 caracteres.';
    }
    if ($descripcionReporte === '' || longitud_texto_reporte($descripcionReporte) > 500) {
        $erroresReporte[] = 'La descripción es obligatoria y no debe superar los 500 caracteres.';
    }
    if (!in_array($especieReporte, ['perro', 'gato'], true)) {
        $erroresReporte[] = 'Selecciona una especie válida.';
    }
    if (longitud_texto_reporte($razaReporte) > 100) {
        $erroresReporte[] = 'La raza no debe superar los 100 caracteres.';
    }
    if (longitud_texto_reporte($colorReporte) > 50) {
        $erroresReporte[] = 'El color no debe superar los 50 caracteres.';
    }
    $fechaValida = DateTime::createFromFormat('!Y-m-d', $fechaReporte);
    if (!$fechaValida || $fechaValida->format('Y-m-d') !== $fechaReporte) {
        $erroresReporte[] = 'Selecciona una fecha válida para el reporte.';
    }
    if (!in_array($estadoAnimal, ['', 'saludable', 'herido', 'enfermo', 'desconocido'], true)) {
        $erroresReporte[] = 'Selecciona un estado del animal válido.';
    }
    if ($ubicacionReporte === '' || longitud_texto_reporte($ubicacionReporte) > 255) {
        $erroresReporte[] = 'La ubicación general no debe superar los 255 caracteres.';
    }

    // Se validan todas las imágenes antes de enviarlas al almacenamiento externo.
    /*
     * Cada dato se vuelve a validar en PHP aunque el navegador tenga required,
     * pattern o maxlength. El texto público se limita a región/barrio; la
     * dirección y las coordenadas exactas quedan en campos privados.
     */
    if ($departamentoReporte === '' || longitud_texto_reporte($departamentoReporte) > 80) {
        $erroresReporte[] = 'El departamento es obligatorio y no debe superar los 80 caracteres.';
    }
    if ($municipioReporte === '' || longitud_texto_reporte($municipioReporte) > 100) {
        $erroresReporte[] = 'El municipio es obligatorio y no debe superar los 100 caracteres.';
    }
    if (longitud_texto_reporte($barrioReporte) > 100) {
        $erroresReporte[] = 'El barrio no debe superar los 100 caracteres.';
    }
    if ($direccionPrivadaReporte === '' || longitud_texto_reporte($direccionPrivadaReporte) > 255) {
        $erroresReporte[] = 'La dirección o referencia es obligatoria y no debe superar los 255 caracteres.';
    }
    if ($nombreContacto === '' || longitud_texto_reporte($nombreContacto) > 100) {
        $erroresReporte[] = 'El nombre de contacto es obligatorio y no debe superar los 100 caracteres.';
    }
    if (!preg_match('/^[0-9+() .-]{7,20}$/', $telefonoContacto)) {
        $erroresReporte[] = 'Escribe un número de teléfono válido de entre 7 y 20 caracteres.';
    }
    if (strlen($correoContacto) > 100 || !filter_var($correoContacto, FILTER_VALIDATE_EMAIL)) {
        $erroresReporte[] = 'Escribe un correo electrónico válido de hasta 100 caracteres.';
    }
    if (!in_array($medioContacto, ['whatsapp', 'llamada', 'correo'], true)) {
        $erroresReporte[] = 'Selecciona un medio de contacto válido.';
    }

    /*
     * Solo se conservan coordenadas cuando el usuario marca la casilla de
     * compartir el punto exacto. Si está desmarcada, los valores ocultos no se
     * guardan aunque alguien intente agregarlos manualmente a la petición.
     */
    $latitudEntrada = trim((string)($_POST['latitud_reporte'] ?? ''));
    $longitudEntrada = trim((string)($_POST['longitud_reporte'] ?? ''));
    $guardarCoordenadas = isset($_POST['guardar_coordenadas']) && $_POST['guardar_coordenadas'] === '1';
    $latitudReporte = null;
    $longitudReporte = null;
    if ($guardarCoordenadas && ($latitudEntrada !== '' || $longitudEntrada !== '')) {
        if (!is_numeric($latitudEntrada) || !is_numeric($longitudEntrada)) {
            $erroresReporte[] = 'Las coordenadas seleccionadas no son válidas.';
        } else {
            $latitudReporte = (float)$latitudEntrada;
            $longitudReporte = (float)$longitudEntrada;
            if ($latitudReporte < -90 || $latitudReporte > 90 || $longitudReporte < -180 || $longitudReporte > 180) {
                $erroresReporte[] = 'Las coordenadas deben estar dentro de los rangos geográficos válidos.';
            }
        }
    }

    $archivosValidos = [];
    $mimePermitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    if (isset($_FILES['fotos_reporte']) && is_array($_FILES['fotos_reporte']['name'] ?? null)) {
        $cantidadArchivos = count($_FILES['fotos_reporte']['name']);
        $erroresCarga = $_FILES['fotos_reporte']['error'] ?? [];
        $cantidadSeleccionada = is_array($erroresCarga)
            ? count(array_filter(
                $erroresCarga,
                static fn($errorArchivo) => $errorArchivo !== UPLOAD_ERR_NO_FILE
            ))
            : 0;

        /*
         * El límite también se comprueba en el servidor porque el control del
         * navegador se puede omitir al enviar una petición manual.
         * Se cuentan solo los campos que realmente recibieron un archivo;
         * los espacios vacíos que PHP agrega al selector múltiple no cuentan.
         * Si se supera el máximo, el reporte completo se rechaza antes de mover
         * cualquier archivo o iniciar la transacción de base de datos.
         * Así se mantiene el mismo máximo que muestra la interfaz y el respaldo.
         */
        if ($cantidadSeleccionada > 5) {
            $erroresReporte[] = 'Puedes adjuntar máximo 5 imágenes por reporte.';
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        for ($i = 0; $i < $cantidadArchivos; $i++) {
            $errorArchivo = $_FILES['fotos_reporte']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($errorArchivo === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($errorArchivo !== UPLOAD_ERR_OK) {
                $erroresReporte[] = 'Una de las imágenes no se pudo cargar. Verifica el archivo e inténtalo de nuevo.';
                continue;
            }

            $rutaTemporal = (string)($_FILES['fotos_reporte']['tmp_name'][$i] ?? '');
            $tamanoArchivo = (int)($_FILES['fotos_reporte']['size'][$i] ?? 0);

            if ($tamanoArchivo <= 0 || $tamanoArchivo > 5 * 1024 * 1024) {
                $erroresReporte[] = 'Cada imagen debe pesar máximo 5 MB.';
                continue;
            }
            if ($rutaTemporal === '' || !is_uploaded_file($rutaTemporal)) {
                $erroresReporte[] = 'Se detectó un archivo de imagen no válido.';
                continue;
            }

            $mime = $finfo->file($rutaTemporal);
            $nombreOriginal = (string)($_FILES['fotos_reporte']['name'][$i] ?? '');
            $extensionOriginal = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
            $extensionValida = ($mime === 'image/jpeg' && in_array($extensionOriginal, ['jpg', 'jpeg'], true))
                || ($mime === 'image/png' && $extensionOriginal === 'png');
            if (!isset($mimePermitidos[$mime]) || !$extensionValida || @getimagesize($rutaTemporal) === false) {
                $erroresReporte[] = 'Solo se permiten imágenes JPG, JPEG o PNG válidas.';
                continue;
            }

            $archivosValidos[] = [
                'tmp_name' => $rutaTemporal,
                'extension' => $mimePermitidos[$mime],
                'mime' => $mime,
            ];
        }
    }

    /*
     * No se escriben imagenes en disco ni dentro de MySQL. Si el reporte tiene
     * fotos, primero se exige la configuracion privada de Cloudinary; sin fotos
     * la evidencia sigue siendo opcional y el resto del reporte puede guardarse.
     */
    $cloudName = trim((string)($configuracion['CLOUDINARY_CLOUD_NAME'] ?? ''));
    $cloudApiKey = trim((string)($configuracion['CLOUDINARY_API_KEY'] ?? ''));
    $cloudApiSecret = trim((string)($configuracion['CLOUDINARY_API_SECRET'] ?? ''));
    if ($archivosValidos && ($cloudName === '' || $cloudApiKey === '' || $cloudApiSecret === '')) {
        $erroresReporte[] = 'Configura CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY y CLOUDINARY_API_SECRET en .env para guardar fotos.';
    }

    if (!$erroresReporte) {
        $fotosCloudinary = [];
        $conexionIniciada = false;

        try {
            /*
             * Se suben primero todas las imagenes validadas. Si una sola carga
             * falla, no se inserta un reporte parcial; el bloque de excepcion
             * elimina las fotos que Cloudinary ya alcanzo a recibir.
             */
            foreach ($archivosValidos as $archivo) {
                $fotosCloudinary[] = subir_foto_cloudinary_reporte(
                    $archivo['tmp_name'],
                    $archivo['mime'],
                    $cloudName,
                    $cloudApiKey,
                    $cloudApiSecret
                );
            }

            $conexion->begin_transaction();
            $conexionIniciada = true;

            $fotoPrincipal = $fotosCloudinary[0]['url'] ?? null;
            $estadoAnimalBD = $estadoAnimal !== '' ? $estadoAnimal : null;
            $razaBD = $razaReporte !== '' ? $razaReporte : null;
            $colorBD = $colorReporte !== '' ? $colorReporte : null;
            $barrioBD = $barrioReporte !== '' ? $barrioReporte : null;
            $latitudBD = $latitudReporte;
            $longitudBD = $longitudReporte;

            $insertarReporte = $conexion->prepare(
                'INSERT INTO reporte
                (tipo_reporte, titulo, descripcion, especie, raza, color, fecha_reporte,
                 estado_animal, foto, ubicacion, documento_usuario, departamento, municipio,
                 barrio, direccion_privada, latitud, longitud, nombre_contacto,
                 telefono_contacto, correo_contacto, medio_contacto, publicar_contacto)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertarReporte->bind_param(
                'sssssssssssssssddssssi',
                $tipoReporte,
                $tituloReporte,
                $descripcionReporte,
                $especieReporte,
                $razaBD,
                $colorBD,
                $fechaReporte,
                $estadoAnimalBD,
                $fotoPrincipal,
                $ubicacionReporte,
                $documentoUsuario,
                $departamentoReporte,
                $municipioReporte,
                $barrioBD,
                $direccionPrivadaReporte,
                $latitudBD,
                $longitudBD,
                $nombreContacto,
                $telefonoContacto,
                $correoContacto,
                $medioContacto,
                $publicarContacto
            );
            $insertarReporte->execute();
            $idReporte = (int)$conexion->insert_id;
            $insertarReporte->close();

            if ($fotosCloudinary) {
                $insertarFoto = $conexion->prepare(
                    'INSERT INTO reporte_foto (reporte_id, ruta_foto, tipo_archivo, public_id) VALUES (?, ?, ?, ?)'
                );
                foreach ($fotosCloudinary as $foto) {
                    $rutaFoto = $foto['url'];
                    $tipoArchivo = $foto['mime'];
                    $publicIdFoto = $foto['public_id'];
                    $insertarFoto->bind_param('isss', $idReporte, $rutaFoto, $tipoArchivo, $publicIdFoto);
                    $insertarFoto->execute();
                }
                $insertarFoto->close();
            }

            $conexion->commit();
            $_SESSION['mensaje_reporte_exito'] = 'Tu reporte se registro correctamente.';
            header('Location: crear_reporte.php');
            exit;
        } catch (Throwable $error) {
            if ($conexionIniciada) {
                $conexion->rollback();
            }
            /*
             * MySQL y Cloudinary no comparten una transaccion. Por eso, si la
             * base rechaza el reporte, se destruye cada public_id de este intento
             * para evitar referencias rotas o imagenes remotas sin propietario.
             */
            foreach ($fotosCloudinary as $foto) {
                eliminar_foto_cloudinary_reporte(
                    $foto['public_id'],
                    $cloudName,
                    $cloudApiKey,
                    $cloudApiSecret
                );
            }
            error_log('Error guardando reporte en MonPet: ' . $error->getMessage());
            $erroresReporte[] = 'No fue posible completar el reporte. Verifica la migracion de la base de datos y la conexion con Cloudinary e intentalo nuevamente.';
        }
    }
}

$mensajeExito = $_SESSION['mensaje_reporte_exito'] ?? '';
unset($_SESSION['mensaje_reporte_exito']);
$tipoSeleccionado = (string)($_POST['tipo_reporte'] ?? '');
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear reporte - MonPet</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/crear_reporte.css?v=20261127-reportes">
    <link rel="stylesheet" href="../css/footer_compartido.css">
</head>

<body>
    <!--
        Esta cabecera reutiliza la estructura de configuracion.php para que
        la navegación y el perfil tengan el mismo aspecto y comportamiento.
        Las rutas se conservan desde la carpeta paginas, incluidos los destinos
        pendientes que ya forman parte de la navegación general de MonPet.
    -->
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

        <?php require __DIR__ . "/../includes/menu_horizontal.php"; ?>

        <div class="acciones-usuario">
    <?php if ($usuarioAutenticado): ?>
        <a class="perfil-usuario" href="configuracion.php"><span class="foto-usuario foto-iniciales"><?= escapar_reporte($inicialUsuario) ?></span><span class="info-usuario"><strong><?= escapar_reporte($nombreUsuario) ?></strong><small>Mi cuenta</small></span></a>
    <?php endif; ?>
</div>
    </header>


    <div class="contenedor-principal-reportes">
        <aside class="barra-lateral-reportes">
            <nav class="navegacion-lateral-reportes" aria-label="Menú de usuario">
                <a href="#tipo_reporte" class="elemento-navegacion-reportes">
                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                    <span>Tipo Reporte</span>
                </a>

                <a href="#informacion_reporte" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                    <span>Informacion del Reporte</span>
                </a>

                <a href="#ubicacion_reporte" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-star" aria-hidden="true"></i>
                    <span>Ubicacion Reporte</span>
                </a>

                <a href="#informacion_reportante" class="elemento-navegacion-reportes">
                    <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                    <span>Informacion Reportante</span>
                </a>

                <a href="#evidencias_reporte" class="elemento-navegacion-reportes" aria-current="page">
                    <i class="fa-regular fa-flag" aria-hidden="true"></i>
                    <span>Archivos Adjuntos</span>
                </a>
            </nav>

            <div class="tarjeta-ayuda-reportes">
                <div class="icono-ayuda-reportes">
                    <i class="fa-solid fa-headset" aria-hidden="true"></i>
                </div>
                <div class="informacion-ayuda-reportes">
                    <h3>¿Necesitas ayuda?</h3>
                    <p>Estamos aquí para ayudarte.</p>
                    <a class="enlace-soporte-reportes" href="no_disponible.php?seccion=contacto">
                        Contactar soporte <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </aside>

    <main class="contenido-crear-reporte">

        <!-- =====================================================
             ENCABEZADO DE LA PÁGINA
             ===================================================== -->

        <div class="ruta-navegacion-reporte">

            <a href="../index.php" class="enlace-ruta-reporte">
                <i class="fa-solid fa-house"></i>
                <span>Inicio</span>
            </a>

            <i class="fa-solid fa-chevron-right separador-ruta-reporte"></i>

            <a href="reportes_comunidad.php" class="enlace-ruta-reporte">
                Reportes
            </a>

            <i class="fa-solid fa-chevron-right separador-ruta-reporte"></i>

            <span class="ruta-actual-reporte">
                Crear reporte
            </span>

        </div>


        <section class="encabezado-crear-reporte">

            <div class="icono-encabezado-reporte">
                <i class="fa-solid fa-bullhorn"></i>
            </div>

            <div class="texto-encabezado-reporte" id="tipo_reporte">

                <h1>Crear reporte</h1>

                <p>
                    Tu reporte puede ayudar a encontrar una mascota perdida,
                    denunciar un caso de abandono <br>o alertar sobre una situación
                    de riesgo. Todos juntos hacemos una comunidad más segura.
                </p>

            </div>

        </section>

        <?php if ($mensajeExito !== ''): ?>
            <div class="mensaje-formulario mensaje-exito" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <?= escapar_reporte($mensajeExito) ?>
            </div>
        <?php endif; ?>

        <?php if ($erroresReporte): ?>
            <div class="mensaje-formulario mensaje-error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <div>
                    <strong>No se pudo enviar el reporte:</strong>
                    <ul>
                        <?php foreach ($erroresReporte as $errorReporte): ?>
                            <li><?= escapar_reporte($errorReporte) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$usuarioAutenticado): ?>
            <div class="mensaje-formulario mensaje-error" role="status">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                Para registrar un reporte debes iniciar sesión con una cuenta de MonPet.
            </div>
        <?php endif; ?>

        <!--
            Este formulario separado reserva una solicitud AJAX exclusiva para analizar una imagen.
            La foto de identificación no se mezcla con las evidencias que acompañan el reporte.
            JavaScript añade la especie elegida y el consentimiento solo cuando se pulsa Analizar.
            El token CSRF mantiene la solicitud asociada a esta sesión de MonPet.
            El resultado solo se muestra como sugerencia; no sustituye la información escrita.
            La persona decide si acepta una sugerencia o continúa completando los datos manualmente.
            Si falta una clave o capacidad del proveedor, el análisis informa el motivo y el reporte sigue.
        -->
        <form id="form-analisis-mascota" method="post" enctype="multipart/form-data" hidden>
            <input type="hidden" name="csrf_token" value="<?= escapar_reporte($tokenAnalisisMascota) ?>">
        </form>

        <form class="formulario-crear-reporte" id="formulario-reporte" method="POST"
            action="crear_reporte.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= escapar_reporte($tokenCsrf) ?>">

        <!-- =====================================================
             PASO 1 - TIPO DE REPORTE
             ===================================================== -->

        <section class="seccion-reporte seccion-tipo-reporte">

            <div class="titulo-seccion-reporte">

                <span class="numero-seccion-reporte">1</span>

                <div>
                    <h2>Tipo de reporte</h2>

                    <p>
                        Selecciona el tipo de reporte que deseas realizar.
                    </p>
                </div>

            </div>


            <div class="opciones-tipo-reporte">

                <!-- Mascota perdida -->
                <label class="opcion-tipo-reporte <?= $tipoSeleccionado === 'perdida' ? 'opcion-tipo-seleccionada' : '' ?>">

                    <input type="radio" name="tipo_reporte" value="perdida" required <?= $tipoSeleccionado === 'perdida' ? 'checked' : '' ?>>

                    <span class="marca-seleccion-tipo">
                        <i class="fa-solid fa-check"></i>
                    </span>

                    <i class="fa-solid fa-paw icono-tipo-reporte"></i>

                    <strong>Mascota perdida</strong>

                    <span class="descripcion-tipo-reporte">
                        Reporta una mascota que se ha extraviado.
                    </span>

                </label>


                <!-- Mascota encontrada -->
                <label class="opcion-tipo-reporte <?= $tipoSeleccionado === 'encontrada' ? 'opcion-tipo-seleccionada' : '' ?>">

                    <input type="radio" name="tipo_reporte" value="encontrada" <?= $tipoSeleccionado === 'encontrada' ? 'checked' : '' ?>>

                    <span class="marca-seleccion-tipo">
                        <i class="fa-solid fa-check"></i>
                    </span>

                    <i class="fa-solid fa-house-chimney icono-tipo-reporte"></i>

                    <strong>Mascota encontrada</strong>

                    <span class="descripcion-tipo-reporte">
                        Informa sobre una mascota que encontraste.
                    </span>

                </label>

            </div>

        </section>


        <!-- =====================================================
             PASO 2 - INFORMACIÓN DEL REPORTE
             ===================================================== -->

        <section class="seccion-reporte seccion-informacion-reporte">

            <div class="titulo-seccion-reporte" id="informacion_reporte">

                <span class="numero-seccion-reporte">2</span>

                <div>
                    <h2>Información del reporte</h2>

                    <p>
                        Completa los datos de la mascota o la situación.
                    </p>
                </div>

            </div>


            <div class="formulario-informacion-reporte">

                <!-- Título -->
                <div class="campo-reporte campo-titulo-reporte">

                    <label for="titulo_reporte">
                        Título del reporte
                        <span>*</span>
                    </label>

                    <input type="text" id="titulo_reporte" name="titulo_reporte" maxlength="150" required
                        value="<?= valor_reporte('titulo_reporte') ?>"
                        placeholder="Ej. Perro encontrado en el parque">

                </div>


                <!-- Descripción -->
                <div class="campo-reporte campo-descripcion-reporte">

                    <label for="descripcion_reporte">
                        Descripción
                        <span>*</span>
                    </label>

                    <textarea id="descripcion_reporte" name="descripcion_reporte" maxlength="500" required
                        placeholder="Cuéntanos qué pasó, dónde lo viste, cómo es el animal, entre otros detalles..."><?= valor_reporte('descripcion_reporte') ?></textarea>

                    <small class="contador-descripcion-reporte">
                        0/500
                    </small>

                </div>


                <!-- Especie -->
                <div class="campo-reporte campo-especie-reporte">

                    <label for="especie_reporte">
                        Especie
                        <span>*</span>
                    </label>

                    <select id="especie_reporte" name="especie_reporte" required>
                        <option value="">
                            Selecciona una opción
                        </option>

                        <option value="perro" <?= (($_POST['especie_reporte'] ?? '') === 'perro') ? 'selected' : '' ?>>
                            Perro
                        </option>

                        <option value="gato" <?= (($_POST['especie_reporte'] ?? '') === 'gato') ? 'selected' : '' ?>>
                            Gato
                        </option>
                    </select>

                </div>


                <!-- Raza -->
                <div class="campo-reporte campo-raza-reporte">

                    <label for="raza_reporte">
                        Raza
                        <span class="campo-opcional-reporte">
                            (opcional)
                        </span>
                    </label>

                    <input type="text" id="raza_reporte" name="raza_reporte" maxlength="100"
                        value="<?= valor_reporte('raza_reporte') ?>"
                        placeholder="Ej. Criollo, Pastor Alemán...">

                </div>


                <div class="analisis-raza-reporte" aria-labelledby="titulo-analisis-raza">
                    <h3 id="titulo-analisis-raza"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> ¿Quieres una sugerencia de raza?</h3>
                    <label class="selector-foto-analisis" for="foto_analisis">
                        <i class="fa-regular fa-image" aria-hidden="true"></i>
                        <span>Elegir foto de análisis (JPG, PNG o WebP; máximo 10 MB)</span>
                        <input type="file" id="foto_analisis" name="foto_analisis" form="form-analisis-mascota" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                    </label>
                    <img id="vista-previa-analisis" class="vista-previa-analisis" alt="Vista previa privada de la foto para análisis" hidden>
                    <label class="consentimiento-analisis-raza" for="consentimiento-analisis-raza">
                    </label>
                    <button type="button" id="boton-analizar-raza" class="boton-analizar-raza">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Analizar foto
                    </button>
                    <p id="estado-analisis-raza" class="estado-analisis-raza" role="status" aria-live="polite"></p>
                    <div id="sugerencias-analisis-raza" class="sugerencias-analisis-raza" aria-label="Sugerencias de raza" hidden></div>
                </div>

                <!-- Color -->
                <div class="campo-reporte campo-color-reporte">

                    <label for="color_reporte">
                        Color
                        <span class="campo-opcional-reporte">
                            (opcional)
                        </span>
                    </label>

                    <input type="text" id="color_reporte" name="color_reporte" maxlength="50"
                        value="<?= valor_reporte('color_reporte') ?>" placeholder="Ej. Café, blanco, negro...">

                </div>


                <!-- Fecha -->
                <div class="campo-reporte campo-fecha-reporte">

                    <label for="fecha_reporte">
                        Fecha del reporte
                        <span>*</span>
                    </label>

                    <div class="entrada-icono-reporte">

                        <!-- <i class="fa-regular fa-calendar"></i> -->

                        <input type="date" id="fecha_reporte" name="fecha_reporte" required value="<?= valor_reporte('fecha_reporte') ?>">

                    </div>

                </div>


                <!-- Estado -->
                <div class="campo-reporte campo-estado-reporte">

                    <label for="estado_animal">
                        Estado del animal
                        <span class="campo-opcional-reporte">
                            (opcional)
                        </span>
                    </label>

                    <select id="estado_animal" name="estado_animal">

                        <option value="">
                            Selecciona una opción
                        </option>

                        <option value="saludable" <?= (($_POST['estado_animal'] ?? '') === 'saludable') ? 'selected' : '' ?>>
                            Se encuentra saludable
                        </option>

                        <option value="herido" <?= (($_POST['estado_animal'] ?? '') === 'herido') ? 'selected' : '' ?>>
                            Se encuentra herido
                        </option>

                        <option value="enfermo" <?= (($_POST['estado_animal'] ?? '') === 'enfermo') ? 'selected' : '' ?>>
                            Parece estar enfermo
                        </option>

                        <option value="desconocido" <?= (($_POST['estado_animal'] ?? '') === 'desconocido') ? 'selected' : '' ?>>
                            No se conoce
                        </option>

                    </select>

                </div>

            </div>

        </section>


        <!-- =====================================================
             PASO 3 - UBICACIÓN
             ===================================================== -->

        <section class="seccion-reporte seccion-ubicacion-reporte">

            <div class="titulo-seccion-reporte" id="ubicacion_reporte">

                <span class="numero-seccion-reporte">3</span>

                <div>
                    <h2>Ubicación</h2>

                    <p>
                        Indica el lugar donde viste la mascota o la situación.
                    </p>
                </div>

            </div>


            <div class="aviso-ubicacion-reporte">

                <i class="fa-solid fa-map-location-dot"></i>

                <span>
                    Puedes permitir que tu ubicación se detecte automáticamente
                    o marcarla en el mapa.
                </span>

            </div>


            <button type="button" class="boton-gps-reporte" id="usar_ubicacion_actual">
                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                Usar mi ubicaci&oacute;n actual
            </button>
            <p class="estado-ubicacion-reporte" id="estado-ubicacion-reporte" role="status" aria-live="polite">
                El GPS es opcional. Tambi&eacute;n puedes marcar el lugar en el mapa o escribirlo manualmente.
            </p>

            <label class="ubicacion-actual-reporte">

                <!-- Esta casilla da consentimiento explicito para guardar el punto exacto. -->
                <input type="checkbox" id="guardar_coordenadas" name="guardar_coordenadas" value="1"
                    <?= !empty($_POST['guardar_coordenadas']) ? 'checked' : '' ?>>

                <span class="cuadro-checkbox-reporte">
                    <i class="fa-solid fa-check"></i>
                </span>

                <span>
                    Guardar las coordenadas exactas en este reporte (opcional)
                </span>

                <i class="fa-solid fa-location-dot icono-ubicacion-actual"></i>

            </label>


            <div class="campos-ubicacion-reporte">
                <div class="campo-reporte">
                    <label for="departamento_reporte">Departamento <span>*</span></label>
                    <input type="text" id="departamento_reporte" name="departamento_reporte" maxlength="80" required
                        value="<?= valor_reporte('departamento_reporte') ?>" placeholder="Ej. Cundinamarca">
                </div>
                <div class="campo-reporte">
                    <label for="municipio_reporte">Municipio <span>*</span></label>
                    <input type="text" id="municipio_reporte" name="municipio_reporte" maxlength="100" required
                        value="<?= valor_reporte('municipio_reporte') ?>" placeholder="Ej. Soacha">
                </div>
                <div class="campo-reporte">
                    <label for="barrio_reporte">Barrio <span class="campo-opcional-reporte">(opcional)</span></label>
                    <input type="text" id="barrio_reporte" name="barrio_reporte" maxlength="100"
                        value="<?= valor_reporte('barrio_reporte') ?>" placeholder="Nombre del barrio">
                </div>
            </div>

            <div class="campo-reporte campo-direccion-reporte">

                <label for="direccion_reporte">
                    Dirección o referencia
                    <span>*</span>
                </label>

                <input type="text" id="direccion_reporte" name="direccion_reporte" maxlength="255" required
                    value="<?= valor_reporte('direccion_reporte') ?>"
                    placeholder="Ej. Parque principal de Soacha, carrera 7 #12-34">

            </div>


            <!-- Área destinada al mapa -->
            <input type="hidden" id="latitud_reporte" name="latitud_reporte" value="<?= valor_reporte('latitud_reporte') ?>">
            <input type="hidden" id="longitud_reporte" name="longitud_reporte" value="<?= valor_reporte('longitud_reporte') ?>">

            <div class="mapa-ubicacion-reporte">
                <div id="mapa-reporte" class="mapa-leaflet-reporte" role="application" aria-label="Mapa para seleccionar la ubicaci&oacute;n del reporte">
                    <p>El mapa se cargar&aacute; cuando haya conexi&oacute;n a internet.</p>
                </div>

                <span class="etiqueta-coordenada-reporte" id="coordenadas-mapa-reporte">Haz clic en el mapa para marcar el punto</span>

                <div class="controles-mapa-reporte">

                    <button type="button" id="acercar-mapa-reporte" aria-label="Acercar mapa">
                        +
                    </button>

                    <button type="button" id="alejar-mapa-reporte" aria-label="Alejar mapa">
                        −
                    </button>

                </div>


                <div class="marcador-mapa-reporte">
                    <i class="fa-solid fa-location-dot"></i>
                </div>


                <div class="nombre-lugar-mapa" aria-hidden="true">
                    Selecciona el punto
                </div>


                <button type="button" class="boton-seleccionar-mapa">

                    <i class="fa-solid fa-location-dot"></i>

                    Seleccionar en el mapa

                </button>

            </div>
                <p class="nota-privacidad-ubicacion-reporte">
                La direcci&oacute;n sugerida se aproxima al punto del mapa y puedes editarla. Solo se env&iacute;an coordenadas para consultar esa referencia; tambi&eacute;n puedes escribirla manualmente. Atribuci&oacute;n: &copy; OpenStreetMap contributors.
                </p>
        </section>


        <!-- =====================================================
             PASO 4 - DATOS DE CONTACTO
             ===================================================== -->

        <section class="seccion-reporte seccion-contacto-reporte">
            <div class="titulo-seccion-reporte" id="informacion_reportante">
                <span class="numero-seccion-reporte">4</span>
                <div>
                    <h2>Informaci&oacute;n de contacto</h2>
                    <p>Estos datos se usan para coordinar sobre este reporte.</p>
                </div>
            </div>

            <div class="aviso-contacto-reporte">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <span>Se precargan desde tu cuenta. Puedes editarlos para este reporte sin cambiar tu perfil.</span>
            </div>

            <div class="campos-contacto-reporte">
                <div class="campo-reporte">
                    <label for="nombre_contacto">Nombre de contacto <span>*</span></label>
                    <input type="text" id="nombre_contacto" name="nombre_contacto" maxlength="100" required autocomplete="name"
                        value="<?= valor_reporte('nombre_contacto', $nombreUsuario) ?>">
                </div>
                <div class="campo-reporte">
                    <label for="telefono_contacto">N&uacute;mero de tel&eacute;fono <span>*</span></label>
                    <input type="tel" id="telefono_contacto" name="telefono_contacto" maxlength="20" required autocomplete="tel"
                        pattern="[0-9+() -]{7,20}" value="<?= valor_reporte('telefono_contacto', (string) $telefonoUsuario) ?>"
                        placeholder="Ej. +57 300 123 4567">
                </div>
                <div class="campo-reporte">
                    <label for="correo_contacto">Correo electr&oacute;nico <span>*</span></label>
                    <input type="email" id="correo_contacto" name="correo_contacto" maxlength="100" required autocomplete="email"
                        value="<?= valor_reporte('correo_contacto', (string) $correoUsuario) ?>">
                </div>
                <div class="campo-reporte">
                    <label for="medio_contacto">Medio de contacto preferido <span>*</span></label>
                    <select id="medio_contacto" name="medio_contacto" required>
                        <option value="">Selecciona una opci&oacute;n</option>
                        <option value="whatsapp" <?= (($_POST['medio_contacto'] ?? '') === 'whatsapp') ? 'selected' : '' ?>>WhatsApp</option>
                        <option value="llamada" <?= (($_POST['medio_contacto'] ?? '') === 'llamada') ? 'selected' : '' ?>>Llamada</option>
                        <option value="correo" <?= (($_POST['medio_contacto'] ?? '') === 'correo') ? 'selected' : '' ?>>Correo electr&oacute;nico</option>
                    </select>
                </div>
            </div>

            <label class="consentimiento-contacto-reporte" for="publicar_contacto">
                <input type="checkbox" id="publicar_contacto" name="publicar_contacto" value="1"
                    <?= !empty($_POST['publicar_contacto']) ? 'checked' : '' ?>>
                <span>Autorizo enviar esta foto al proveedor externo seleccionado para recibir sugerencias de raza y que MonPet intente solicitar su eliminación al terminar, sujeto a las reglas de retención del proveedor.</span>
            </label>
        </section>

        <!-- =====================================================
             PASO 5 - FOTOS Y EVIDENCIAS
             ===================================================== -->

        <section class="seccion-reporte seccion-evidencias-reporte">

            <div class="titulo-seccion-reporte" id="evidencias_reporte">

                <span class="numero-seccion-reporte">5</span>

                <div>
                    <h2>Fotos y evidencias</h2>

                    <p>
                        Sube imágenes que ayuden a identificar o ubicar
                        la mascota o la situación.
                    </p>
                </div>

            </div>


            <div class="zona-evidencias-reporte">

                <!-- Botón para subir -->
                <label for="fotos_reporte" class="zona-subir-evidencias">

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                    <span>
                        Arrastra tus archivos aquí o haz clic para seleccionar
                    </span>

                    <small>
                        JPG, PNG (máx. 5 MB por imagen)
                    </small>

                    <input type="file" id="fotos_reporte" name="fotos_reporte[]" accept="image/jpeg,image/png,.jpg,.jpeg,.png" multiple aria-label="Seleccionar fotos del reporte">

                </label>


                <!--
                    Este panel conserva el tamaño y la apariencia del estado vacío.
                    crear_reporte.js actualiza su contenido con las fotos elegidas
                    y anuncia el número seleccionado a tecnologías de asistencia.
                -->
                <div class="estado-sin-evidencias" id="vista-previa-fotos" aria-live="polite">
                    <i class="fa-regular fa-images" aria-hidden="true"></i>
                    <span>Las imágenes seleccionadas aparecerán aquí.</span>
                </div>

                <!-- El mismo selector permite elegir varias imágenes en una sola selección. -->
                <label for="fotos_reporte" class="boton-agregar-evidencia">
                    <span class="circulo-agregar-evidencia">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    </span>
                    <span>Agregar imágenes</span>
                </label>
            </div>


            <small class="estado-archivos-reporte" id="estado-archivos-reporte" role="status" aria-live="polite"></small>

            <div class="aviso-revision-reporte">

                <i class="fa-solid fa-shield-dog"></i>

                <span>
                    Tu reporte será revisado por nuestro equipo y, si es
                    necesario, se compartirá con las autoridades correspondientes
                    o refugios cercanos.
                </span>

            </div>


            <!-- =================================================
                 BOTONES FINALES
                 ================================================= -->

            <div class="acciones-reporte">

                <a href="reportes_comunidad.php" class="boton-cancelar-reporte">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    Cancelar
                </a>


                <button type="submit" class="boton-enviar-reporte" <?= !$usuarioAutenticado ? 'disabled' : '' ?>>

                    <i class="fa-solid fa-paper-plane"></i>

                    Enviar reporte

                </button>

            </div>

        </section>
        </form>

    </main>
    </div>

    <!--
        El pie de página usa los mismos bloques, enlaces y comportamiento
        responsive de configuracion.php; las rutas son relativas a paginas.
    -->
    <?php require __DIR__ . "/../includes/footer_monpet.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous" defer></script>
    <script src="../js/crear_reporte.js?v=20261127-reportes" defer></script>
    <script src="../js/crear_reporte_analisis.js?v=20261127-reportes" defer></script>

</body>

</html>
