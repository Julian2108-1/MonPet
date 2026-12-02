<?php
/*
 * Recupera la ficha de mascota desde las tablas y columnas del respaldo real MonPet.
 * El identificador de la tarjeta se valida antes de preparar una consulta parametrizada.
 * La relación de estado usa mascota.estado, tal como define monpet_respaldo_db.sql.
 * Si la ficha no existe o una consulta falla, la vista conserva su estructura y footer.
 * Las recomendaciones consultan solo mascotas disponibles distintas de la ficha actual.
 * Los datos favoritos se obtienen en lote y un fallo de esa tabla no bloquea la página.
 * Los nombres, descripciones y atributos se escapan antes de llegar al HTML.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/favoritos_mascotas.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';

date_default_timezone_set('America/Bogota');
/*
 * Mantiene el helper de escape que usa la plantilla archivada sin imprimir datos crudos.
 * La codificación de comillas permite insertar nombres en texto, atributos y enlaces.
 * ENT_SUBSTITUTE evita que una cadena heredada mal codificada rompa el HTML completo.
 * El helper se limita a la presentación y no modifica valores recuperados de MySQL.
 * Las URLs locales se validan por separado con monpetUrlFotoMascota antes de mostrarse.
 * Así se conserva el marcado anterior y se mantiene el escape uniforme de la ficha.
 * Todos los campos visibles continúan procediendo de la mascota consultada por su ID.
 */
