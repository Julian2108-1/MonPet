<?php
/*
 * Página 404 compartida para destinos que todavía no tienen una interfaz propia.
 * El nombre de sección se valida contra una lista cerrada y nunca se usa como ruta.
 * La respuesta HTTP conserva el estado 404 aunque la pantalla permita volver al inicio.
 * El texto se escapa antes de insertarse en HTML para impedir inyección desde la URL.
 * Las páginas existentes siguen enlazadas a sus archivos reales desde los menús.
 * Este recurso evita páginas en blanco o errores PHP en enlaces a módulos pendientes.
 * La vista usa estilos locales MonPet y no crea funcionalidades simuladas.
 */
http_response_code(404);
$seccionesPendientes = [
    'refugios' => 'Refugios',
    'jornadas' => 'Jornadas',
    'nosotros' => 'Nosotros',
    'preguntas_frecuentes' => 'Preguntas frecuentes',
    'como_adoptar' => 'Cómo adoptar',
    'contacto' => 'Contáctanos',
    'terminos_condiciones' => 'Términos y condiciones',
    'politica_privacidad' => 'Política de privacidad',
    'aviso_legal' => 'Aviso legal',
    'mensajes' => 'Mensajes',
];
$seccionSolicitada = isset($_GET['seccion']) && is_string($_GET['seccion']) ? $_GET['seccion'] : '';
$nombreSeccion = $seccionesPendientes[$seccionSolicitada] ?? 'Esta página';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MonPet - Página no disponible</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../css/no_disponible.css">
</head>
<body>
    <header class="encabezado-404">
        <a href="../index.php" class="logo-404" aria-label="Volver al inicio de MonPet">
            <span><i class="fa-solid fa-paw" aria-hidden="true"></i></span><strong>MonPet</strong>
        </a>
        <?php require __DIR__ . '/../includes/menu_horizontal.php'; ?>
    </header>
    <main class="contenido-404">
        <div class="icono-404" aria-hidden="true"><i class="fa-regular fa-face-frown"></i></div>
        <p class="codigo-404">Error 404</p>
        <h1><?= htmlspecialchars($nombreSeccion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> no está disponible</h1>
        <p>Esta interfaz todavía no está publicada en MonPet.</p>
        <a class="boton-inicio-404" href="../index.php"><i class="fa-solid fa-house" aria-hidden="true"></i> Regresar al inicio</a>
    </main>
</body>
</html>
