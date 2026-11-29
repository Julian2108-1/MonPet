<?php
/*
 * La solicitud consulta el perfil, el catálogo de vivienda y la mascota elegida.
 * El usuario se identifica con la sesión existente y no puede enviar datos ajenos.
 * Los tipos de documento y vivienda provienen de sus tablas reales en MySQL.
 * La mascota se selecciona por ID y solo aparece si su estado sigue disponible.
 * El formulario usa una clave CSRF para que el procesador pueda validar el envío.
 * Los datos de perfil se muestran desde usuario y se actualizan en el envío final.
 * Los errores de validación regresan como mensaje sin reemplazar campos por ejemplos.
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/favoritos_mascotas.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';
require_once __DIR__ . '/../includes/esquema_monpet.php';
$documentoSesion = trim((string) ($_SESSION['documento_usuario'] ?? ''));
if (empty($_SESSION['csrf_solicitud_adopcion'])) {
    $_SESSION['csrf_solicitud_adopcion'] = bin2hex(random_bytes(32));
}
$csrfSolicitud = (string) $_SESSION['csrf_solicitud_adopcion'];
$mensajeSolicitud = $_SESSION['flash_adopcion'] ?? null;
unset($_SESSION['flash_adopcion']);
$escaparAdopcion = static fn($valor): string => htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$estadosFavoritosAdopcion = monpetCargarEstadosMascotas($conexion, $documentoSesion);
$errorPerfilAdopcion = false;
$errorCatalogosAdopcion = false;
$errorMascotaAdopcion = false;
$columnasUsuarioAdopcion = monpetListarColumnas($conexion, 'usuario');
$columnasSolicitudAdopcion = monpetListarColumnas($conexion, 'solicitud_adopcion');
$columnasAdjuntoAdopcion = monpetListarColumnas($conexion, 'solicitud_archivo');
$camposAdopcionRequeridos = ['convivientes', 'redes_sociales', 'hay_alergias_o_bebes', 'convivencia_confirmada', 'tenencia_vivienda', 'autorizacion_mascotas', 'acuerdo_familiar', 'hay_ninos', 'edades_ninos', 'espacios_adecuados', 'descripcion_espacio_seguro'];
$faltanCamposAdopcion = array_diff($camposAdopcionRequeridos, $columnasSolicitudAdopcion);
$errorEsquemaAdopcion = $faltanCamposAdopcion !== []
    || !in_array('telefono', $columnasUsuarioAdopcion, true)
    || !in_array('nombre_original', $columnasAdjuntoAdopcion, true);
$usuarioSolicitud = ['nombres' => '', 'apellidos' => '', 'tipo_documento_id' => 0, 'tipo_documento' => '', 'documento' => '', 'correo' => '', 'telefono' => '', 'direccion' => '', 'ciudad' => ''];
if ($documentoSesion !== '') {
    try {
        $campoTelefonoUsuario = in_array('telefono', $columnasUsuarioAdopcion, true) ? 'u.telefono' : 'NULL';
        $consultaUsuario = $conexion->prepare('SELECT u.nombres, u.apellidos, u.tipo_documento_id, td.nombre, u.documento_usuario, u.correo, ' . $campoTelefonoUsuario . ' AS telefono, u.direccion, u.ciudad FROM usuario u LEFT JOIN tipo_documento td ON td.tipo_documento_id = u.tipo_documento_id WHERE u.documento_usuario = ? LIMIT 1');
        $consultaUsuario->bind_param('s', $documentoSesion);
        $consultaUsuario->execute();
        $consultaUsuario->bind_result($nombresActuales, $apellidosActuales, $idTipoDocumentoActual, $nombreTipoDocumentoActual, $numeroDocumentoActual, $correoActual, $telefonoActual, $direccionActual, $ciudadActual);
        if ($consultaUsuario->fetch()) {
            $usuarioSolicitud = ['nombres' => $nombresActuales, 'apellidos' => $apellidosActuales, 'tipo_documento_id' => $idTipoDocumentoActual, 'tipo_documento' => $nombreTipoDocumentoActual, 'documento' => $numeroDocumentoActual, 'correo' => $correoActual, 'telefono' => $telefonoActual, 'direccion' => $direccionActual, 'ciudad' => $ciudadActual];
        }
        $consultaUsuario->close();
        $errorPerfilAdopcion = $usuarioSolicitud['documento'] === '';
    } catch (Throwable $error) {
        error_log('MonPet adopción: no se pudo consultar el perfil del solicitante: ' . $error->getMessage());
        $errorPerfilAdopcion = true;
    }
}
$tipos = [];
$viviendas = [];
try {
    $resultadoTipos = $conexion->query('SELECT tipo_documento_id, nombre FROM tipo_documento ORDER BY nombre');
    while ($filaTipo = $resultadoTipos->fetch_assoc()) {
        $tipos[] = $filaTipo;
    }
    $resultadoTipos->free();
    $resultadoViviendas = $conexion->query('SELECT tipo_vivienda_id, descripcion_vivienda FROM tipo_vivienda ORDER BY descripcion_vivienda');
    while ($filaVivienda = $resultadoViviendas->fetch_assoc()) {
        $viviendas[] = $filaVivienda;
    }
    $resultadoViviendas->free();
} catch (Throwable $error) {
    error_log('MonPet adopción: no se pudieron cargar catálogos del formulario: ' . $error->getMessage());
    $errorCatalogosAdopcion = true;
}
$mascotaId = filter_var($_GET['mascota_id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$mascotaSolicitud = null;
if ($mascotaId !== false && $mascotaId !== null) {
    try {
        $consultaMascota = $conexion->prepare("SELECT m.mascota_id, m.nombre, m.descripcion, m.foto, m.estado, m.tamano, m.fecha_nacimiento, r.nombre AS raza, e.nombre AS especie, ref.ciudad FROM mascota m LEFT JOIN raza r ON r.raza_id = m.raza_id LEFT JOIN especie e ON e.id_especie = r.id_especie LEFT JOIN refugio ref ON ref.nit = m.nit WHERE m.mascota_id = ? AND LOWER(TRIM(m.estado)) = 'disponible' LIMIT 1");
        $consultaMascota->bind_param('i', $mascotaId);
        $consultaMascota->execute();
        $consultaMascota->bind_result($idMascotaFila, $nombreMascotaFila, $descripcionMascotaFila, $fotoMascotaFila, $estadoMascotaFila, $tamanoMascotaFila, $fechaNacimientoMascotaFila, $razaMascotaFila, $especieMascotaFila, $ciudadMascotaFila);
        if ($consultaMascota->fetch()) {
            $mascotaSolicitud = ['id' => $idMascotaFila, 'nombre' => $nombreMascotaFila, 'descripcion' => $descripcionMascotaFila, 'foto' => $fotoMascotaFila, 'estado' => $estadoMascotaFila, 'tamano' => $tamanoMascotaFila, 'nacimiento' => $fechaNacimientoMascotaFila, 'raza' => $razaMascotaFila, 'especie' => $especieMascotaFila, 'ciudad' => $ciudadMascotaFila];
        }
        $consultaMascota->close();
    } catch (Throwable $error) {
        error_log('MonPet adopción: no se pudo cargar mascota_id=' . $mascotaId . ': ' . $error->getMessage());
        $errorMascotaAdopcion = true;
    }
}
/*
 * La lectura del perfil usa los campos presentes en MySQL sin asumir extensiones aún pendientes.
 * Las tablas actuales suministran el documento, nombres, correo, dirección y ciudad del titular.
 * El teléfono se incluye solo si existe; la migración 006 lo añade a esquemas que no lo tienen.
 * Los catálogos se cargan como arreglos para mantener estados vacíos sin advertencias PHP.
 * La mascota se recupera con el ID recibido en mascota_id o id y con su estado disponible.
 * Cada consulta puede fallar de manera aislada y deja un mensaje dentro del panel correspondiente.
 * El formulario se reserva cuando falten columnas necesarias para persistir todos sus campos.
 */
