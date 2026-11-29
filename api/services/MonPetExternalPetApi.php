<?php
declare(strict_types=1);

/*
 * Esta clase concentra las conexiones servidor a servidor con TheDogAPI y TheCatAPI.
 * Lee las claves desde .env y nunca las devuelve en respuestas JSON al navegador.
 * Aplica TLS, tiempo máximo y validación de código HTTP antes de aceptar una respuesta.
 * Las consultas GET pueden reutilizar una caché local temporal para bajar la cuota.
 * Las operaciones de análisis reciben el archivo temporal solo después del consentimiento.
 * Los errores se escriben en el log del servidor sin incluir claves ni datos personales.
 * Las rutas base son fijas para impedir que el cliente construya destinos externos.
 */
final class MonPetExternalPetApi
{
    private static ?array $configuracion = null;

    /*
     * Carga una vez las variables del archivo raíz .env usando el parser que ya usa MonPet.
     * Acepta únicamente las dos claves conocidas para impedir que el cliente elija nombres.
     * No lee secretos desde parámetros GET, POST ni encabezados controlados por la interfaz.
     * Una clave vacía se interpreta como configuración pendiente y produce una respuesta clara.
     * Los valores permanecen en memoria de PHP durante la petición y no se imprimen.
     * Si .env no se puede leer, el error queda en el registro técnico del servidor.
     * Esta función permite rotar las claves sin cambiar JavaScript ni plantillas HTML.
     */
    public static function clave(string $especie): string
    {
        if (self::$configuracion === null) {
            $rutaEnv = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
            self::$configuracion = is_file($rutaEnv)
                ? parse_ini_file($rutaEnv, false, INI_SCANNER_RAW)
                : [];
            if (!is_array(self::$configuracion)) {
                self::$configuracion = [];
                error_log('MonPet API: no se pudo leer la configuración de .env.');
            }
        }

        $nombreVariable = $especie === 'perro' ? 'THEDOGAPI_KEY' : 'THECATAPI_KEY';
        return trim((string) (self::$configuracion[$nombreVariable] ?? ''));
    }

    /*
     * Envía una petición a la API correspondiente sin aceptar una URL del navegador.
     * Los archivos se transfieren como multipart y los demás datos se serializan como JSON.
     * El encabezado x-api-key se agrega exclusivamente en el servidor.
     * Se verifica el certificado TLS y se limita conexión y respuesta para no colgar PHP.
     * Cualquier respuesta HTTP no exitosa se convierte en una excepción sin filtrar secretos.
     * Las respuestas JSON inválidas se rechazan en lugar de simular resultados de raza.
     * El llamador decide cómo presentar errores de plan, cuota o disponibilidad al usuario.
     */
    public static function solicitar(string $especie, string $ruta, string $metodo = 'GET', ?array $datos = null): array
    {
        $clave = self::clave($especie);
        if ($clave === '') {
            throw new RuntimeException('La clave de la API de esta especie no está configurada.', 503);
        }

        $base = $especie === 'perro'
            ? 'https://api.thedogapi.com/v1'
            : 'https://api.thecatapi.com/v1';
        $url = $base . '/' . ltrim($ruta, '/');
        $curl = curl_init($url);
        $esMultipart = $datos !== null && self::contieneArchivo($datos);
        $encabezados = ['Accept: application/json', 'x-api-key: ' . $clave];

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($metodo),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $encabezados,
        ]);

        if ($datos !== null) {
            if ($esMultipart) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $datos);
            } else {
                $encabezados[] = 'Content-Type: application/json';
                curl_setopt($curl, CURLOPT_HTTPHEADER, $encabezados);
                curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            }
        }

        $contenido = curl_exec($curl);
        $estadoHttp = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $errorCurl = curl_error($curl);
        curl_close($curl);

        if (!is_string($contenido) || $estadoHttp < 200 || $estadoHttp >= 300) {
            error_log('MonPet API externa: fallo HTTP ' . $estadoHttp . ' ' . $errorCurl);
            throw new RuntimeException('La API externa no pudo completar la consulta.', $estadoHttp ?: 502);
        }

        /*
         * Algunos proveedores confirman una eliminación con cuerpo vacío y estado 204.
         * Esa respuesta significa que la operación terminó y no contiene JSON que decodificar.
         * Solo se acepta el cuerpo vacío para DELETE, nunca para una consulta de datos.
         * La validación previa ya comprobó que el estado HTTP pertenece a la familia 2xx.
         * Así la limpieza de un perfil o una imagen no se registra como un fallo falso.
         * Las demás respuestas continúan exigiendo JSON para mantener el contrato del proxy.
         * Esta excepción no oculta errores HTTP ni respuestas inválidas de lectura.
         */
        if ($contenido === '' && strtoupper($metodo) === 'DELETE') {
            return [];
        }

        $respuesta = json_decode($contenido, true);
        if (!is_array($respuesta)) {
            error_log('MonPet API externa: respuesta JSON no válida.');
            throw new RuntimeException('La API devolvió una respuesta que no se pudo procesar.', 502);
        }
        return $respuesta;
    }

    /*
     * Detecta CURLFile dentro del cuerpo multipart sin inspeccionar el contenido binario.
     * Ese caso conserva la frontera de privacidad porque solo se usa desde POST con consentimiento.
     * El recorrido también admite arreglos de archivos si una API llegara a pedir varias fotos.
     * No serializa CURLFile a JSON, lo cual evita convertir el temporal en texto corrupto.
     * Los formularios normales se envían como JSON y mantienen un contrato sencillo.
     * La función es interna a esta clase y no expone información del archivo al navegador.
     * Así el mismo cliente HTTP cubre catálogo, detalles, genealogía y limpieza temporal.
     */
    private static function contieneArchivo(array $datos): bool
    {
        foreach ($datos as $valor) {
            if ($valor instanceof CURLFile) {
                return true;
            }
            if (is_array($valor) && self::contieneArchivo($valor)) {
                return true;
            }
        }
        return false;
    }

    /*
     * Conserva respuestas GET durante un periodo corto en el directorio temporal del servidor.
     * La clave del archivo se calcula con especie, ruta y huella de la API, nunca con el secreto.
     * Los datos almacenados son públicos: razas, imágenes y consejos devueltos por el proveedor.
     * Un fallo al escribir caché no impide consultar la API ni cambia la respuesta funcional.
     * Los archivos quedan fuera del directorio web y no se pueden descargar directamente.
     * El TTL permite actualizar datos sin solicitar de nuevo la lista en cada visita.
     * No se cachean cargas de fotos, genealogía ni otras operaciones que cambian estado externo.
     */
    public static function obtenerConCache(string $especie, string $ruta, int $ttl = 21600): array
    {
        $claveApi = self::clave($especie);
        if ($claveApi === '') {
            throw new RuntimeException('La clave de la API de esta especie no está configurada.', 503);
        }
        $directorio = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'monpet-pet-api-cache';
        $archivoCache = $directorio . DIRECTORY_SEPARATOR . hash('sha256', $especie . '|' . $ruta . '|' . hash('sha256', $claveApi)) . '.json';

        if (is_file($archivoCache) && (time() - (int) filemtime($archivoCache)) < $ttl) {
            $cache = json_decode((string) file_get_contents($archivoCache), true);
            if (is_array($cache)) {
                return $cache;
            }
        }

        $respuesta = self::solicitar($especie, $ruta);
        if (!is_dir($directorio)) {
            @mkdir($directorio, 0700, true);
        }
        if (is_dir($directorio)) {
            @file_put_contents($archivoCache, json_encode($respuesta, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
        return $respuesta;
    }
}