function mascota_info_e($valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$documentoUsuarioFicha = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$escaparFicha = static fn($valor): string => htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$idFichaEntrada = $_GET['id'] ?? $_GET['mascota_id'] ?? null;
$idFicha = filter_var($idFichaEntrada, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$mascotaActual = null;
$recomendaciones = [];
$errorConsultaFicha = false;
$errorConsultaRecomendaciones = false;
$mensajeFicha = '';
$estadosFavoritosFicha = monpetCargarEstadosMascotas($conexion, $documentoUsuarioFicha);

/*
 * La ficha busca mascota_id con una consulta preparada y mantiene LEFT JOIN para campos opcionales.
 * El respaldo relaciona raza mediante raza_id, especie mediante id_especie y refugio mediante nit.
 * No se consulta una tabla estado_mascota, porque la mascota almacena su estado como texto.
 * Una excepción se registra en el log; la página no imprime SQL ni una advertencia sobre el diseño.
 * Un ID vacío o no numérico muestra un estado visual explicativo en vez de cargar otra ficha.
 * La fecha, fotografía y atributos se mantienen nulos cuando el registro no los contiene.
 * La consulta de recomendaciones se ejecuta solo después de recuperar la mascota principal.
 */
if ($idFicha === false || $idFicha === null) {
    http_response_code(400);
    $mensajeFicha = 'El identificador de mascota no es válido o no fue proporcionado.';
} else {
    try {
        $consultaMascota = $conexion->prepare(
            'SELECT m.mascota_id, m.nombre, m.genero, m.descripcion, m.altura, m.longitud, m.tamano,
                    m.color, m.foto, m.pelaje, m.fecha_nacimiento, m.fecha_ingreso, m.estado,
                    r.nombre AS raza, e.nombre AS especie, ref.nombre AS nombre_refugio,
                    ref.ciudad AS ciudad_refugio
             FROM mascota AS m
             LEFT JOIN raza AS r ON r.raza_id = m.raza_id
             LEFT JOIN especie AS e ON e.id_especie = r.id_especie
             LEFT JOIN refugio AS ref ON ref.nit = m.nit
             WHERE m.mascota_id = ?
             LIMIT 1'
        );
        $consultaMascota->bind_param('i', $idFicha);
        $consultaMascota->execute();
        $consultaMascota->bind_result(
            $idMascotaFila,
            $nombreMascotaFila,
            $generoMascotaFila,
            $descripcionMascotaFila,
            $alturaMascotaFila,
            $longitudMascotaFila,
            $tamanoMascotaFila,
            $colorMascotaFila,
            $fotoMascotaFila,
            $pelajeMascotaFila,
            $nacimientoMascotaFila,
            $ingresoMascotaFila,
            $estadoMascotaFila,
            $razaMascotaFila,
            $especieMascotaFila,
            $refugioMascotaFila,
            $ciudadMascotaFila
        );
        if ($consultaMascota->fetch()) {
            $mascotaActual = [
                'mascota_id' => (int) $idMascotaFila,
                'nombre' => $nombreMascotaFila,
                'genero' => $generoMascotaFila,
                'descripcion' => $descripcionMascotaFila,
                'altura' => $alturaMascotaFila,
                'longitud' => $longitudMascotaFila,
                'tamano' => $tamanoMascotaFila,
                'color' => $colorMascotaFila,
                'foto' => $fotoMascotaFila,
                'pelaje' => $pelajeMascotaFila,
                'fecha_nacimiento' => $nacimientoMascotaFila,
                'fecha_ingreso' => $ingresoMascotaFila,
                'estado' => $estadoMascotaFila,
                'raza' => $razaMascotaFila,
                'especie' => $especieMascotaFila,
                'nombre_refugio' => $refugioMascotaFila,
                'ciudad_refugio' => $ciudadMascotaFila,
            ];
        }
        $consultaMascota->close();
    } catch (Throwable $error) {
        error_log('MonPet información de mascota: no se pudo cargar mascota_id=' . $idFicha . ': ' . $error->getMessage());
        $errorConsultaFicha = true;
        http_response_code(500);
        $mensajeFicha = 'No pudimos cargar esta ficha en este momento. Inténtalo más tarde.';
    }

    if (!$mascotaActual && !$errorConsultaFicha) {
        http_response_code(404);
        $mensajeFicha = 'No encontramos esta mascota en los registros de MonPet.';
    }
}

/*
 * Las sugerencias muestran solo mascotas disponibles y excluyen el registro de esta ficha.
 * Se conserva el mismo orden por fecha de ingreso y el límite pequeño del diseño anterior.
 * El resultado se recupera con bind_result para no depender de la extensión mysqlnd.
 * Si esta consulta secundaria falla, el detalle de la mascota sigue mostrándose normalmente.
 * Una lista realmente vacía comunica el estado sin crear tarjetas de demostración.
 * Los favoritos de cada tarjeta se resuelven en el mapa cargado al principio de la página.
 * Las fechas faltantes pasan por el helper y se muestran como no registradas.
 */
if ($mascotaActual) {
    try {
        $consultaRecomendaciones = $conexion->prepare(
            "SELECT m.mascota_id, m.nombre, m.foto, m.tamano, m.fecha_nacimiento,
                    r.nombre AS raza, e.nombre AS especie, ref.ciudad AS ciudad_refugio
             FROM mascota AS m
             LEFT JOIN raza AS r ON r.raza_id = m.raza_id
             LEFT JOIN especie AS e ON e.id_especie = r.id_especie
             LEFT JOIN refugio AS ref ON ref.nit = m.nit
             WHERE m.mascota_id <> ? AND LOWER(TRIM(m.estado)) = 'disponible'
             ORDER BY m.fecha_ingreso DESC, m.mascota_id DESC
             LIMIT 4"
        );
        $consultaRecomendaciones->bind_param('i', $mascotaActual['mascota_id']);
        $consultaRecomendaciones->execute();
        $consultaRecomendaciones->bind_result($idRecomendacion, $nombreRecomendacion, $fotoRecomendacion, $tamanoRecomendacion, $nacimientoRecomendacion, $razaRecomendacion, $especieRecomendacion, $ciudadRecomendacion);
        while ($consultaRecomendaciones->fetch()) {
            $recomendaciones[] = [
                'mascota_id' => (int) $idRecomendacion,
                'nombre' => $nombreRecomendacion,
                'foto' => $fotoRecomendacion,
                'tamano' => $tamanoRecomendacion,
                'fecha_nacimiento' => $nacimientoRecomendacion,
                'raza' => $razaRecomendacion,
                'especie' => $especieRecomendacion,
                'ciudad_refugio' => $ciudadRecomendacion,
            ];
        }
        $consultaRecomendaciones->close();
    } catch (Throwable $error) {
        error_log('MonPet información de mascota: no se pudieron cargar recomendaciones: ' . $error->getMessage());
        $errorConsultaRecomendaciones = true;
        $recomendaciones = [];
    }
}

$nombreMascota = trim((string) ($mascotaActual['nombre'] ?? ''));
$generoMascota = trim((string) ($mascotaActual['genero'] ?? '')) ?: 'No registrado';
$estadoMascota = trim((string) ($mascotaActual['estado'] ?? '')) ?: 'Estado no registrado';
$puedeSolicitar = strtolower($estadoMascota) === 'disponible';
$fotoMascota = $mascotaActual ? monpetUrlFotoMascota((string) ($mascotaActual['foto'] ?? ''), '../') : null;
$edadMascota = monpetEdadMascota($mascotaActual['fecha_nacimiento'] ?? null);
$razaMascota = trim((string) ($mascotaActual['raza'] ?? '')) ?: 'Raza no registrada';
$especieMascota = trim((string) ($mascotaActual['especie'] ?? '')) ?: 'Especie no registrada';
$tamanoMascota = trim((string) ($mascotaActual['tamano'] ?? '')) ?: 'Tamaño no registrado';
$ciudadMascota = trim((string) ($mascotaActual['ciudad_refugio'] ?? '')) ?: 'Ubicación no registrada';
$refugioMascota = trim((string) ($mascotaActual['nombre_refugio'] ?? '')) ?: 'Refugio no registrado';
$descripcionMascota = trim((string) ($mascotaActual['descripcion'] ?? '')) ?: 'El refugio todavía no ha agregado una descripción para esta mascota.';
try {
    $fechaIngresoMascota = !empty($mascotaActual['fecha_ingreso'])
        ? (new DateTimeImmutable((string) $mascotaActual['fecha_ingreso']))->format('d/m/Y')
        : 'No registrada';
} catch (Throwable $error) {
    error_log('MonPet información de mascota: fecha de ingreso inválida para mascota_id=' . (int) ($mascotaActual['mascota_id'] ?? 0));
    $fechaIngresoMascota = 'No registrada';
}
$atributosMascota = $mascotaActual ? [
    ['icono' => 'fa-ruler-vertical', 'nombre' => 'Altura registrada', 'valor' => $mascotaActual['altura'] !== null ? (string) $mascotaActual['altura'] . ' cm' : 'No registrada'],
    ['icono' => 'fa-ruler-horizontal', 'nombre' => 'Longitud registrada', 'valor' => $mascotaActual['longitud'] !== null ? (string) $mascotaActual['longitud'] . ' cm' : 'No registrada'],
    ['icono' => 'fa-palette', 'nombre' => 'Color', 'valor' => trim((string) ($mascotaActual['color'] ?? '')) ?: 'No registrado'],
    ['icono' => 'fa-paw', 'nombre' => 'Pelaje', 'valor' => trim((string) ($mascotaActual['pelaje'] ?? '')) ?: 'No registrado'],
    ['icono' => 'fa-ruler-combined', 'nombre' => 'Tamaño', 'valor' => $tamanoMascota],
    ['icono' => 'fa-calendar-check', 'nombre' => 'Ingreso al refugio', 'valor' => $fechaIngresoMascota],
] : [];
$estadoFavoritoFicha = $mascotaActual
    ? ($estadosFavoritosFicha[$mascotaActual['mascota_id']] ?? ['marcado' => false, 'cantidad' => 0])
    : ['marcado' => false, 'cantidad' => 0];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-favoritos" content="<?= $escaparFicha($_SESSION['csrf_token_favoritos'] ?? '') ?>">
    <title>
        <?= $nombreMascota !== '' ? mascota_info_e($nombreMascota) . ' | Información de mascota | MonPet' : 'Ficha de mascota | MonPet' ?>
    </title>

    <link rel="stylesheet" href="../css/estilo_informacion_mascota.css?v=20261128-menu-footer">
    <link rel="stylesheet" href="../css/componentes_compartidos.css">
    <link rel="stylesheet" href="../css/footer_compartido.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css"
        integrity="sha512-ApSLB1Pd3/bZN8fWB/RG9YhN/7bd9Hkf3AGaE2mPfebjrxagjuBtx2GcgdqIlJkUzwylBo61r9Xa9NmgBI0swA=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
</head>

<body>
    <header>
        <div class="contenedor-logo">
            <a href="../index.php" aria-label="Ir al inicio de MonPet">
                <div class="icono-logo"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
                <div class="texto-logo">
                    <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                    <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    </p>
                </div>
            </a>
        </div>
        <?php
        $monpetVisitanteAccionesComoBotones = true;
        require __DIR__ . '/../includes/menu_horizontal.php';
        unset($monpetVisitanteAccionesComoBotones);
        ?>
        <?php require __DIR__ . '/../includes/acciones_usuario.php'; ?>
    </header>


    <main class="contenedor">
        <?php if (!$mascotaActual): ?>
            <section class="encabezado-pagina">
                <nav class="migas-pan" aria-label="Migas de pan"><a href="../index.php"><i class="fa-solid fa-house"></i>
                        Inicio</a><i class="fa-solid fa-chevron-right separador-miga"></i><a
                        href="../index.php#mascotas">Adopción</a></nav>
                <div class="boton-volver"><a href="../index.php#mascotas" class="boton-borde"><i
                            class="fa-solid fa-arrow-left"></i> Volver al catálogo</a></div>
            </section>
            <section class="caja-blanca estado-sin-mascota" role="<?= $errorConsultaFicha ? 'alert' : 'status' ?>">
                <h1><?= $errorConsultaFicha ? 'No pudimos cargar la ficha' : 'Mascota no encontrada' ?></h1>
                <p><?= $escaparFicha($mensajeFicha) ?></p>
                <a class="boton-morado" href="../index.php#mascotas">Ver mascotas disponibles</a>
            </section>
        <?php else: ?>
            <section class="encabezado-pagina">

                <nav class="migas-pan" aria-label="Migas de pan">
                    <a href="../index.php">
                        <i class="fa-solid fa-house"></i>
                        Inicio
                    </a>

                    <i class="fa-solid fa-chevron-right separador-miga"></i>

                    <a href="../index.php#mascotas">Adopción</a>

                    <i class="fa-solid fa-chevron-right separador-miga"></i>

                    <span>Información de mascota</span>
                </nav>

                <div class="boton-volver">
                    <a href="../index.php#mascotas" class="boton-borde">
                        <i class="fa-solid fa-arrow-left"></i>
                        Volver a la lista
                    </a>
                </div>

            </section>

            <section class="seccion-principal">
                <div class="columna-izq">

                    <!-- GALERÍA -->
                    <div class="galeria">

                        <div class="foto-principal">

                            <span class="etiqueta-estado<?= $puedeSolicitar ? '' : ' estado-no-disponible' ?>">
                                <i class="fa-solid fa-circle"></i>
                                <?= mascota_info_e($estadoMascota) ?>
                            </span>

                            <button class="boton-favorito" type="button" data-favorito-mascota
                                data-mascota-id="<?= (int) $mascotaActual['mascota_id'] ?>"
                                data-marcado="<?= $estadoFavoritoFicha['marcado'] ? '1' : '0' ?>"
                                data-cantidad="<?= (int) $estadoFavoritoFicha['cantidad'] ?>"
                                data-autenticado="<?= $documentoUsuarioFicha !== '' ? '1' : '0' ?>"
                                aria-pressed="<?= $estadoFavoritoFicha['marcado'] ? 'true' : 'false' ?>"
                                aria-label="Agregar <?= mascota_info_e($nombreMascota) ?> a favoritos">
                                <i class="fa-regular fa-heart" aria-hidden="true"></i>
                                <span data-conteo-favorito><?= (int) $estadoFavoritoFicha['cantidad'] ?></span>
                            </button>

                            <?php if ($fotoMascota): ?><img src="<?= mascota_info_e($fotoMascota) ?>"
                                    alt="Foto de <?= mascota_info_e($nombreMascota) ?>"><?php else: ?>
                                <div class="foto-mascota-vacia" role="img" aria-label="Mascota sin fotografía"><i
                                        class="fa-solid fa-paw" aria-hidden="true"></i></div><?php endif; ?>
                        </div>

                        <div class="miniaturas">
                            <button class="miniatura activa" type="button"
                                aria-label="Foto de <?= mascota_info_e($nombreMascota) ?>">
                                <?php if ($fotoMascota): ?><img src="<?= mascota_info_e($fotoMascota) ?>"
                                        alt="Foto de <?= mascota_info_e($nombreMascota) ?>"><?php else: ?>
                                    <div class="foto-mascota-vacia" role="img" aria-label="Mascota sin fotografía"><i
                                            class="fa-solid fa-paw" aria-hidden="true"></i></div><?php endif; ?>
                            </button>
                        </div>
                    </div>

                    <div class="caja-blanca info-salud">

                        <div class="titulo-seccion-caja">
                            <h3>Datos registrados</h3>
                        </div>
                        <div class="rejilla-salud">
                            <?php foreach ($atributosMascota as $atributo): ?>
                                <div class="item-salud">
                                    <div class="icono-item-salud"><i class="fa-solid <?= mascota_info_e($atributo['icono']) ?>"
                                            aria-hidden="true"></i></div>
                                    <div class="contenido-item-salud">
                                        <span><?= mascota_info_e($atributo['nombre']) ?></span>
                                        <strong><?= mascota_info_e($atributo['valor']) ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>


                <div class="columna-der">

                    <div class="caja-blanca detalles-perro">

                        <!-- Encabezado mascota -->
                        <div class="encabezado-perro">

                            <div class="identidad-mascota">

                                <!-- PHP: nombre -->
                                <h1>
                                    <?= mascota_info_e($nombreMascota) ?>
                                </h1>

                                <!-- Género y tamaño se muestran en líneas separadas debajo del nombre. -->
                                <div class="subtitulo-ficha-mascota">
                                    <div class="dato-principal-mascota">
                                          <span class="separador-dato">•</span>
                                        <i class="fa-solid fa-venus-mars" aria-hidden="true"></i>
                                      
                                        <span><?= mascota_info_e($generoMascota) ?></span>
                                    </div>
                                    <div class="dato-secundario-mascota">
                                         <span class="separador-dato">•</span>
                                        <i class="fa-solid fa-ruler-vertical" aria-hidden="true"></i>
                                       
                                        <span><?= mascota_info_e($tamanoMascota) ?></span>
                                    </div>
                                    <div class="datos-complementarios-mascota">
                                          <span class="separador-dato">•</span>
                                        <span><i class="fa-solid fa-paw" aria-hidden="true"></i>
                                            <?= mascota_info_e($especieMascota) ?></span>
                                    </div>
                                    <div class="datos-complementarios-mascota">
                                        <span class="separador-dato">•</span>
                                        <span><i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                            <?= mascota_info_e($edadMascota) ?></span>
                                    </div>
                                </div>

                            </div>

                            <button class="btn-compartir" type="button" id="compartir-mascota">
                                <i class="fa-solid fa-share-nodes"></i>
                                Compartir
                            </button>

                        </div>



                        <div class="rejilla-datos">

                            <div class="caja-dato">
                                <div class="icono-dato">
                                    <i class="fa-solid fa-paw"></i>
                                </div>
                                <div class="contenido-dato">
                                    <small>Raza</small>
                                    <!-- PHP: raza -->
                                    <strong><?= mascota_info_e($razaMascota) ?></strong>
                                </div>
                            </div>

                            <div class="caja-dato">
                                <div class="icono-dato">
                                    <i class="fa-solid fa-ruler-combined"></i>
                                </div>
                                <div class="contenido-dato">
                                    <small>Tamaño</small>
                                    <!-- PHP: tamaño / peso -->
                                    <strong><?= mascota_info_e($tamanoMascota) ?></strong>
                                    <span>Color: <?= mascota_info_e($mascotaActual['color'] ?? 'No registrado') ?></span>
                                </div>
                            </div>

                            <div class="caja-dato">
                                <div class="icono-dato">
                                    <i class="fa-regular fa-calendar"></i>
                                </div>
                                <div class="contenido-dato">
                                    <small>Edad</small>
                                    <!-- PHP: edad -->
                                    <strong><?= mascota_info_e($edadMascota) ?></strong>
                                    <span><?= $mascotaActual['fecha_nacimiento'] ? 'Nacimiento: ' . mascota_info_e((new DateTimeImmutable((string) $mascotaActual['fecha_nacimiento']))->format('d/m/Y')) : 'Nacimiento no registrado' ?></span>
                                </div>
                            </div>

                            <div class="caja-dato">
                                <div class="icono-dato">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div class="contenido-dato">
                                    <small>Ubicación</small>
                                    <!-- PHP: ciudad -->
                                    <strong><?= mascota_info_e($ciudadMascota) ?></strong>
                                    <span><?= mascota_info_e($refugioMascota) ?></span>
                                </div>
                            </div>

                        </div>


                        <!-- =================================================
                         DESCRIPCIÓN + POR QUÉ ADOPTAR
                    ================================================== -->
                        <div class="seccion-descripcion">

                            <div class="texto-desc">

                                <div class="titulo-con-icono">
                                    <h3>Descripción</h3>
                                </div>

                                <!-- PHP: descripción de la BD -->
                                <p>
                                    <?= nl2br(mascota_info_e($descripcionMascota)) ?>
                                </p>


                            </div>


                            <!-- Caja morada clara -->
                            <aside class="caja-morada-clara">

                                <h4>
                                    <i class="fa-regular fa-heart"></i>
                                    ¿Por qué adoptar a <?= mascota_info_e($nombreMascota) ?>?
                                </h4>

                                <ul>
                                    <li>
                                        <i class="fa-solid fa-check"></i>
                                        <span>Su ficha está disponible para que conozcas su información registrada</span>
                                    </li>

                                    <li>
                                        <i class="fa-solid fa-check"></i>
                                        <span>El refugio podrá resolver tus dudas durante el proceso</span>
                                    </li>

                                    <li>
                                        <i class="fa-solid fa-check"></i>
                                        <span>La solicitud permite iniciar una evaluación responsable</span>
                                    </li>

                                    <li>
                                        <i class="fa-solid fa-check"></i>
                                        <span>Podrás compartir información sobre el hogar que le ofrecerías</span>
                                    </li>

                                    <li>
                                        <i class="fa-solid fa-check"></i>
                                        <span>Su disponibilidad puede cambiar mientras se revisan solicitudes</span>
                                    </li>
                                </ul>

                            </aside>

                        </div>

                        <div class="caja-adopcion">

                            <h2>¿Listo para cambiar su vida?</h2>

                            <p>
                                <?= mascota_info_e($nombreMascota) ?> está esperando a una familia. Completa el formulario
                                de adopción y nuestro equipo se pondrá en contacto contigo.
                            </p>

                            <div class="botones-adopcion">

                                <?php if ($puedeSolicitar): ?>
                                    <a href="solicitud_adopcion.php?mascota_id=<?= (int) $mascotaActual['mascota_id'] ?>"
                                        class="boton-morado">
                                        <i class="fa-solid fa-user-plus"></i>
                                        Solicitar adopción
                                    </a>
                                <?php else: ?>
                                    <span class="boton-morado boton-no-disponible" aria-disabled="true">Esta mascota no está
                                        disponible</span>
                                <?php endif; ?>

                                <a href="no_disponible.php?seccion=contacto" class="boton-borde">
                                    <i class="fa-regular fa-comment"></i>
                                    Tengo dudas
                                </a>

                            </div>

                            <div class="mensaje-seguridad">
                                <i class="fa-solid fa-shield-heart"></i>
                                <span>Proceso 100% seguro y responsable</span>
                            </div>

                        </div>

                    </div>
                </div>

            </section>

            <section class="recomendados">
                <div class="encabezado-recomendados">
                    <div class="huella">
                        <div class="icono"><i class="fa-regular fa-heart" aria-hidden="true"></i></div>
                        <h2>Otras mascotas que te pueden interesar</h2>
                    </div>
                    <a href="../index.php#mascotas" class="ver-todas">Ver todas <i class="fa-solid fa-arrow-right"
                            aria-hidden="true"></i></a>
                </div>
                <div class="contenedor-carrusel-recomendados">
                    <div class="rejilla-tarjetas">
                        <?php if (!$recomendaciones): ?>
                            <p class="sin-recomendaciones" role="status">
                                <?= $errorConsultaRecomendaciones ? 'No se pudieron cargar otras mascotas en este momento.' : 'No hay otras mascotas disponibles en este momento.' ?>
                            </p>
                        <?php else: ?>
                            <?php foreach ($recomendaciones as $recomendacion): ?>
                                <?php
                                $idRecomendacion = (int) $recomendacion['mascota_id'];
                                $nombreRecomendacion = trim((string) $recomendacion['nombre']);
                                $estadoFavoritoRecomendacion = $estadosFavoritosFicha[$idRecomendacion] ?? ['marcado' => false, 'cantidad' => 0];
                                $fotoRecomendacion = monpetUrlFotoMascota((string) ($recomendacion['foto'] ?? ''), '../');
                                $especieRecomendacion = trim((string) ($recomendacion['especie'] ?? '')) ?: 'Especie no registrada';
                                $razaRecomendacion = trim((string) ($recomendacion['raza'] ?? '')) ?: 'Raza no registrada';
                                $tamanoRecomendacion = trim((string) ($recomendacion['tamano'] ?? '')) ?: 'Tamaño no registrado';
                                $ciudadRecomendacion = trim((string) ($recomendacion['ciudad_refugio'] ?? '')) ?: 'Ubicación no registrada';
                                ?>
                                <article class="tarjeta" data-tarjeta-mascota>
                                    <div class="foto-tarjeta">
                                        <a href="informacion_mascota.php?id=<?= $idRecomendacion ?>"
                                            aria-label="Ver información de <?= mascota_info_e($nombreRecomendacion) ?>">
                                            <?php if ($fotoRecomendacion): ?><img src="<?= mascota_info_e($fotoRecomendacion) ?>"
                                                    alt="Foto de <?= mascota_info_e($nombreRecomendacion) ?>"><?php else: ?>
                                                <div class="foto-mascota-vacia" role="img" aria-label="Mascota sin fotografía"><i
                                                        class="fa-solid fa-paw" aria-hidden="true"></i></div><?php endif; ?>
                                        </a>
                                        <button class="boton-favorito-sm" type="button" data-favorito-mascota
                                            data-mascota-id="<?= $idRecomendacion ?>"
                                            data-marcado="<?= $estadoFavoritoRecomendacion['marcado'] ? '1' : '0' ?>"
                                            data-cantidad="<?= (int) $estadoFavoritoRecomendacion['cantidad'] ?>"
                                            data-autenticado="<?= $documentoUsuarioFicha !== '' ? '1' : '0' ?>"
                                            aria-pressed="<?= $estadoFavoritoRecomendacion['marcado'] ? 'true' : 'false' ?>"
                                            aria-label="Agregar <?= mascota_info_e($nombreRecomendacion) ?> a favoritos"><i
                                                class="fa-regular fa-heart" aria-hidden="true"></i></button>
                                    </div>
                                    <div class="cuerpo-tarjeta">
                                        <h3><a
                                                href="informacion_mascota.php?id=<?= $idRecomendacion ?>"><?= mascota_info_e($nombreRecomendacion) ?></a>
                                        </h3>
                                        <p class="dato-tarjeta"><i class="fa-solid fa-paw"
                                                aria-hidden="true"></i><?= mascota_info_e($especieRecomendacion) ?><span>•</span><?= mascota_info_e(monpetEdadMascota($recomendacion['fecha_nacimiento'] ?? null)) ?>
                                        </p>
                                        <p class="dato-tarjeta"><i class="fa-solid fa-location-dot"
                                                aria-hidden="true"></i><?= mascota_info_e($ciudadRecomendacion) ?></p>
                                        <p class="dato-tarjeta"><i class="fa-solid fa-ruler-combined"
                                                aria-hidden="true"></i><?= mascota_info_e($razaRecomendacion) ?> ·
                                            <?= mascota_info_e($tamanoRecomendacion) ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

        <?php endif; ?>
    </main>
    <footer class="footer-legal-minimo" aria-label="Información legal de MonPet">
        <div class="footer-legal-minimo__contenedor">
            <p>© <?= date('Y') ?> MonPet. Todos los derechos reservados.</p>
            <nav class="footer-legal-minimo__enlaces" aria-label="Enlaces legales">
                <a href="no_disponible.php?seccion=terminos">Términos y condiciones</a>
                <a href="no_disponible.php?seccion=privacidad">Política de privacidad</a>
                <a href="no_disponible.php?seccion=aviso-legal">Aviso legal</a>
            </nav>
        </div>
    </footer>

    <script src="../js/favoritos_mascotas.js" defer></script>
    <script src="../js/informacion_mascota.js" defer></script>
</body>

</html>