/*
 * Calcula la edad desde la fecha real de nacimiento cuando el dato existe.
 * Acepta las fechas nulas o vacías sin inventar una edad para la mascota.
 * Una fecha inválida queda como “no registrada” y no interrumpe el formulario.
 * El resultado se usa en la tarjeta que acompaña la solicitud de adopción.
 * La fecha proviene de mascota.fecha_nacimiento y no de una tarjeta estática.
 * Se calcula a la fecha local de la interfaz para mantener años completos.
 * La validación evita errores cuando la base guarda una fecha heredada incorrecta.
 */
$edadMascota = 'Edad no registrada';
$fotoMascotaSolicitud = $mascotaSolicitud
    ? monpetUrlFotoMascota((string) ($mascotaSolicitud['foto'] ?? ''), '../')
    : null;
if ($mascotaSolicitud && !empty($mascotaSolicitud['nacimiento']) && $mascotaSolicitud['nacimiento'] !== '0000-00-00') {
    try {
        $fechaNacimiento = new DateTimeImmutable((string) $mascotaSolicitud['nacimiento']);
        if ($fechaNacimiento <= new DateTimeImmutable('today')) {
            $diferenciaEdad = $fechaNacimiento->diff(new DateTimeImmutable('today'));
            $edadMascota = $diferenciaEdad->y > 0 ? $diferenciaEdad->y . ' años' : max(1, $diferenciaEdad->m) . ' meses';
        }
    } catch (Throwable $error) {
        error_log('MonPet adopción: fecha de nacimiento de mascota inválida.');
    }
}
?>




<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-favoritos" content="<?= $escaparAdopcion($_SESSION['csrf_token_favoritos'] ?? '') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../css/estilo_solicitud.css?v=20261128-menu-avatar">
    <link rel="stylesheet" href="../css/componentes_compartidos.css">
    <link rel="stylesheet" href="../css/footer_compartido.css">
    <title>Solicitud de Adopción</title>
</head>

