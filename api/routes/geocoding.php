<?php
declare(strict_types=1);

/*
 * Convierte un punto WGS84 en una dirección con una sola petición inversa.
 * Solo recibe latitud y longitud, nunca nombre, correo, teléfono u otro dato personal.
 * El servidor identifica MonPet, conserva los resultados públicos en caché y aplica cola global.
 * El bloqueo compartido limita las peticiones a Nominatim a una por segundo como máximo.
 * Las coordenadas y la respuesta JSON se validan antes de devolverlos a la interfaz.
 * Si no existe dirección cercana, el formulario conserva su campo manual editable.
 * Se usa el endpoint reverse, no búsqueda predictiva ni autocompletado de texto.
 */
function manejarRutaGeocodificacion(string $metodo, string $ruta): bool
{
    if ($ruta !== '/geocoding/reverse') return false;
    if ($metodo !== 'GET') {
        responderJSON(405, ['success' => false, 'mensaje' => 'Método no permitido para geocodificación.']);
    }

    $latitud = filter_var($_GET['lat'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitud = filter_var($_GET['lon'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($latitud === false || $longitud === false || !is_finite((float) $latitud) || !is_finite((float) $longitud) || $latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
        responderJSON(400, ['success' => false, 'mensaje' => 'Las coordenadas del punto no son válidas.']);
    }

    $latitud = round((float) $latitud, 6);
    $longitud = round((float) $longitud, 6);
    $directorioCache = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'monpet-geocoding-cache';
    if (!is_dir($directorioCache) && !@mkdir($directorioCache, 0700, true) && !is_dir($directorioCache)) {
        responderJSON(503, ['success' => false, 'mensaje' => 'La geocodificación no está disponible; escribe la dirección manualmente.']);
    }
    $claveCache = hash('sha256', number_format($latitud, 6, '.', '') . '|' . number_format($longitud, 6, '.', ''));
    $archivoCache = $directorioCache . DIRECTORY_SEPARATOR . $claveCache . '.json';
    if (is_file($archivoCache) && time() - (int) filemtime($archivoCache) < 2592000) {
        $cache = json_decode((string) file_get_contents($archivoCache), true);
        if (is_array($cache) && !empty($cache['display_name'])) {
            responderJSON(200, ['success' => true, 'direccion' => $cache['display_name'], 'direccion_partes' => $cache['address'] ?? [], 'atribucion' => '© OpenStreetMap contributors']);
        }
    }

    $candado = @fopen($directorioCache . DIRECTORY_SEPARATOR . 'nominatim-rate.lock', 'c+');
    if ($candado === false || !flock($candado, LOCK_EX)) {
        if (is_resource($candado)) fclose($candado);
        responderJSON(503, ['success' => false, 'mensaje' => 'No se pudo consultar la dirección; puedes escribirla manualmente.']);
    }

    try {
        rewind($candado);
        $ultimaPeticion = (float) trim((string) stream_get_contents($candado));
        $esperaMicrosegundos = (int) max(0, (1.1 - (microtime(true) - $ultimaPeticion)) * 1000000);
        if ($esperaMicrosegundos > 0) usleep($esperaMicrosegundos);
        ftruncate($candado, 0);
        rewind($candado);
        fwrite($candado, sprintf('%.6f', microtime(true)));
        fflush($candado);

        $url = 'https://nominatim.openstreetmap.org/reverse?' . http_build_query([
            'format' => 'jsonv2', 'lat' => number_format($latitud, 6, '.', ''), 'lon' => number_format($longitud, 6, '.', ''),
            'zoom' => 18, 'addressdetails' => 1, 'accept-language' => 'es'
        ]);
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'MonPet/1.0 (reverse geocoding for community animal reports)',
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);
        $contenido = curl_exec($curl);
        $estadoHttp = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $errorCurl = curl_error($curl);
        curl_close($curl);
        if (!is_string($contenido) || $estadoHttp < 200 || $estadoHttp >= 300) {
            error_log('MonPet geocoding: fallo HTTP ' . $estadoHttp . ' ' . $errorCurl);
            responderJSON(502, ['success' => false, 'mensaje' => 'No se pudo obtener una dirección para este punto. Escríbela manualmente.']);
        }
        $resultado = json_decode($contenido, true);
        if (!is_array($resultado) || empty($resultado['display_name'])) {
            responderJSON(404, ['success' => false, 'mensaje' => 'No se encontró una dirección cercana. Puedes escribirla manualmente.']);
        }
        @file_put_contents($archivoCache, json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
        responderJSON(200, ['success' => true, 'direccion' => (string) $resultado['display_name'], 'direccion_partes' => is_array($resultado['address'] ?? null) ? $resultado['address'] : [], 'atribucion' => '© OpenStreetMap contributors']);
    } finally {
        flock($candado, LOCK_UN);
        fclose($candado);
    }
}
