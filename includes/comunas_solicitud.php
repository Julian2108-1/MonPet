<?php
declare(strict_types=1);

/*
 * Convierte IDs numéricos antiguos de comuna en las etiquetas del formulario de adopción.
 * Los envíos nuevos ya guardan estas etiquetas, mientras algunos registros previos guardan 1–6.
 * La conversión se limita a las seis opciones que presenta solicitud_adopcion.php.
 * Los nombres libres o los valores vacíos se conservan para no reescribir datos históricos.
 * La función no imprime HTML; la pantalla llamadora debe escapar la etiqueta al renderizarla.
 * El detalle y el listado muestran así la misma ubicación en solicitudes nuevas y antiguas.
 * Ningún ID desconocido se transforma en una comuna inventada.
 */
function monpetEtiquetaComunaSolicitud($valor): string
{
    $texto = trim((string) ($valor ?? ''));
    $etiquetas = [
        '1' => 'Comuna 1 - Compartir',
        '2' => 'Comuna 2 - Soacha Central',
        '3' => 'Comuna 3 - La Despensa',
        '4' => 'Comuna 4 - Cazucá',
        '5' => 'Comuna 5 - San Mateo',
        '6' => 'Comuna 6 - San Humberto',
    ];
    return $etiquetas[$texto] ?? $texto;
}