<body>
    <header>
        <div class="contenedor-logo">
            <a href="../index.php">
                <div class="icono-logo"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
                <div class="texto-logo">
                    <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                    <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart"></i></p>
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

    <?php if ($mascotaSolicitud === null): ?>
    <main class="pagina-solicitud-adopcion">
        <section class="encabezado-solicitud">
            <div class="informacion-solicitud">
                <h2>Solicitud de adopción</h2>
                <p><?= $errorMascotaAdopcion
                    ? 'No pudimos cargar la información de esta mascota. Inténtalo más tarde.'
                    : 'No encontramos una mascota disponible con ese identificador. Abre la ficha de una mascota disponible para iniciar su solicitud.' ?></p>
                <a class="boton-continuar-siguiente-paso" href="../index.php">Volver al inicio</a>
            </div>
        </section>
    </main>
    <?php else: ?>
    <main class="pagina-solicitud-adopcion">
        <div class="migas-pan-reportes">
            <a href="../index.php"><i class="fa-solid fa-house"></i>Inicio</a>
            <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
            <a href="informacion_mascota.php?id=<?= (int) $mascotaSolicitud['id'] ?>">Información de mascota</a>
            <i class="fa-solid fa-chevron-right separador-miga-reportes"></i>
            <span>Solicitud De Mascota</span>
        </div>
        <section class="encabezado-solicitud">
            <div class="informacion-solicitud">
                <h2>Solicitud de adopción<i class="fa-regular fa-heart"></i></h2>
                <p>Estás a un paso de cambiar una vida. Completa el formulario para solicitar la adopción de <?= $escaparAdopcion($mascotaSolicitud['nombre']) ?>.</p>

            </div>

            <div class="mensaje-seguridad-proceso">
                <div class="icono-seguridad">
                    <i class="fa-solid fa-shield"></i>
                </div>
                <div class="informacion-seguridad">
                    <strong>Proceso 100% seguro</strong>
                    <span>Tu información está protegida</span>
                </div>
            </div>
        </section>

        <section class="contenido-solicitud">

            <!-- INFORMACION DE LA MASCOTA -->
            <aside class="panel-informacion-mascota">
                <article class="tarjeta-mascota">
                    <div class="imagen-principal-mascota">
                        <?php if ($fotoMascotaSolicitud): ?>
                            <img src="<?= $escaparAdopcion($fotoMascotaSolicitud) ?>" alt="<?= $escaparAdopcion($mascotaSolicitud['nombre']) ?>">
                        <?php else: ?>
                            <div class="estado-sin-foto-mascota" aria-label="La mascota no tiene fotografía registrada"><i class="fa-solid fa-paw"></i></div>
                        <?php endif; ?>
                        <span class="estado-adopcion-disponible"><?= $escaparAdopcion($mascotaSolicitud['estado']) ?></span>
                        <?php $estadoFavoritoAdopcion = $estadosFavoritosAdopcion[(int) $mascotaSolicitud['id']] ?? ['marcado' => false, 'cantidad' => 0]; ?>
                        <button class="boton-favorito" type="button" data-favorito-mascota data-mascota-id="<?= (int) $mascotaSolicitud['id'] ?>" data-marcado="<?= $estadoFavoritoAdopcion['marcado'] ? '1' : '0' ?>" data-cantidad="<?= (int) $estadoFavoritoAdopcion['cantidad'] ?>" data-autenticado="<?= $documentoSesion !== '' ? '1' : '0' ?>">
                            <i class="<?= $estadoFavoritoAdopcion['marcado'] ? 'fa-solid' : 'fa-regular' ?> fa-heart" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="datos-generales-mascota">
                        <h3><?= $escaparAdopcion($mascotaSolicitud['nombre']) ?></h3>
                        <ul class="lista-caracteristicas-mascota">
                            <li class="detalle-raza">
                                <i class="fa-solid fa-paw"></i>
                                <strong>Raza</strong>
                                <span><?= $escaparAdopcion($mascotaSolicitud['raza'] ?: 'No registrada') ?></span>
                            </li>

                            <li class="detalle-edad">
                                <i class="fa-regular fa-calendar"></i>
                                <strong>Edad</strong>
                                <span><?= $escaparAdopcion($edadMascota) ?></span>
                            </li>

                            <li class="detalle-tamano">
                                <i class="fa-solid fa-ruler"></i>
                                <strong>Tamaño</strong>
                                <span><?= $escaparAdopcion($mascotaSolicitud['tamano'] ?: 'No registrado') ?></span>
                            </li>

                            <li class="detalle-ubicacion">
                                <i class="fa-solid fa-location-dot"></i>
                                <strong>Ubicación</strong>
                                <span><?= $escaparAdopcion($mascotaSolicitud['ciudad'] ?: 'Ubicación no registrada') ?></span>
                            </li>

                            <li class="detalle-genero">
                                <i class="fa-solid fa-paw"></i>
                                <strong>Especie</strong>
                                <span><?= $escaparAdopcion($mascotaSolicitud['especie'] ?: 'Especie no registrada') ?></span>
                            </li>
                        </ul>
                    </div>
                    <a class="boton-ver-informacion-mascota" href="informacion_mascota.php?id=<?= (int) $mascotaSolicitud['id'] ?>">
                        Ver información completa <span><i class="fa-solid fa-chevron-right"></i></span>
                    </a>
                </article>

                <article class="beneficios-adopcion">
                    <h3><i class="fa-regular fa-comments"></i>¿Por qué adoptar?</h3>
                    <ul class="lista-beneficios-adopcion">
                        <li><i class="fa-regular fa-circle-check"></i>Salvas una vida</li>
                        <li><i class="fa-regular fa-circle-check"></i>Das una segunda oportunidad</li>
                        <li><i class="fa-regular fa-circle-check"></i>Ayudas a reducir el abandono</li>
                        <li><i class="fa-regular fa-circle-check"></i>Ganas un compañero fiel</li>
                    </ul>
                </article>

                <article class="ayuda-adopcion">
                    <div class="icono-ayuda">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <div class="ayuda-contacto">
                        <h3>¿Necesitas ayuda?</h3>
                        <p>Escríbenos y resolveremos<br>todas tus dudas.</p>
                        <a href="no_disponible.php?seccion=contacto">Contactar ahora <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                    </div>
                </article>
            </aside>
            <!-- FORMULARIO -->
            <section class="panel-formulario-adopcion">

                <div class="indicador-etapas-adopcion">
                    <div class="etapa-formulario etapa-activa">
                        <span class="numero-etapa">1</span>
                        <p>Información personal</p>
                    </div>

                    <div class="etapa-formulario">
                        <span class="numero-etapa">2</span>
                        <p>Tu hogar</p>
                    </div>

                    <div class="etapa-formulario">
                        <span class="numero-etapa">3</span>
                        <p>Experiencia</p>
                    </div>

                    <div class="etapa-formulario">
                        <span class="numero-etapa">4</span>
                        <p>Confirmación</p>
                    </div>
                </div>

                <?php if ($mensajeSolicitud): ?>
                    <p class="mensaje-formulario-adopcion <?= $escaparAdopcion($mensajeSolicitud['tipo'] ?? 'error') ?>" role="status"><?= $escaparAdopcion($mensajeSolicitud['mensaje'] ?? '') ?></p>
                <?php endif; ?>
                <?php if ($documentoSesion === ''): ?>
                    <p class="mensaje-formulario-adopcion aviso" role="status">Inicia sesión o regístrate para cargar tus datos desde tu perfil y enviar la solicitud.</p>
                <?php endif; ?>
                <?php if ($errorPerfilAdopcion || $errorCatalogosAdopcion || $errorEsquemaAdopcion): ?>
                    <p class="mensaje-formulario-adopcion error" role="alert">
                        <?= $errorEsquemaAdopcion
                            ? 'La base de datos aún no tiene todas las actualizaciones necesarias para guardar esta solicitud. El formulario estará disponible cuando termine esa actualización.'
                            : 'No pudimos cargar todos los datos necesarios del formulario. Inténtalo más tarde o contacta al equipo de MonPet.' ?>
                    </p>
                <?php else: ?>
                <form class="formulario-solicitud-adopcion" id="form-crear" method="post" action="procesar_solicitud_adopcion.php" enctype="multipart/form-data" data-autenticado="<?= $documentoSesion !== '' ? '1' : '0' ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $escaparAdopcion($csrfSolicitud) ?>">
                    <input type="hidden" name="mascota_id" value="<?= (int) $mascotaSolicitud['id'] ?>">
                    <input type="hidden" name="acepta_terminos" id="acepta-terminos-servidor" value="0">
                    <input type="hidden" name="acepta_privacidad" id="acepta-privacidad-servidor" value="0">

                    <!-- ETAPA 1: INFORMACION PERSONAL -->
                    <div class="contenido-etapa-formulario" data-etapa="1">
                        <fieldset class="grupo-datos-personales">
                            <legend id="paso-1"><i class="fa-regular fa-user"></i> Información personal</legend>

                            <div class="fila-campos-personales">
                                <div class="campo-nombre-completo">
                                    <label for="nombre-completo">Nombre completo <span>*</span></label>
                                    <div class="contenedor-input">
                                        <input type="text" id="nombre-completo" name="nombre_completo"
                                            value="<?= $escaparAdopcion(trim($usuarioSolicitud['nombres'] . ' ' . $usuarioSolicitud['apellidos'])) ?>" placeholder="Ingresa tu nombre completo" autocomplete="name" required>
                                        <i class="fa-solid fa-circle-user" aria-hidden="true"></i>
                                    </div>
                                </div>

                                <div class="campo-correo-electronico">
                                    <label for="correo-electronico">Correo electrónico <span>*</span></label>
                                    <div class="contenedor-input">
                                        <input type="email" id="correo-electronico" name="correo_electronico"
                                            value="<?= $escaparAdopcion($usuarioSolicitud['correo']) ?>" placeholder="ejemplo@correo.com" autocomplete="email" required>
                                        <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="fila-campos-personales">
                                <div class="campo-telefono-contacto">
                                    <label for="telefono-contacto">Teléfono <span>*</span></label>
                                    <div class="contenedor-input">
                                        <input type="tel" id="telefono-contacto" name="telefono"
                                            value="<?= $escaparAdopcion($usuarioSolicitud['telefono']) ?>" placeholder="300 123 4567" autocomplete="tel" inputmode="tel" required>
                                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                    </div>
                                </div>

                                <div class="campo-tipo-documento">
                                    <label for="tipo_documento">Tipo de documento <span>*</span></label>
                                    <div class="contenedor-input">
                                        <i class="fa-solid fa-id-card-clip"></i>
                                        <select name="tipo_documento" id="tipo_documento" required disabled aria-describedby="documento-registrado">
                                            <option value="<?= (int) $usuarioSolicitud['tipo_documento_id'] ?>"><?= $escaparAdopcion($usuarioSolicitud['tipo_documento'] ?: 'Documento registrado al crear la cuenta') ?></option>
                                            <?php foreach ($tipos as $fila) { ?>
                                                <option
                                                    value="<?php echo htmlspecialchars($fila["tipo_documento_id"], ENT_QUOTES, "UTF-8"); ?>">
                                                    <?php echo htmlspecialchars($fila["nombre"], ENT_QUOTES, "UTF-8"); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="campo-numero-documento">
                                <label for="numero-documento">Número de documento <span>*</span></label>
                                <div class="contenedor-input">
                                    <input type="text" id="numero-documento" name="numero_documento"
                                        value="<?= $escaparAdopcion($usuarioSolicitud['documento']) ?>" placeholder="Ingresa tu número de documento" autocomplete="off"
                                        inputmode="numeric" required readonly>
                                    <i class="fa-regular fa-address-card" aria-hidden="true"></i>
                                </div>
                            </div>
                        </fieldset>
                    </div>

                    <!-- ETAPA 2: INFORMACION DEL HOGAR -->
                    <div class="contenido-etapa-formulario" data-etapa="2" hidden>
                        <fieldset class="grupo-direccion-residencia">
                            <legend><i class="fa-solid fa-house"></i> Dirección actual</legend>

                            <div class="fila-direccion">
                                <div class="campo-ciudad-residencia">
                                    <label for="comunas-select">Comuna <span>*</span></label>
                                    <div class="contenedor-input">
                                        <i class="fa-solid fa-street-view" aria-hidden="true"></i>
                                        <select id="comunas-select" name="comuna" required>
                                            <option value="">Busca una comuna...</option>
                                            <option value="1">Comuna 1 - Compartir</option>
                                            <option value="2">Comuna 2 - Soacha Central</option>
                                            <option value="3">Comuna 3 - La Despensa</option>
                                            <option value="4">Comuna 4 - Cazucá</option>
                                            <option value="5">Comuna 5 - San Mateo</option>
                                            <option value="6">Comuna 6 - San Humberto</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="campo-localidad-residencia">
                                    <label for="barrio">Sector o barrio <span>*</span></label>
                                    <div class="contenedor-input">
                                        <input list="lista-barrios" id="barrio" name="barrio"
                                            placeholder="Primero elige una comuna..." required disabled>
                                        <datalist id="lista-barrios"></datalist>
                                        <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="campo-direccion-completa">
                                <label for="direccion-completa">Dirección exacta <span>*</span></label>
                                <div class="contenedor-input">
                                    <input type="text" id="direccion-completa" name="direccion"
                                        placeholder="Calle, carrera, número, apartamento, etc."
                                        value="<?= $escaparAdopcion($usuarioSolicitud['direccion']) ?>" autocomplete="street-address" required>
                                    <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="grupo-vivienda-adopcion">
                            <legend><i class="fa-solid fa-house-user"></i> Información familiar y vivienda</legend>
                            <div class="fila-direccion">
                                <div class="campo-direccion-completa">
                                    <label for="ciudad">Ciudad de residencia <span>*</span></label>
                                    <div class="contenedor-input"><input type="text" id="ciudad" name="ciudad" maxlength="100" value="<?= $escaparAdopcion($usuarioSolicitud['ciudad']) ?>" autocomplete="address-level2" required><i class="fa-solid fa-city" aria-hidden="true"></i></div>
                                </div>
                                <div class="campo-direccion-completa">
                                    <label for="tipo-vivienda">Tipo de vivienda <span>*</span></label>
                                    <div class="contenedor-input">
                                        <select id="tipo-vivienda" name="tipo_vivienda_id" required>
                                            <option value="">Elige</option>
                                            <?php foreach ($viviendas as $vivienda): ?>
                                                <option value="<?= (int) $vivienda['tipo_vivienda_id'] ?>"><?= $escaparAdopcion($vivienda['descripcion_vivienda']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fa-solid fa-house" aria-hidden="true"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="fila-direccion">
                                <div class="campo-direccion-completa">
                                    <label for="tenencia-vivienda">¿La vivienda es propia o en arriendo? <span>*</span></label>
                                    <div class="contenedor-input"><select id="tenencia-vivienda" name="tenencia_vivienda" required><option value="">Elige</option><option value="propia">Propia</option><option value="arriendo">En arriendo</option></select><i class="fa-solid fa-key" aria-hidden="true"></i></div>
                                </div>
                                <div class="campo-direccion-completa">
                                    <label for="convivientes">¿Con quién vive actualmente? (Especifique parentesco)</label>
                                    <div class="contenedor-input"><input type="text" id="convivientes" name="convivientes" maxlength="2000" placeholder="Ej.: vivo con mi pareja y mi hermana"><i class="fa-solid fa-people-roof" aria-hidden="true"></i></div>
                                </div>
                            </div>
                            <div class="campo-adopcion-opciones">
                                <p>En tu hogar, ¿hay personas alérgicas o bebés? <span>*</span></p>
                                <label><input type="radio" name="hay_alergias_o_bebes" value="si" required> Sí</label>
                                <label><input type="radio" name="hay_alergias_o_bebes" value="no" required> No</label>
                            </div>
                            <div class="campo-adopcion-opciones" id="grupo-convivencia-confirmada" hidden>
                                <p>¿Han confirmado mediante pruebas o experiencia previa que pueden convivir sin problema con perros o gatos? <span>*</span></p>
                                <label><input type="radio" name="convivencia_confirmada" value="si"> Sí</label>
                                <label><input type="radio" name="convivencia_confirmada" value="no"> No</label>
                            </div>
                            <div class="campo-adopcion-opciones">
                                <p>¿Cuenta con autorización para tener mascotas? <span>*</span></p>
                                <label><input type="radio" name="autorizacion_mascotas" value="si" required> Sí</label>
                                <label><input type="radio" name="autorizacion_mascotas" value="no" required> No</label>
                            </div>
                            <div class="campo-adopcion-opciones">
                                <p>¿Todos los integrantes del núcleo familiar están de acuerdo con la adopción? <span>*</span></p>
                                <label><input type="radio" name="acuerdo_familiar" value="si" required> Sí</label>
                                <label><input type="radio" name="acuerdo_familiar" value="no" required> No</label>
                            </div>
                            <div class="campo-adopcion-opciones">
                                <p>¿Hay niños en el hogar? <span>*</span></p>
                                <label><input type="radio" name="hay_ninos" value="si" required> Sí</label>
                                <label><input type="radio" name="hay_ninos" value="no" required> No</label>
                            </div>
                            <div class="campo-direccion-completa" id="grupo-edades-ninos" hidden>
                                <label for="edades-ninos">¿Qué edades tienen?</label>
                                <div class="contenedor-input"><input type="text" id="edades-ninos" name="edades_ninos" maxlength="120" placeholder="Escribe las edades"><i class="fa-solid fa-child" aria-hidden="true"></i></div>
                            </div>
                            <div class="campo-adopcion-opciones">
                                <p>¿La vivienda cuenta con espacios adecuados y seguros para la mascota, como zonas cerradas, protegidas y libres de riesgos? <span>*</span></p>
                                <label><input type="radio" name="espacios_adecuados" value="si" required> Sí</label>
                                <label><input type="radio" name="espacios_adecuados" value="no" required> No</label>
                            </div>
                            <div class="campo-direccion-completa" id="grupo-descripcion-espacio" hidden>
                                <label for="descripcion-espacio">Describe el lugar donde vivirá el animal</label>
                                <textarea id="descripcion-espacio" name="descripcion_espacio_seguro" maxlength="3000" rows="4" placeholder="Describe las zonas disponibles y cómo están protegidas"></textarea>
                            </div>
                            <div class="campo-direccion-completa">
                                <label for="redes-sociales">¿Podrías compartir tus redes sociales (Facebook e Instagram)?</label>
                                <div class="contenedor-input"><input type="text" id="redes-sociales" name="redes_sociales" maxlength="500" placeholder="https://..." aria-describedby="ayuda-redes"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i></div>
                                <small id="ayuda-redes">Opcional: hasta dos URLs completas de Facebook o Instagram, separadas por coma.</small>
                            </div>
                        </fieldset>
                    </div>

                    <!-- ETAPA 3: EXPERIENCIA Y DOCUMENTOS -->
                    <div class="contenido-etapa-formulario" data-etapa="3" hidden>
                        <fieldset class="grupo-motivacion-adopcion">
                            <legend><i class="fa-regular fa-star"></i> Cuéntanos por qué quieres adoptar a <?= $escaparAdopcion($mascotaSolicitud['nombre']) ?>
                                <span>*</span></legend>
                            <textarea id="motivacion-adopcion" name="motivacion"
                                placeholder="Escribe aquí tus razones..." minlength="30" maxlength="1000"
                                required></textarea>
                            <p>Mínimo 30 caracteres.</p>
                        </fieldset>

                        <fieldset class="grupo-documentos-adicionales">
                            <legend><i class="fa-solid fa-id-card"></i> Documento de identidad</legend>
                            <p>Adjunta tu cédula para verificar tu identidad. Se tratará de forma confidencial y se usará únicamente en el proceso de adopción.</p>
                            <div class="campo-archivo-obligatorio"><input type="file" id="documento-identidad" name="documento_identidad" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required><small id="nombre-documento-identidad" aria-live="polite">PDF, JPG o PNG · máximo 10 MB</small><button type="button" id="quitar-documento-identidad" hidden>Quitar archivo</button></div>
                        </fieldset>

                        <fieldset class="grupo-documentos-adicionales">
                            <legend><i class="fa-solid fa-file-invoice"></i> Recibo de servicio público</legend>
                            <p>Adjunta un recibo reciente de agua, luz o gas que coincida con la dirección registrada en el formulario.</p>
                            <div class="campo-archivo-obligatorio"><input type="file" id="recibo-servicio" name="recibo_servicio" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required><small id="nombre-recibo-servicio" aria-live="polite">PDF, JPG o PNG · máximo 10 MB</small><button type="button" id="quitar-recibo-servicio" hidden>Quitar archivo</button></div>
                        </fieldset>

                        <fieldset class="grupo-documentos-adicionales">
                            <legend><i class="fa-solid fa-paperclip"></i> Documentos (opcional)</legend>
                            <p>Puedes adjuntar documentos que consideres importantes.</p>
                            <div class="zona-arrastrar-documentos" id="zona-documentos"
                                aria-label="Zona para adjuntar documentos">
                                <i class="fa-solid fa-cloud-arrow-up icono-carga-documentos" aria-hidden="true"></i>
                                <p>Arrastra y suelta tus archivos aquí</p>
                                <span class="separador-documentos">o</span>
                                <button type="button" id="btn-seleccionar-documentos">Seleccionar archivos</button>
                                <input type="file" id="documentos-adopcion" name="documentos[]"
                                    accept=".pdf,.jpg,.jpeg,.png" multiple hidden>
                                <p class="nota-documentos">Formatos permitidos: PDF, JPG y PNG. Máximo 3 archivos de 5
                                    MB cada uno. Es opcional.</p>
                            </div>
                            <ul class="lista-documentos" id="lista-documentos" aria-live="polite"></ul>
                        </fieldset>
                    </div>

                    <!-- ETAPA 4: RESUMEN Y CONFIRMACION -->
                    <div class="contenido-etapa-formulario" data-etapa="4" hidden>
                        <section class="resumen-solicitud" aria-labelledby="titulo-resumen">
                            <div class="encabezado-resumen">
                                <span class="icono-resumen"><i class="fa-solid fa-clipboard-check"
                                        aria-hidden="true"></i></span>
                                <div>
                                    <h3 id="titulo-resumen">Revisa tu solicitud</h3>
                                    <p>Verifica que tus datos estén correctos antes de continuar.</p>
                                </div>
                            </div>

                            <div class="grupo-resumen">
                                <h4><i class="fa-regular fa-user" aria-hidden="true"></i> Información personal</h4>
                                <div class="lista-resumen">
                                    <div class="dato-resumen"><span>Nombre completo</span><strong
                                            id="resumen-nombre">—</strong></div>
                                    <div class="dato-resumen"><span>Correo electrónico</span><strong
                                            id="resumen-correo">—</strong></div>
                                    <div class="dato-resumen"><span>Teléfono</span><strong
                                            id="resumen-telefono">—</strong></div>
                                    <div class="dato-resumen"><span>Documento</span><strong
                                            id="resumen-documento">—</strong></div>
                                </div>
                            </div>

                            <div class="grupo-resumen">
                                <h4><i class="fa-solid fa-house" aria-hidden="true"></i> Tu hogar</h4>
                                <div class="lista-resumen">
                                    <div class="dato-resumen"><span>Comuna</span><strong id="resumen-comuna">—</strong>
                                    </div>
                                    <div class="dato-resumen"><span>Sector o barrio</span><strong
                                            id="resumen-barrio">—</strong></div>
                                    <div class="dato-resumen"><span>Dirección</span><strong
                                            id="resumen-direccion">—</strong></div>
                                </div>
                            </div>

                            <div class="grupo-resumen">
                                <h4><i class="fa-solid fa-people-roof" aria-hidden="true"></i> Familia y vivienda</h4>
                                <div class="lista-resumen">
                                    <div class="dato-resumen"><span>Ciudad</span><strong id="resumen-ciudad">—</strong></div>
                                    <div class="dato-resumen"><span>Tipo de vivienda</span><strong id="resumen-tipo-vivienda">—</strong></div>
                                    <div class="dato-resumen"><span>Tenencia</span><strong id="resumen-tenencia">—</strong></div>
                                    <div class="dato-resumen"><span>Con quién vive</span><strong id="resumen-convivientes">—</strong></div>
                                    <div class="dato-resumen"><span>Alergias o bebés</span><strong id="resumen-alergias">—</strong></div>
                                    <div class="dato-resumen"><span>Convivencia confirmada</span><strong id="resumen-convivencia">—</strong></div>
                                    <div class="dato-resumen"><span>Autorización para mascotas</span><strong id="resumen-autorizacion">—</strong></div>
                                    <div class="dato-resumen"><span>Acuerdo familiar</span><strong id="resumen-acuerdo">—</strong></div>
                                    <div class="dato-resumen"><span>Niños y edades</span><strong id="resumen-ninos">—</strong></div>
                                    <div class="dato-resumen"><span>Espacios seguros</span><strong id="resumen-espacios">—</strong></div>
                                    <div class="dato-resumen"><span>Redes sociales</span><strong id="resumen-redes">—</strong></div>
                                </div>
                            </div>

                            <div class="grupo-resumen">
                                <h4><i class="fa-regular fa-star" aria-hidden="true"></i> Motivación</h4>
                                <p class="texto-resumen-motivacion" id="resumen-motivacion">—</p>
                            </div>

                            <div class="grupo-resumen">
                                <h4><i class="fa-solid fa-paperclip" aria-hidden="true"></i> Documentos adjuntos</h4>
                                <p id="resumen-identidad">Cédula sin seleccionar</p>
                                <p id="resumen-recibo">Recibo sin seleccionar</p>
                                <p id="resumen-documentos">No adjuntaste documentos</p>
                            </div>
                        </section>

                        <div class="aviso-confirmacion-final">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            <p>Al continuar podrás revisar y aceptar los términos y la política de privacidad.</p>
                        </div>
                    </div>

                    <!-- CONTROLES DE NAVEGACION -->
                    <div class="acciones-formulario">
                        <button type="button" class="boton-cancelar-solicitud" id="btn-cancelar">
                            Cancelar
                        </button>

                        <!-- Enlace de texto para regresar; no es un segundo boton -->
                        <a href="#" class="enlace-anterior-paso" id="btn-anterior" hidden>
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            Anterior
                        </a>

                        <!-- Unico boton principal para avanzar -->
                        <button type="button" class="boton-continuar-siguiente-paso" id="btn-continuar">
                            Siguiente
                        </button>
                    </div>
                </form>
                <?php endif; ?>
                <div class="mensaje-confidencialidad-datos">
                    <i class="fa-solid fa-lock icono-1"></i>
                    <p>
                        Toda la información brindada será tratada con absoluta
                        confidencialidad y <br> utilizada únicamente para el proceso de adopción.
                    </p>
                    <i class="fa-solid fa-shield icono-2"></i>
                    <i class="fa-solid fa-check icono-3"></i>
                </div>

            </section>

            <section class="pasos-siguientes-adopcion" aria-labelledby="titulo-pasos-adopcion">

                <div class="encabezado-pasos-adopcion">
                    <span class="icono-encabezado-pasos" aria-hidden="true">
                        <i class="fa-solid fa-route"></i>
                    </span>

                    <div>
                        <h3 id="titulo-pasos-adopcion">
                            ¿Qué sucede después de solicitar la adopción?
                        </h3>
                        <p>Estas son las etapas generales que puedes esperar durante el proceso.</p>
                    </div>
                </div>

                <ol class="lista-pasos-adopcion">

                    <li>
                        <span class="icono-paso-adopcion">
                            <i class="fa-solid fa-inbox"></i>
                        </span>
                        <span class="numero-paso-adopcion">Paso 01</span>
                        <div class="contenido-paso-adopcion">
                            <h4>Recibimos tu solicitud</h4>
                            <p>Registramos la información que compartiste.</p>
                        </div>
                    </li>

                    <li>
                        <span class="icono-paso-adopcion">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </span>
                        <span class="numero-paso-adopcion">Paso 02</span>
                        <div class="contenido-paso-adopcion">
                            <h4>Revisamos tu información</h4>
                            <p>Verificamos los datos de tu solicitud.</p>
                        </div>
                    </li>

                    <li>
                        <span class="icono-paso-adopcion">
                            <i class="fa-solid fa-phone-volume"></i>
                        </span>
                        <span class="numero-paso-adopcion">Paso 03</span>
                        <div class="contenido-paso-adopcion">
                            <h4>Nos comunicamos contigo</h4>
                            <p>Te contactaremos para continuar el proceso.</p>
                        </div>
                    </li>

                    <li>
                        <span class="icono-paso-adopcion">
                            <i class="fa-solid fa-handshake"></i>
                        </span>
                        <span class="numero-paso-adopcion">Paso 04</span>
                        <div class="contenido-paso-adopcion">
                            <h4>Coordinamos el encuentro</h4>
                            <p>Si la solicitud avanza, acordaremos el siguiente paso para conocer a <?= $escaparAdopcion($mascotaSolicitud['nombre']) ?>.</p>
                        </div>
                    </li>

                </ol>
            </section>

        </section>

    </main>
    <?php endif; ?>
    <?php require __DIR__ . "/../includes/footer_monpet.php"; ?>
    <script src="../js/solicitud-adopcion-js/ubicacion-adopcion.js" defer></script>
    <script src="../js/solicitud-adopcion-js/formulario-adopcion.js" defer></script>
    <script src="../js/favoritos_mascotas.js" defer></script>
</body>

</html>
