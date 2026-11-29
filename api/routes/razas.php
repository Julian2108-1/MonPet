<?php
require_once __DIR__ . '/../services/MonPetExternalPetApi.php';

/*
 * Encapsula las respuestas del catálogo sin copiar todos los campos cambiantes del proveedor.
 * Mantiene solo los datos que la vista puede mostrar si realmente llegaron en la respuesta.
 * Las características ausentes permanecen vacías para que el frontend no invente información.
 * Las imágenes se vinculan por ID de raza usando una sola consulta agrupada por especie.
 * Las búsquedas y detalles pasan por la clave privada guardada en .env.
 * El identificador de especie se valida antes de construir cualquier ruta de API.
 * Esta ruta sirve tanto el catálogo de consejos como el detalle de una raza.
 */
function monpetRazaEspecie(): ?string
{
    $entrada = $_GET['especie'] ?? $_POST['especie'] ?? '';
    return in_array($entrada, ['perro', 'gato'], true) ? $entrada : null;
}

function monpetRazasJson(int $estado, array $respuesta): void
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

function monpetMapearRaza(array $raza, array $imagenes): array
{
    $id = (string) ($raza['id'] ?? '');
    $imagen = $raza['image']['url'] ?? $imagenes[$id] ?? '';
    $peso = $raza['weight']['metric'] ?? $raza['weight']['imperial'] ?? '';
    $altura = $raza['height']['metric'] ?? $raza['height']['imperial'] ?? '';
    return [
        'id' => $id,
        'nombre' => (string) ($raza['name'] ?? ''),
        'imagen' => is_string($imagen) ? $imagen : '',
        'descripcion' => (string) ($raza['description'] ?? ''),
        'temperamento' => (string) ($raza['temperament'] ?? ''),
        'peso' => is_string($peso) ? $peso : '',
        'altura' => is_string($altura) ? $altura : '',
        'esperanza_vida' => (string) ($raza['life_span'] ?? ''),
        'origen' => (string) ($raza['origin'] ?? ''),
        'grupo' => (string) ($raza['breed_group'] ?? ''),
        'actividad' => (string) ($raza['energy_level'] ?? $raza['exercise'] ?? ''),
        'higiene' => (string) ($raza['grooming'] ?? ''),
        'inteligencia' => (string) ($raza['intelligence'] ?? ''),
        'adaptabilidad' => (string) ($raza['adaptability'] ?? ''),
        'historia' => (string) ($raza['history'] ?? ''),
        'identificador_api' => $id,
    ];
}

function monpetRazaImagenes(string $especie): array
{
    $datos = MonPetExternalPetApi::obtenerConCache($especie, 'images/search?limit=100&has_breeds=1&include_breeds=1');
    $imagenes = [];
    foreach ($datos as $imagen) {
        if (!is_array($imagen) || !is_string($imagen['url'] ?? null)) {
            continue;
        }
        foreach (($imagen['breeds'] ?? []) as $raza) {
            $id = (string) ($raza['id'] ?? '');
            if ($id !== '' && !isset($imagenes[$id])) {
                $imagenes[$id] = $imagen['url'];
            }
        }
    }
    return $imagenes;
}

/*
 * Revisa autorización explícita, token de sesión, MIME real y tamaño antes de subir la foto.
 * La especie debe elegirla la persona porque estos dos servicios identifican especies distintas.
 * El archivo se transmite al proveedor solo después de la casilla de consentimiento del formulario.
 * El servidor crea un perfil temporal mínimo, consulta su genealogía y solicita eliminarlo al terminar.
 * Los IDs de las imágenes cargadas también se conservan solo para solicitar su eliminación.
 * El consentimiento advierte que cada proveedor aplica sus propias reglas de retención.
 * Las sugerencias regresan con sus niveles de confianza para que la persona decida si las acepta.
 * Ningún resultado se guarda en MonPet ni sustituye los campos que el usuario llenó manualmente.
 * Si la cuenta no tiene la función habilitada, la API devuelve un error visible y el reporte continúa.
 */
