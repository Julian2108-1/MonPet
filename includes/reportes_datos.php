<?php
declare(strict_types=1);

/**
 * Recupera reportes existentes para vistas públicas o para la cuenta propietaria.
 * El documento opcional se usa desde sesión, nunca desde un parámetro del visitante.
 * Los nombres de columnas corresponden al esquema activo y a migraciones 003/004.
 * Los resultados no incluyen datos de contacto; cada detalle decide si el usuario
 * habilitó su publicación antes de mostrarlos.
 */
function monpetCargarReportes(mysqli $conexion, ?string $documentoUsuario = null, int $limite = 100): array
{
    $limite = max(1, min(200, $limite));
    $sql = 'SELECT r.reporte_id, r.tipo_reporte, r.estado,
                   COALESCE(NULLIF(r.titulo, \'\'), r.tipo_reporte) AS titulo,
                   r.descripcion, COALESCE(NULLIF(r.foto, \'\'),
                       (SELECT rf.ruta_foto FROM reporte_foto rf WHERE rf.reporte_id = r.reporte_id ORDER BY rf.reporte_foto_id LIMIT 1)) AS foto,
                   r.ubicacion, r.fecha_reporte, r.fecha_creacion, r.documento_usuario, r.publicar_contacto
            FROM reporte r';
    if ($documentoUsuario !== null) {
        $sql .= ' WHERE r.documento_usuario = ?';
    }
    $sql .= ' ORDER BY r.fecha_creacion DESC, r.reporte_id DESC LIMIT ' . $limite;

    $consulta = $conexion->prepare($sql);
    if ($documentoUsuario !== null) {
        $consulta->bind_param('s', $documentoUsuario);
    }
    $consulta->execute();
    $consulta->bind_result($id, $tipo, $estado, $titulo, $descripcion, $foto, $ubicacion, $fechaReporte, $fechaCreacion, $documento, $publicarContacto);
    $reportes = [];
    while ($consulta->fetch()) {
        $reportes[] = [
            'id' => (int) $id,
            'tipo' => (string) $tipo,
            'estado' => (string) ($estado ?? ''),
            'titulo' => (string) ($titulo ?? ''),
            'descripcion' => (string) ($descripcion ?? ''),
            'foto' => (string) ($foto ?? ''),
            'ubicacion' => (string) ($ubicacion ?? ''),
            'fecha_reporte' => (string) ($fechaReporte ?? ''),
            'fecha_creacion' => (string) ($fechaCreacion ?? ''),
            'documento_usuario' => (string) ($documento ?? ''),
            'publicar_contacto' => (bool) $publicarContacto,
        ];
    }
    $consulta->close();
    return $reportes;
}
