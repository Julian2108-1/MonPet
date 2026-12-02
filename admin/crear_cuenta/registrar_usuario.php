<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../db/conexion.php';

function monpetRegistroVolver(string $mensaje): never
{
    $_SESSION['flash_registro'] = $mensaje;
    header('Location: ../../paginas/registrarse.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../paginas/registrarse.php', true, 303);
    exit;
}

$tokenSesion = (string) ($_SESSION['csrf_registro'] ?? '');
$tokenRecibido = $_POST['csrf_token'] ?? '';
if ($tokenSesion === '' || !is_string($tokenRecibido) || !hash_equals($tokenSesion, $tokenRecibido)) {
    monpetRegistroVolver('La sesión del formulario venció. Recarga la página y vuelve a intentarlo.');
}

$campos = ['nombre', 'apellido', 'documento', 'fecha_nacimiento', 'genero', 'correo', 'telefono', 'direccion', 'ciudad'];
$datos = [];
foreach ($campos as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        monpetRegistroVolver('Revisa los datos del formulario e inténtalo de nuevo.');
    }
    $datos[$campo] = trim($valor);
}
$tipoDocumento = filter_var($_POST['tipo_documento'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$contrasena = $_POST['contrasena'] ?? null;
$confirmarContrasena = $_POST['confirmar_contrasena'] ?? null;

$limites = ['nombre' => 100, 'apellido' => 100, 'documento' => 20, 'correo' => 150, 'telefono' => 20, 'direccion' => 150, 'ciudad' => 100];
foreach ($limites as $campo => $limite) {
    $longitud = function_exists('mb_strlen') ? mb_strlen($datos[$campo], 'UTF-8') : strlen($datos[$campo]);
    if ($datos[$campo] === '' || $longitud > $limite) {
        monpetRegistroVolver('Completa todos los datos y verifica que no excedan el largo permitido.');
    }
}

$datos['correo'] = strtolower($datos['correo']);
if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
    monpetRegistroVolver('Ingresa un correo electrónico válido.');
}
if (!preg_match('/^[\p{L}\p{N} .-]{3,20}$/u', $datos['documento'])) {
    monpetRegistroVolver('El número de documento contiene caracteres no permitidos.');
}
if (!preg_match('/^[0-9+() .-]{7,20}$/', $datos['telefono'])) {
    monpetRegistroVolver('Ingresa un número de teléfono válido.');
}
if (!in_array($datos['genero'], ['Masculino', 'Femenino', 'Otro'], true)) {
    monpetRegistroVolver('Selecciona una opción válida para el género.');
}
$fechaNacimiento = DateTimeImmutable::createFromFormat('!Y-m-d', $datos['fecha_nacimiento']);
$erroresFecha = DateTimeImmutable::getLastErrors();
if (!$fechaNacimiento || ($erroresFecha !== false && ($erroresFecha['warning_count'] || $erroresFecha['error_count'])) || $fechaNacimiento->format('Y-m-d') !== $datos['fecha_nacimiento'] || $fechaNacimiento > new DateTimeImmutable('today')) {
    monpetRegistroVolver('Selecciona una fecha de nacimiento válida.');
}
if (!is_string($contrasena) || strlen($contrasena) < 8 || strlen($contrasena) > 255 || !is_string($confirmarContrasena) || !hash_equals($contrasena, $confirmarContrasena)) {
    monpetRegistroVolver('La contraseña debe tener al menos 8 caracteres y coincidir con su confirmación.');
}
if ($tipoDocumento === false) {
    monpetRegistroVolver('Selecciona un tipo de documento válido.');
}

try {
    $tipoValido = $conexion->prepare('SELECT tipo_documento_id FROM tipo_documento WHERE tipo_documento_id = ? LIMIT 1');
    $tipoValido->bind_param('i', $tipoDocumento);
    $tipoValido->execute();
    $tipoValido->store_result();
    $existeTipo = $tipoValido->num_rows === 1;
    $tipoValido->close();
    if (!$existeTipo) {
        monpetRegistroVolver('Selecciona un tipo de documento disponible.');
    }

    $duplicado = $conexion->prepare('SELECT documento_usuario FROM usuario WHERE documento_usuario = ? OR correo = ? LIMIT 1');
    $duplicado->bind_param('ss', $datos['documento'], $datos['correo']);
    $duplicado->execute();
    $duplicado->store_result();
    $yaRegistrado = $duplicado->num_rows > 0;
    $duplicado->close();
    if ($yaRegistrado) {
        monpetRegistroVolver('El documento o el correo ya se encuentran registrados.');
    }

    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('No fue posible proteger la contraseña.');
    }
    $rol = 4;
    $estado = 1;
    $insertar = $conexion->prepare('INSERT INTO usuario (nombres, apellidos, tipo_documento_id, documento_usuario, fecha_nacimiento, genero, correo, telefono, direccion, ciudad, contrasena_hash, rol_id, estado_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insertar->bind_param('ssissssssssii', $datos['nombre'], $datos['apellido'], $tipoDocumento, $datos['documento'], $datos['fecha_nacimiento'], $datos['genero'], $datos['correo'], $datos['telefono'], $datos['direccion'], $datos['ciudad'], $hash, $rol, $estado);
    $insertar->execute();
    $insertar->close();

    unset($_SESSION['csrf_registro']);
    $_SESSION['flash_inicio_sesion'] = 'La cuenta se creó correctamente. Ya puedes iniciar sesión.';
    header('Location: ../../paginas/iniciar_sesion.php', true, 303);
    exit;
} catch (Throwable $error) {
    error_log('MonPet registro: ' . $error->getMessage());
    monpetRegistroVolver('No se pudo completar el registro. Verifica tus datos e inténtalo nuevamente.');
}
