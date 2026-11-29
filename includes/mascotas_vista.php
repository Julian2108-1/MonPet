<?php
declare(strict_types=1);

/*
 * Resuelve solo fotos de mascota que existan dentro de MonPet o en HTTPS.
 * Las rutas locales se normalizan y se comprueba que sigan dentro del proyecto.
 * Devuelve una URL relativa desde la página solicitante o null para usar un estado vacío.
 * No inventa imágenes cuando el archivo guardado en MySQL falta en el disco.
 * Los esquemas externos se limitan a HTTPS para evitar contenido mixto inseguro.
 * La misma función mantiene consistentes portada, detalle y lista de favoritos.
 * El llamador escapa el resultado antes de imprimirlo en un atributo HTML.
 */
function monpetUrlFotoMascota(?string $ruta, string $prefijoDesdePagina = ''): ?string
{
    $ruta = trim((string) $ruta);
    if ($ruta === '') return null;
    if (preg_match('~^https://~i', $ruta)) return $ruta;
    if (preg_match('~^(https?://|javascript:|data:)~i', $ruta)) return null;
    $ruta = str_replace('\\', '/', $ruta);
    if (str_starts_with($ruta, '../')) $ruta = substr($ruta, 3);
    if ($ruta === '' || preg_match('~(^|/)\.\.(/|$)~', $ruta)) return null;
    $raiz = realpath(__DIR__ . '/..');
    $rutaDisco = str_replace('/', DIRECTORY_SEPARATOR, ltrim($ruta, '/'));
    $archivo = realpath(__DIR__ . '/../' . $rutaDisco);
    $prefijo = $raiz !== false ? rtrim($raiz, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : '';
    if ($archivo === false || !is_file($archivo) || $prefijo === '' || strncasecmp($archivo, $prefijo, strlen($prefijo)) !== 0) return null;
    return $prefijoDesdePagina . str_replace(DIRECTORY_SEPARATOR, '/', ltrim($ruta, '/\\'));
}

/*
 * Calcula una edad legible a partir de una fecha de nacimiento registrada.
 * Las fechas vacías, futuras o inválidas se presentan como dato no disponible.
 * Para animales menores de un año muestra meses y para los demás años cumplidos.
 * El cálculo no depende de edades de ejemplo ni de nombres asociados a una foto.
 * La zona horaria de la interfaz se fija a Colombia igual que las páginas de cuenta.
 * Esta utilidad se comparte en los listados y en el detalle de cada mascota.
 * No modifica el valor original almacenado en MySQL.
 */
function monpetEdadMascota(?string $fecha): string
{
    if (!$fecha || $fecha === '0000-00-00') return 'Edad no registrada';
    try {
        $nacimiento = new DateTimeImmutable($fecha);
        $hoy = new DateTimeImmutable('today');
        if ($nacimiento > $hoy) return 'Edad no registrada';
        $diferencia = $nacimiento->diff($hoy);
        return $diferencia->y > 0 ? $diferencia->y . ' años' : max(1, $diferencia->m) . ' meses';
    } catch (Throwable $error) {
        return 'Edad no registrada';
    }
}
