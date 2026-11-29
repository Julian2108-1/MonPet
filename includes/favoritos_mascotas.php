<?php
declare(strict_types=1);

/*
 * Prepara un único mapa de estados para representar los me gusta de mascotas.
 * Recibe la conexión MySQLi y el documento que la sesión ya autenticó.
 * Agrupa cantidades y estado personal en una consulta para evitar N+1 consultas.
 * No recibe identificadores de usuario desde formularios ni desde JavaScript.
 * Las claves de salida son los IDs reales de mascota usados por todas las vistas.
 * Un fallo se registra en el log y deja el mapa vacío sin inventar conteos.
 * Cada botón puede reutilizar el mismo mapa en portada, detalle y favoritos.
 */
function monpetCargarEstadosMascotas(mysqli $conexion, string $documentoUsuario): array
{
    try {
        $sql = 'SELECT m.mascota_id,
                       COUNT(mf.mascota_id) AS cantidad,
                       COALESCE(SUM(CASE WHEN mf.documento_usuario = ? THEN 1 ELSE 0 END), 0) AS marcado
                FROM mascota AS m
                LEFT JOIN mascota_favorito AS mf ON mf.mascota_id = m.mascota_id
                GROUP BY m.mascota_id';
        $consulta = $conexion->prepare($sql);
        $consulta->bind_param('s', $documentoUsuario);
        $consulta->execute();
        $consulta->bind_result($mascotaId, $cantidad, $marcado);
        $estados = [];
        while ($consulta->fetch()) {
            $estados[(int) $mascotaId] = [
                'cantidad' => (int) $cantidad,
                'marcado' => (int) $marcado > 0,
            ];
        }
        $consulta->close();
        return $estados;
    } catch (Throwable $error) {
        error_log('MonPet favoritos: no se pudo cargar el estado de mascotas: ' . $error->getMessage());
        return [];
    }
}

if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['csrf_token_favoritos'])) {
    $_SESSION['csrf_token_favoritos'] = bin2hex(random_bytes(32));
}
