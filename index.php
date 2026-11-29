<?php
/*
 * La portada consulta mascotas con estado disponible directamente desde MySQL.
 * El catálogo relaciona cada animal con su raza, especie y refugio asociado.
 * Los estados de me gusta se cargan en lote a partir de la sesión autenticada.
 * Las fotos inexistentes usan un estado vacío, nunca una fotografía de ejemplo.
 * Los enlaces de adopción transportan el ID real de la mascota seleccionada.
 * El menú compartido conserva las mismas rutas y opciones que las páginas de cuenta.
 * Si no hay registros disponibles, la vista informa el resultado vacío sin simular tarjetas.
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/db/conexion.php';
require_once __DIR__ . '/includes/favoritos_mascotas.php';
require_once __DIR__ . '/includes/mascotas_vista.php';
date_default_timezone_set('America/Bogota');
$documentoUsuarioPortada = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$estadosFavoritosPortada = monpetCargarEstadosMascotas($conexion, $documentoUsuarioPortada);
$mascotasPortada = [];
$errorMascotasPortada = false;
/*
 * La consulta principal conserva el JOIN de raza, especie y refugio del esquema MonPet.
 * Una excepción se registra en el servidor y deja la cuadrícula con su estado de error.
 * El bloque de estadísticas se consulta aparte para que una falla no borre las mascotas.
 * Los valores nulos se imprimen como guion y no como ceros que parezcan datos reales.
 * Cada destino de ficha sigue transportando el identificador persistente de mascota.
 * El helper de favoritos devuelve un mapa vacío si aún no existe su tabla de migración.
 * Así se preservan la estructura visual y las tarjetas aun cuando falte una consulta.
 */
try {
    $consultaMascotasPortada = $conexion->prepare("SELECT m.mascota_id, m.nombre, m.descripcion, m.foto, m.estado, m.tamano, m.fecha_nacimiento, r.nombre AS raza, e.nombre AS especie, ref.ciudad FROM mascota m LEFT JOIN raza r ON r.raza_id = m.raza_id LEFT JOIN especie e ON e.id_especie = r.id_especie LEFT JOIN refugio ref ON ref.nit = m.nit WHERE LOWER(TRIM(m.estado)) = 'disponible' ORDER BY m.fecha_ingreso DESC, m.mascota_id DESC LIMIT 12");
    $consultaMascotasPortada->execute();
    $consultaMascotasPortada->bind_result($idPortada, $nombrePortada, $descripcionPortada, $fotoPortada, $estadoPortada, $tamanoPortada, $nacimientoPortada, $razaPortada, $especiePortada, $ciudadPortada);
    while ($consultaMascotasPortada->fetch()) {
        $mascotasPortada[] = ['id' => $idPortada, 'nombre' => $nombrePortada, 'descripcion' => $descripcionPortada, 'foto' => $fotoPortada, 'estado' => $estadoPortada, 'tamano' => $tamanoPortada, 'nacimiento' => $nacimientoPortada, 'raza' => $razaPortada, 'especie' => $especiePortada, 'ciudad' => $ciudadPortada];
    }
    $consultaMascotasPortada->close();
} catch (Throwable $error) {
    error_log('MonPet portada: no se pudieron consultar las mascotas disponibles: ' . $error->getMessage());
    $errorMascotasPortada = true;
}
$estadisticasPortada = ['disponibles' => null, 'solicitudes' => null, 'refugios' => null, 'voluntarios' => null];
$errorEstadisticasPortada = false;
try {
    $consultaEstadisticas = $conexion->query("SELECT (SELECT COUNT(*) FROM mascota WHERE LOWER(TRIM(estado)) = 'disponible') AS disponibles, (SELECT COUNT(*) FROM solicitud_adopcion) AS solicitudes, (SELECT COUNT(*) FROM refugio) AS refugios, (SELECT COUNT(*) FROM voluntario WHERE LOWER(TRIM(estado)) = 'activo') AS voluntarios");
    if ($filaEstadisticas = $consultaEstadisticas->fetch_assoc()) {
        $estadisticasPortada['disponibles'] = (int) $filaEstadisticas['disponibles'];
        $estadisticasPortada['solicitudes'] = (int) $filaEstadisticas['solicitudes'];
        $estadisticasPortada['refugios'] = (int) $filaEstadisticas['refugios'];
        $estadisticasPortada['voluntarios'] = (int) $filaEstadisticas['voluntarios'];
    }
    $consultaEstadisticas->free();
} catch (Throwable $error) {
    error_log('MonPet portada: no se pudieron consultar las estadísticas: ' . $error->getMessage());
    $errorEstadisticasPortada = true;
}
$especiesDisponibles = array_values(array_unique(array_filter(array_map(static fn($mascota) => trim((string) $mascota['especie']), $mascotasPortada))));
$ciudadesDisponibles = array_values(array_unique(array_filter(array_map(static fn($mascota) => trim((string) $mascota['ciudad']), $mascotasPortada))));
$tamanosDisponibles = array_values(array_unique(array_filter(array_map(static fn($mascota) => trim((string) $mascota['tamano']), $mascotasPortada))));
$escaparPortada = static fn($valor): string => htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-favoritos" content="<?= $escaparPortada($_SESSION['csrf_token_favoritos'] ?? '') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css" integrity="sha512-ApSLB1Pd3/bZN8fWB/RG9YhN/7bd9Hkf3AGaE2mPfebjrxagjuBtx2GcgdqIlJkUzwylBo61r9Xa9NmgBI0swA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="css/estilo.css?v=20261128-4">
    <link rel="stylesheet" href="css/componentes_compartidos.css?v=20261128-1">
    <link rel="stylesheet" href="css/footer_compartido.css?v=20261128-1">
    <title>Inicio - MonPet</title>
