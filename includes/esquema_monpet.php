<?php
declare(strict_types=1);

/*
 * Lee las columnas que existen realmente en las tablas usadas por estas vistas.
 * La lista blanca evita que el nombre de tabla llegue desde una petición externa.
 * Sirve para distinguir extensiones nuevas de los campos base del respaldo.
 * Una columna opcional ausente se representa como NULL y no derriba toda la consulta.
 * Los errores de introspección se guardan en el log para diagnóstico del servidor.
 * La interfaz puede seguir mostrando los datos base mientras se aplica una migración.
 * Este helper no crea ni modifica tablas y no sustituye la migración correspondiente.
 */
function monpetListarColumnas(mysqli $conexion, string $tabla): array
{
    static $tablasPermitidas = ['usuario', 'solicitud_adopcion', 'solicitud_archivo'];
    static $cacheColumnas = [];

    if (!in_array($tabla, $tablasPermitidas, true)) {
        return [];
    }

    if (array_key_exists($tabla, $cacheColumnas)) {
        return $cacheColumnas[$tabla];
    }

    try {
        $resultado = $conexion->query('SHOW COLUMNS FROM `' . $tabla . '`');
        $columnas = [];
        while ($fila = $resultado->fetch_assoc()) {
            $columnas[] = (string) $fila['Field'];
        }
        $resultado->free();
        return $cacheColumnas[$tabla] = $columnas;
    } catch (Throwable $error) {
        error_log('MonPet esquema: no se pudieron leer columnas de ' . $tabla . ': ' . $error->getMessage());
        return $cacheColumnas[$tabla] = [];
    }
}
