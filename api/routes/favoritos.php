<?php
declare(strict_types=1);

/*
 * Esta ruta guarda el estado de me gusta de mascotas en la cuenta autenticada.
 * El documento del usuario se lee exclusivamente de la sesión PHP.
 * Cada cambio recibe el identificador de la mascota y el estado deseado.
 * Las consultas preparadas comprueban primero que la mascota exista.
 * INSERT IGNORE y la clave compuesta evitan favoritos duplicados por usuario.
 * El GET devuelve el conteo real y si la sesión actual ya marcó la mascota.
 * El token CSRF protege cambios iniciados desde el navegador.
 * Las respuestas JSON no contienen información personal de otros usuarios.
 */
function manejarRutaFavoritos(string $metodo, string $ruta, mysqli $conexion): bool
{
    if (!in_array($ruta, ['/favoritos/mascotas', '/favoritos'], true)) {
        return false;
    }

    $documento = trim((string) ($_SESSION['documento_usuario'] ?? ''));
    $escritura = $metodo === 'POST';
    if ($escritura && $documento === '') {
        responderJSON(401, ['success' => false, 'mensaje' => 'Inicia sesión para guardar tus favoritos.']);
        return true;
    }

    if (!in_array($metodo, ['GET', 'POST'], true)) {
        responderJSON(405, ['success' => false, 'mensaje' => 'Método HTTP no permitido.']);
        return true;
    }

    $datos = $_POST;
    if ($metodo === 'POST') {
        $json = json_decode((string) file_get_contents('php://input'), true);
        if (is_array($json)) {
            $datos = $json;
        }
        $tokenSesion = (string) ($_SESSION['csrf_token_favoritos'] ?? '');
        $tokenEnviado = (string) ($datos['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenEnviado)) {
            responderJSON(403, ['success' => false, 'mensaje' => 'La sesión venció. Recarga la página e inténtalo de nuevo.']);
            return true;
        }
    }

    $mascotaId = filter_var($datos['mascota_id'] ?? $_GET['mascota_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$mascotaId || $mascotaId < 1) {
        responderJSON(400, ['success' => false, 'mensaje' => 'La mascota indicada no es válida.']);
        return true;
    }

    try {
        $existe = $conexion->prepare('SELECT mascota_id FROM mascota WHERE mascota_id = ? LIMIT 1');
        $existe->bind_param('i', $mascotaId);
        $existe->execute();
        $existe->store_result();
        $mascotaExiste = $existe->num_rows === 1;
        $existe->close();
        if (!$mascotaExiste) {
            responderJSON(404, ['success' => false, 'mensaje' => 'La mascota ya no está disponible.']);
            return true;
        }

        if ($escritura) {
            $marcado = filter_var($datos['marcado'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($marcado === null) {
                responderJSON(400, ['success' => false, 'mensaje' => 'Indica si deseas agregar o quitar el me gusta.']);
                return true;
            }
            if ($marcado) {
                $guardar = $conexion->prepare('INSERT IGNORE INTO mascota_favorito (documento_usuario, mascota_id) VALUES (?, ?)');
                $guardar->bind_param('si', $documento, $mascotaId);
                $guardar->execute();
                $guardar->close();
            } else {
                $quitar = $conexion->prepare('DELETE FROM mascota_favorito WHERE documento_usuario = ? AND mascota_id = ?');
                $quitar->bind_param('si', $documento, $mascotaId);
                $quitar->execute();
                $quitar->close();
            }
        }

        $conteo = $conexion->prepare('SELECT COUNT(*) FROM mascota_favorito WHERE mascota_id = ?');
        $conteo->bind_param('i', $mascotaId);
        $conteo->execute();
        $conteo->bind_result($cantidad);
        $conteo->fetch();
        $conteo->close();
        $meGusta = false;
        if ($documento !== '') {
            $estado = $conexion->prepare('SELECT 1 FROM mascota_favorito WHERE documento_usuario = ? AND mascota_id = ? LIMIT 1');
            $estado->bind_param('si', $documento, $mascotaId);
            $estado->execute();
            $estado->store_result();
            $meGusta = $estado->num_rows === 1;
            $estado->close();
        }
        responderJSON(200, ['success' => true, 'marcado' => $meGusta, 'cantidad' => (int) $cantidad]);
    } catch (Throwable $error) {
        error_log('MonPet favoritos: ' . $error->getMessage());
        responderJSON(500, ['success' => false, 'mensaje' => 'No se pudo actualizar el me gusta. Inténtalo más tarde.']);
    }
    return true;
}