</head>
<body>
<header>
    <div class="contenedor-logo">
        <a href="index.php" aria-label="Ir al inicio de MonPet">
            <div class="icono-logo"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
            <div class="texto-logo">
                <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart" aria-hidden="true"></i></p>
            </div>
        </a>
    </div>
    <?php require __DIR__ . '/includes/menu_horizontal.php'; ?>
    <?php require __DIR__ . '/includes/acciones_usuario.php'; ?>
</header>


        <main>
        <section class="portada-principal">
            <div class="contenido-portada">
                <div class="informacion-portada">
                    <h1>
                        Juntos podemos <br>
                        cambiar <span>su historia</span>
                    </h1>
                    <p class="slogan-texto">
                        En MonPet conectamos corazones para que cada mascota <br>
                        encuentre un hogar lleno de amor y cuidado.
                    </p>
                    <div class="acciones-portada">
                        <a href="#mascotas" class="boton-adopcion">
                            <i class="fa-solid fa-paw"></i>Ver mascotas en adopción
                        </a>
                        <a href="paginas/crear_reporte.php" class="boton-reporte">
                            <i class="fa-regular fa-heart"></i>Reportar una mascota
                        </a>
                    </div>
                    <div class="personas-apoyo"><p>La disponibilidad se consulta directamente en el catálogo de MonPet.</p></div>
                </div>
                <div class="imagen-portada">
                    <img src="img/fondo_2.png" alt="Mascotas">
                </div>
            </div>
        </section>


        <section class="buscador-general">

            <form id="filtros-mascotas-portada">
              <div class="caja-busqueda">
                <input type="search" id="filtro-nombre-mascota" placeholder="Buscar por nombre o raza..." aria-label="Buscar por nombre o raza">
                <i class="fa-solid fa-magnifying-glass icono"></i>
              </div>
                <select id="filtro-especie-mascota" aria-label="Filtrar por especie">
                    <option value="">Todas las especies</option>
                    <?php foreach ($especiesDisponibles as $especieDisponible): ?><option value="<?= $escaparPortada($especieDisponible) ?>"><?= $escaparPortada($especieDisponible) ?></option><?php endforeach; ?>
                </select>

                <select id="filtro-ciudad-mascota" aria-label="Filtrar por ubicación">
                    <option value="">Todas las ubicaciones</option>
                    <?php foreach ($ciudadesDisponibles as $ciudadDisponible): ?><option value="<?= $escaparPortada($ciudadDisponible) ?>"><?= $escaparPortada($ciudadDisponible) ?></option><?php endforeach; ?>
                </select>

                <select id="filtro-tamano-mascota" aria-label="Filtrar por tamaño">
                    <option value="">Todos los tamaños</option>
                    <?php foreach ($tamanosDisponibles as $tamanoDisponible): ?><option value="<?= $escaparPortada($tamanoDisponible) ?>"><?= $escaparPortada($tamanoDisponible) ?></option><?php endforeach; ?>
                </select>
                <button type="button" id="aplicar-filtros-mascota">
                   <i class="fa-solid fa-magnifying-glass icono"></i> Buscar
                </button>
            </form>
        </section>


        <section class="panel-estadisticas">

            <article class="dato-estadistico">
              <div class="icono-estadistica">
                <i class="fa-solid fa-paw icono1"></i>
              </div>
              <div class="dato-informacion">
                <h3><?= $estadisticasPortada['disponibles'] !== null ? number_format($estadisticasPortada['disponibles']) : '—' ?></h3>
                <p>Mascotas disponibles</p>
                </div>
            </article>

            <article class="dato-estadistico">
              <div class="icono-estadistica">
                <i class="fa-solid fa-heart-circle-check icono2"></i>
              </div>
              <div class="dato-informacion">
                <h3><?= $estadisticasPortada['solicitudes'] !== null ? number_format($estadisticasPortada['solicitudes']) : '—' ?></h3>
                <p>Solicitudes registradas</p>
                </div>
            </article>

            <article class="dato-estadistico">
              <div class="icono-estadistica">
                <i class="fa-regular fa-building icono3"></i>
              </div>
              <div class="dato-informacion">
                <h3><?= $estadisticasPortada['refugios'] !== null ? number_format($estadisticasPortada['refugios']) : '—' ?></h3>
                <p>Refugios aliados</p>
                </div>
            </article>

            <article class="dato-estadistico">
              <div class="icono-estadistica">
                <i class="fa-solid fa-user-group icono4"></i>
              </div>
              <div class="dato-informacion">
                <h3><?= $estadisticasPortada['voluntarios'] !== null ? number_format($estadisticasPortada['voluntarios']) : '—' ?></h3>
                <p>Voluntarios activos</p>
                </div>
            </article>
        </section>



        <section class="seccion-adopciones">
            <div class="encabezado-adopciones">
                <h2><i class="fa-solid fa-heart"></i>Mascotas en adopción</h2>
                <a href="#mascotas">
                    Ver todas<i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>


            <div class="galeria-mascotas" id="mascotas">
    <div class="boton-anterior"><button type="button" class="boton-carrusel-anterior" aria-label="Mascotas anteriores"><i class="fa-solid fa-angle-left"></i></button></div>
    <?php if (!$mascotasPortada): ?>
        <p class="sin-mascotas-disponibles" role="<?= $errorMascotasPortada ? 'alert' : 'status' ?>">
            <?= $errorMascotasPortada
                ? 'No pudimos cargar las mascotas en este momento. Inténtalo más tarde.'
                : 'No hay mascotas disponibles registradas en este momento.' ?>
        </p>
    <?php else: ?>
        <?php foreach ($mascotasPortada as $mascotaPortada): ?>
            <?php
                $idMascotaPortada = (int) $mascotaPortada['id'];
                $estadoFavoritoPortada = $estadosFavoritosPortada[$idMascotaPortada] ?? ['marcado' => false, 'cantidad' => 0];
                $urlFotoPortada = monpetUrlFotoMascota((string) ($mascotaPortada['foto'] ?? ''), '');
            ?>
            <article class="ficha-mascota" data-mascota-id="<?= $idMascotaPortada ?>" data-mascota-url="paginas/informacion_mascota.php?id=<?= $idMascotaPortada ?>" data-tarjeta-mascota>
                <div class="foto-mascota">
                    <?php if ($urlFotoPortada): ?>
                        <img src="<?= $escaparPortada($urlFotoPortada) ?>" alt="<?= $escaparPortada($mascotaPortada['nombre']) ?>">
                    <?php else: ?>
                        <div class="foto-mascota-vacia" role="img" aria-label="Mascota sin fotografía"><i class="fa-solid fa-paw"></i></div>
                    <?php endif; ?>
                    <button class="favorito" type="button" data-favorito-mascota data-mascota-id="<?= $idMascotaPortada ?>" data-marcado="<?= $estadoFavoritoPortada['marcado'] ? '1' : '0' ?>" data-cantidad="<?= (int) $estadoFavoritoPortada['cantidad'] ?>" data-autenticado="<?= $documentoUsuarioPortada !== '' ? '1' : '0' ?>" aria-pressed="<?= $estadoFavoritoPortada['marcado'] ? 'true' : 'false' ?>">
                        <i class="<?= $estadoFavoritoPortada['marcado'] ? 'fa-solid' : 'fa-regular' ?> fa-heart" aria-hidden="true"></i>
                        <span data-conteo-favorito><?= (int) $estadoFavoritoPortada['cantidad'] ?></span>
                    </button>
                </div>
                <div class="datos-mascota">
                    <span class="categoria-mascota"><?= $escaparPortada($mascotaPortada['especie'] ?: 'Especie no registrada') ?></span>
                    <h3><?= $escaparPortada($mascotaPortada['nombre']) ?></h3>
                    <p><i class="fa-solid fa-location-dot"></i><?= $escaparPortada($mascotaPortada['ciudad'] ?: 'Ubicación no registrada') ?></p>
                    <div class="detalle-mascota">
                        <span><i class="fa-regular fa-calendar"></i><?= $escaparPortada(monpetEdadMascota($mascotaPortada['nacimiento'])) ?></span>
                        <span><i class="fa-solid fa-paw"></i><?= $escaparPortada($mascotaPortada['tamano'] ?: 'Tamaño no registrado') ?></span>
                    </div>
                    <p class="raza-mascota"><?= $escaparPortada($mascotaPortada['raza'] ?: 'Raza no registrada') ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
    <div class="boton-siguiente"><button type="button" class="boton-carrusel-siguiente" aria-label="Más mascotas"><i class="fa-solid fa-angle-right"></i></button></div>
</div>
        </section>
    </main>
<?php require __DIR__ . "/includes/footer_monpet.php"; ?>
<script src="js/adopciones.js"></script>
<script src="js/favoritos_mascotas.js"></script>
</body>
</html>