function monpetAnalizarRazaFotografia(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $tokenSesion = (string) ($_SESSION['csrf_analisis_mascota'] ?? '');
    $tokenRecibido = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '');
    if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
        monpetRazasJson(403, ['success' => false, 'mensaje' => 'La sesión de análisis venció. Recarga el formulario e inténtalo de nuevo.']);
        return;
    }

    if (($_POST['consentimiento_externo'] ?? '') !== '1') {
        monpetRazasJson(400, ['success' => false, 'mensaje' => 'Debes autorizar expresamente el envío temporal de la foto al servicio de análisis.']);
        return;
    }

    $especie = monpetRazaEspecie();
    if ($especie === null) {
        monpetRazasJson(400, ['success' => false, 'mensaje' => 'Selecciona perro o gato antes de analizar la foto.']);
        return;
    }
    $archivo = $_FILES['foto_analisis'] ?? null;
    if (!is_array($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($archivo['tmp_name'] ?? ''))) {
        monpetRazasJson(400, ['success' => false, 'mensaje' => 'Selecciona una foto JPG, PNG o WebP válida para analizar.']);
        return;
    }
    if ((int) $archivo['size'] < 1 || (int) $archivo['size'] > 10 * 1024 * 1024) {
        monpetRazasJson(413, ['success' => false, 'mensaje' => 'La foto de análisis debe pesar como máximo 10 MB.']);
        return;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $archivo['tmp_name']);
    $extensionesMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!is_string($mime) || !isset($extensionesMime[$mime]) || @getimagesize((string) $archivo['tmp_name']) === false) {
        monpetRazasJson(415, ['success' => false, 'mensaje' => 'El archivo no es una imagen JPG, PNG o WebP válida.']);
        return;
    }

    $idMascotaExterna = '';
    $idsImagenesExternas = [];
    $estadoRespuesta = 200;
    $cuerpoRespuesta = [];
    try {
        $archivoApi = new CURLFile((string) $archivo['tmp_name'], $mime, 'foto.' . $extensionesMime[$mime]);
        $creacion = MonPetExternalPetApi::solicitar($especie, 'pets', 'POST', [
            'name' => 'Analisis MonPet',
            'images' => $archivoApi,
        ]);
        foreach (($creacion['images'] ?? []) as $imagenExterna) {
            $idImagenExterna = is_array($imagenExterna) ? (string) ($imagenExterna['id'] ?? '') : '';
            if ($idImagenExterna !== '' && preg_match('/^[A-Za-z0-9_-]{1,80}$/', $idImagenExterna)) {
                $idsImagenesExternas[] = $idImagenExterna;
            }
        }
        $idMascotaExterna = (string) ($creacion['id'] ?? '');
        if ($idMascotaExterna === '') {
            throw new RuntimeException('El proveedor no devolvió un identificador temporal.', 502);
        }

        $genealogia = MonPetExternalPetApi::solicitar(
            $especie,
            'pets/' . rawurlencode($idMascotaExterna) . '/genealogy?lang=es',
            'POST'
        );
        $resultado = $genealogia['genealogy'] ?? [];
        $candidatas = $resultado['breed_probabilities'] ?? [];
        $ids = is_array($candidatas['ids'] ?? null) ? $candidatas['ids'] : [];
        $nombres = is_array($candidatas['labels'] ?? null) ? $candidatas['labels'] : [];
        $confianzas = is_array($candidatas['confidences'] ?? null) ? $candidatas['confidences'] : [];
        $sugerencias = [];
        foreach ($nombres as $indice => $nombre) {
            if (!is_string($nombre) || trim($nombre) === '') {
                continue;
            }
            $sugerencias[] = [
                'id' => (string) ($ids[$indice] ?? ''),
                'nombre' => $nombre,
                'confianza' => is_numeric($confianzas[$indice] ?? null) ? (float) $confianzas[$indice] : null,
            ];
        }
        if (!$sugerencias && is_array($resultado['primary_breed'] ?? null) && !empty($resultado['primary_breed']['label'])) {
            $sugerencias[] = [
                'id' => (string) ($resultado['primary_breed']['id'] ?? ''),
                'nombre' => (string) $resultado['primary_breed']['label'],
                'confianza' => is_numeric($resultado['primary_breed']['confidence'] ?? null) ? (float) $resultado['primary_breed']['confidence'] : null,
            ];
        }

        $cuerpoRespuesta = [
            'success' => true,
            'especie' => $especie,
            'sugerencias' => $sugerencias,
            'es_mestizo' => (bool) ($resultado['is_mixed_breed'] ?? false),
            'explicacion' => (string) ($resultado['mixed_breed_reasoning'] ?? ''),
            'mensaje' => $sugerencias ? 'Revisa la sugerencia y elige si quieres usarla.' : 'El análisis no encontró una raza concluyente. Puedes continuar manualmente.',
        ];
    } catch (Throwable $error) {
        $codigo = $error->getCode();
        $estado = $codigo >= 400 && $codigo <= 599 ? $codigo : 502;
        $mensaje = $estado === 503
            ? $error->getMessage()
            : ($estado === 403
                ? 'La cuenta de API no tiene habilitada la identificación para esta especie.'
                : 'No se pudo analizar la foto. Puedes completar el reporte manualmente.');
        error_log('MonPet análisis externo: ' . $error->getMessage());
        $estadoRespuesta = $estado;
        $cuerpoRespuesta = ['success' => false, 'mensaje' => $mensaje];
    } finally {
        if ($idMascotaExterna !== '') {
            try {
                MonPetExternalPetApi::solicitar($especie, 'pets/' . rawurlencode($idMascotaExterna), 'DELETE');
            } catch (Throwable $error) {
                error_log('MonPet análisis externo: no se pudo borrar el perfil temporal.');
            }
        }
        foreach (array_unique($idsImagenesExternas) as $idImagenExterna) {
            try {
                MonPetExternalPetApi::solicitar($especie, 'images/' . rawurlencode($idImagenExterna), 'DELETE');
            } catch (Throwable $error) {
                error_log('MonPet analisis externo: el proveedor no confirmo la eliminacion de una imagen.');
            }
        }
    }
    monpetRazasJson($estadoRespuesta, $cuerpoRespuesta);
}

