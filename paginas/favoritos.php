
<?php
/*
 * La página lista los me gusta asociados a la cuenta autenticada en MySQL.
 * Cada fila relaciona mascota_favorito con sus datos reales de mascota y refugio.
 * El estado se consulta junto al agregado de conteos para conservar sincronía.
 * El botón de quitar usa la misma ruta con sesión y token CSRF que las otras fichas.
 * Los archivos de foto se verifican antes de mostrarlos como imágenes locales.
 * Una cuenta sin favoritos obtiene un estado vacío explícito, sin tarjetas de muestra.
 * Un visitante recibe acceso a inicio de sesión y registro para guardar sus gustos.
 */
if (session_status() !== PHP_SESSION_ACTIVE)
    session_start();
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/favoritos_mascotas.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';
$documentoUsuarioFavoritos = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$escaparFavoritos = static fn($valor): string => htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$misFavoritos = [];
$conteosFavoritos = monpetCargarEstadosMascotas($conexion, $documentoUsuarioFavoritos);
if ($documentoUsuarioFavoritos !== '') {
    $consultaFavoritos = $conexion->prepare('SELECT m.mascota_id, m.nombre, m.descripcion, m.foto, m.estado, m.tamano, m.fecha_nacimiento, r.nombre, e.nombre, ref.ciudad FROM mascota_favorito f INNER JOIN mascota m ON m.mascota_id = f.mascota_id LEFT JOIN raza r ON r.raza_id = m.raza_id LEFT JOIN especie e ON e.id_especie = r.id_especie LEFT JOIN refugio ref ON ref.nit = m.nit WHERE f.documento_usuario = ? ORDER BY f.fecha_me_gusta DESC, m.mascota_id DESC');
    $consultaFavoritos->bind_param('s', $documentoUsuarioFavoritos);
    $consultaFavoritos->execute();
    $consultaFavoritos->bind_result($idFavorito, $nombreFavorito, $descripcionFavorito, $fotoFavorito, $estadoFavorito, $tamanoFavorito, $nacimientoFavorito, $razaFavorito, $especieFavorito, $ciudadFavorito);
    while ($consultaFavoritos->fetch()) {
        $misFavoritos[] = ['id' => (int) $idFavorito, 'nombre' => $nombreFavorito, 'descripcion' => $descripcionFavorito, 'foto' => $fotoFavorito, 'estado' => $estadoFavorito, 'tamano' => $tamanoFavorito, 'nacimiento' => $nacimientoFavorito, 'raza' => $razaFavorito, 'especie' => $especieFavorito, 'ciudad' => $ciudadFavorito];
    }
    $consultaFavoritos->close();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-favoritos" content="<?= $escaparFavoritos($_SESSION['csrf_token_favoritos'] ?? '') ?>">
    <title>Mis favoritos | MonPet</title>
    <link rel="stylesheet" href="../css/estilo_informacion_mascota.css">
    <link rel="stylesheet" href="../css/favoritos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css"
        crossorigin="anonymous" referrerpolicy="no-referrer">
</head>

<body>
    <header class="barra-superior">
        <div class="contenedor-barra"><a href="../index.php" class="contenedor-logo">
                <div class="icono-logo"><i class="fa-solid fa-paw"></i></div>
                <div class="texto-logo">
                    <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                    <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart"></i></p>
                </div>
            </a><?php require __DIR__ . '/../includes/menu_horizontal.php'; ?></div>
    </header>
    <main class="contenedor pagina-favoritos">
        <section class="encabezado-pagina">
            <nav class="migas-pan" aria-label="Migas de pan"><a href="../index.php"><i class="fa-solid fa-house"></i>
                    Inicio</a><i class="fa-solid fa-chevron-right separador-miga"></i><span>Mis favoritos</span></nav>
        </section>
        <section class="recomendados">
            <div class="encabezado-recomendados">
                <div class="huella">
                    <div class="icono"><i class="fa-solid fa-heart"></i></div>
                    <h1>Mis mascotas favoritas</h1>
                </div>
            </div>
            <?php if ($documentoUsuarioFavoritos === ''): ?>
                <p class="estado-favoritos" role="status">Inicia sesión para consultar y guardar mascotas favoritas.</p>
                <a class="boton-morado" href="iniciar_sesion.php">Iniciar sesión</a>
                <a class="boton-borde" href="registrarse.php">Registrarse</a>
            <?php elseif (!$misFavoritos): ?>
                <p class="estado-favoritos" id="lista-favoritos-vacia" role="status">Todavía no has guardado mascotas
                    favoritas.</p>
                <a class="boton-morado" href="../index.php#mascotas">Ver mascotas disponibles</a>
            <?php else: ?>
                <p class="estado-favoritos" id="lista-favoritos-vacia" role="status" hidden>No tienes mascotas favoritas.
                </p>
                <div class="rejilla-tarjetas tarjetas-favoritos">
                    <?php foreach ($misFavoritos as $favorito): ?>
                        <?php $conteo = $conteosFavoritos[$favorito['id']] ?? ['marcado' => true, 'cantidad' => 1];
                        $foto = monpetUrlFotoMascota((string) ($favorito['foto'] ?? ''), '../'); ?>
                        <article class="tarjeta" data-tarjeta-mascota>
                            <div class="foto-tarjeta"><a
                                    href="informacion_mascota.php?id=<?= $favorito['id'] ?>"><?php if ($foto): ?><img
                                            src="<?= $escaparFavoritos($foto) ?>"
                                            alt="<?= $escaparFavoritos($favorito['nombre']) ?>"><?php else: ?><span
                                            class="foto-mascota-vacia" aria-label="Mascota sin fotografía"><i
                                                class="fa-solid fa-paw"></i></span><?php endif; ?></a>
                                <button class="boton-favorito-sm" type="button" data-favorito-mascota data-quitar-tarjeta="1"
                                    data-mascota-id="<?= $favorito['id'] ?>" data-marcado="1"
                                    data-cantidad="<?= (int) $conteo['cantidad'] ?>" data-autenticado="1" aria-pressed="true"
                                    aria-label="Quitar <?= $escaparFavoritos($favorito['nombre']) ?> de favoritos"><i
                                        class="fa-solid fa-heart" aria-hidden="true"></i><span
                                        data-conteo-favorito><?= (int) $conteo['cantidad'] ?></span></button>
                            </div>
                            <div class="info-tarjeta">
                                <span><?= $escaparFavoritos($favorito['especie'] ?: 'Especie no registrada') ?></span>
                                <h2><a
                                        href="informacion_mascota.php?id=<?= $favorito['id'] ?>"><?= $escaparFavoritos($favorito['nombre']) ?></a>
                                </h2>
                                <p><?= $escaparFavoritos($favorito['raza'] ?: 'Raza no registrada') ?> ·
                                    <?= $escaparFavoritos(monpetEdadMascota($favorito['nacimiento'])) ?></p>
                                <p><?= $escaparFavoritos($favorito['ciudad'] ?: 'Ubicación no registrada') ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <script src="../js/favoritos_mascotas.js"></script>
</body>

</html>