function manejarRutaRazas(string $metodo, string $ruta): bool
{
    if ($ruta === '/razas/analizar') {
        if ($metodo !== 'POST') {
            monpetRazasJson(405, ['success' => false, 'mensaje' => 'Método no permitido.']);
        } else {
            monpetAnalizarRazaFotografia();
        }
        return true;
    }

    if ($ruta !== '/razas' && $ruta !== '/razas/detalle' && $ruta !== '/razas/capacidades') {
        return false;
    }
    if ($metodo !== 'GET') {
        monpetRazasJson(405, ['success' => false, 'mensaje' => 'Método no permitido.']);
        return true;
    }

    $especie = monpetRazaEspecie();
    if ($especie === null) {
        monpetRazasJson(400, ['success' => false, 'mensaje' => 'Indica perro o gato.']);
        return true;
    }

    try {
        if ($ruta === '/razas/capacidades') {
            $capacidades = MonPetExternalPetApi::obtenerConCache($especie, 'accounts/features', 3600);
            monpetRazasJson(200, ['success' => true, 'capacidades' => $capacidades]);
            return true;
        }

        if ($ruta === '/razas/detalle') {
            $id = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
            if ($id === '' || !preg_match('/^[A-Za-z0-9_-]{1,40}$/', $id)) {
                monpetRazasJson(400, ['success' => false, 'mensaje' => 'El identificador de raza no es válido.']);
                return true;
            }
            $detalle = MonPetExternalPetApi::obtenerConCache($especie, 'breeds/' . rawurlencode($id) . '?lang=es');
            $imagenes = [];
            $idImagen = (string) ($detalle['reference_image_id'] ?? '');
            if ($idImagen !== '' && empty($detalle['image']['url'])) {
                try {
                    $imagen = MonPetExternalPetApi::obtenerConCache($especie, 'images/' . rawurlencode($idImagen));
                    if (!empty($imagen['url'])) {
                        $detalle['image']['url'] = $imagen['url'];
                    }
                } catch (Throwable $errorImagen) {
                    error_log('MonPet API externa: imagen de detalle no disponible.');
                }
            }
            $consejos = [];
            try {
                $resultadoConsejos = MonPetExternalPetApi::obtenerConCache($especie, 'health-tips/breed/' . rawurlencode($id) . '?lang=es');
                $consejos = is_array($resultadoConsejos) ? $resultadoConsejos : [];
            } catch (Throwable $errorConsejos) {
                error_log('MonPet API externa: consejos de salud no habilitados para esta cuenta.');
            }
            $datos = monpetMapearRaza($detalle, $imagenes);
            $datos['consejos'] = $consejos;
            monpetRazasJson(200, ['success' => true, 'raza' => $datos]);
            return true;
        }

        $razas = MonPetExternalPetApi::obtenerConCache($especie, 'breeds?lang=es');
        $imagenes = [];
        try {
            $imagenes = monpetRazaImagenes($especie);
        } catch (Throwable $errorImagenes) {
            error_log('MonPet API externa: no se pudieron cargar imágenes de raza.');
        }
        $resultado = [];
        $consulta = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        foreach ($razas as $raza) {
            if (!is_array($raza) || empty($raza['id']) || empty($raza['name'])) {
                continue;
            }
            if ($consulta !== '' && stripos((string) $raza['name'], $consulta) === false) {
                continue;
            }
            $resultado[] = monpetMapearRaza($raza, $imagenes);
        }
        monpetRazasJson(200, ['success' => true, 'especie' => $especie, 'cantidad' => count($resultado), 'razas' => $resultado]);
    } catch (Throwable $error) {
        $codigo = $error->getCode();
        $estado = $codigo >= 400 && $codigo <= 599 ? $codigo : 502;
        error_log('MonPet catálogo de razas: ' . $error->getMessage());
        $mensaje = $estado === 503
            ? 'Configura la clave de esta API en .env para consultar sus razas.'
            : 'No se pudo consultar el catálogo externo. Inténtalo nuevamente más tarde.';
        $estadoRespuesta = $estado;
        $cuerpoRespuesta = ['success' => false, 'mensaje' => $mensaje];
    }
    return true;
}
