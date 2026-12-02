<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../db/conexion.php';
require_once __DIR__ . '/../includes/favoritos_mascotas.php';
require_once __DIR__ . '/../includes/mascotas_vista.php';

$documentoCatalogo = trim((string) ($_SESSION['documento_usuario'] ?? ''));
$escaparCatalogo = static fn($dato): string => htmlspecialchars((string) ($dato ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$tokenFavoritosCatalogo = (string) ($_SESSION['csrf_token_favoritos'] ?? '');
$tipoCatalogo = isset($_GET['tipo']) && in_array($_GET['tipo'], ['perros', 'gatos'], true) ? $_GET['tipo'] : '';
$tamanosCatalogo = $_GET['size'] ?? [];
if (!is_array($tamanosCatalogo)) $tamanosCatalogo = [];
$tamanosCatalogo = array_values(array_intersect(array_map('strval', $tamanosCatalogo), ['pequeno', 'mediano', 'grande']));
$minimoEdadCatalogo = filter_var($_GET['edad_min'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10]]);
$maximoEdadCatalogo = filter_var($_GET['edad_max'] ?? 10, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10]]);
$minimoEdadCatalogo = $minimoEdadCatalogo === false ? 0 : $minimoEdadCatalogo;
$maximoEdadCatalogo = $maximoEdadCatalogo === false ? 10 : $maximoEdadCatalogo;
if ($minimoEdadCatalogo > $maximoEdadCatalogo) $minimoEdadCatalogo = $maximoEdadCatalogo;
$ciudadCatalogo = isset($_GET['city']) && is_string($_GET['city']) ? trim(substr($_GET['city'], 0, 100)) : '';
$ordenCatalogo = isset($_GET['orden']) && in_array($_GET['orden'], ['recientes', 'antiguos', 'nombre'], true) ? $_GET['orden'] : 'recientes';
$mascotasCatalogo = [];
$totalMascotasCatalogo = 0;
$paginaCatalogo = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$paginaCatalogo = $paginaCatalogo === false ? 1 : $paginaCatalogo;
$mascotasPorPagina = 12;
$paginasCatalogo = 1;
$ciudadesCatalogo = [];
$errorCatalogo = false;
$estadoFavoritosCatalogo = monpetCargarEstadosMascotas($conexion, $documentoCatalogo);

try {
    $resultadoCiudades = $conexion->query("SELECT DISTINCT TRIM(ciudad) AS ciudad FROM refugio WHERE ciudad IS NOT NULL AND TRIM(ciudad) <> '' ORDER BY ciudad");
    while ($filaCiudad = $resultadoCiudades->fetch_assoc()) $ciudadesCatalogo[] = (string) $filaCiudad['ciudad'];
    $resultadoCiudades->free();

    $condiciones = ["LOWER(TRIM(m.estado)) = 'disponible'"];
    $parametros = [];
    $tiposParametros = '';
    if ($tipoCatalogo !== '') {
        $condiciones[] = 'LOWER(e.nombre) LIKE ?';
        $parametros[] = $tipoCatalogo === 'gatos' ? '%gat%' : '%perr%';
        $tiposParametros .= 's';
    }
    if ($tamanosCatalogo) {
        $marcadoresTamanos = implode(', ', array_fill(0, count($tamanosCatalogo), '?'));
        $condiciones[] = "LOWER(REPLACE(m.tamano, 'ñ', 'n')) IN ($marcadoresTamanos)";
        foreach ($tamanosCatalogo as $tamanoCatalogo) $parametros[] = $tamanoCatalogo;
        $tiposParametros .= str_repeat('s', count($tamanosCatalogo));
    }
    if ($ciudadCatalogo !== '') {
        $condiciones[] = 'LOWER(TRIM(ref.ciudad)) = LOWER(TRIM(?))';
        $parametros[] = $ciudadCatalogo;
        $tiposParametros .= 's';
    }
    if (array_key_exists('edad_min', $_GET) && $minimoEdadCatalogo > 0) {
        $condiciones[] = 'm.fecha_nacimiento IS NOT NULL AND TIMESTAMPDIFF(YEAR, m.fecha_nacimiento, CURDATE()) >= ?';
        $parametros[] = $minimoEdadCatalogo;
        $tiposParametros .= 'i';
    }
    if (array_key_exists('edad_max', $_GET) && $maximoEdadCatalogo < 10) {
        $condiciones[] = 'm.fecha_nacimiento IS NOT NULL AND TIMESTAMPDIFF(YEAR, m.fecha_nacimiento, CURDATE()) <= ?';
        $parametros[] = $maximoEdadCatalogo;
        $tiposParametros .= 'i';
    }
    $desdeSql = ' FROM mascota AS m
                  LEFT JOIN raza AS r ON r.raza_id = m.raza_id
                  LEFT JOIN especie AS e ON e.id_especie = r.id_especie
                  LEFT JOIN refugio AS ref ON ref.nit = m.nit
                  WHERE ' . implode(' AND ', $condiciones);
    $consultaConteoCatalogo = $conexion->prepare('SELECT COUNT(*)' . $desdeSql);
    if ($parametros) {
        $argumentosConteo = [$tiposParametros];
        foreach ($parametros as &$parametroConteo) $argumentosConteo[] = &$parametroConteo;
        call_user_func_array([$consultaConteoCatalogo, 'bind_param'], $argumentosConteo);
        unset($parametroConteo);
    }
    $consultaConteoCatalogo->execute();
    $consultaConteoCatalogo->bind_result($totalMascotasCatalogo);
    $consultaConteoCatalogo->fetch();
    $consultaConteoCatalogo->close();
    $paginasCatalogo = max(1, (int) ceil($totalMascotasCatalogo / $mascotasPorPagina));
    $paginaCatalogo = min($paginaCatalogo, $paginasCatalogo);
    $offsetCatalogo = ($paginaCatalogo - 1) * $mascotasPorPagina;

    $ordenSql = [
        'recientes' => 'm.fecha_ingreso DESC, m.mascota_id DESC',
        'antiguos' => 'm.fecha_ingreso ASC, m.mascota_id ASC',
        'nombre' => 'm.nombre ASC, m.mascota_id ASC',
    ][$ordenCatalogo];
    $sqlCatalogo = 'SELECT m.mascota_id, m.nombre, m.foto, m.tamano, m.fecha_nacimiento, m.fecha_ingreso,
                           m.estado, r.nombre AS raza, e.nombre AS especie, ref.ciudad
                    ' . $desdeSql . ' ORDER BY ' . $ordenSql . ' LIMIT ? OFFSET ?';
    $consultaCatalogo = $conexion->prepare($sqlCatalogo);
    $parametrosConsultaCatalogo = $parametros;
    $parametrosConsultaCatalogo[] = $mascotasPorPagina;
    $parametrosConsultaCatalogo[] = $offsetCatalogo;
    $tiposConsultaCatalogo = $tiposParametros . 'ii';
    if ($parametrosConsultaCatalogo) {
        $argumentos = [$tiposConsultaCatalogo];
        foreach ($parametrosConsultaCatalogo as &$parametro) $argumentos[] = &$parametro;
        call_user_func_array([$consultaCatalogo, 'bind_param'], $argumentos);
        unset($parametro);
    }
    $consultaCatalogo->execute();
    $consultaCatalogo->bind_result($idFila, $nombreFila, $fotoFila, $tamanoFila, $nacimientoFila, $ingresoFila, $estadoFila, $razaFila, $especieFila, $ciudadFila);
    while ($consultaCatalogo->fetch()) {
        $mascotasCatalogo[] = [
            'id' => (int) $idFila, 'nombre' => $nombreFila, 'foto' => $fotoFila, 'tamano' => $tamanoFila,
            'nacimiento' => $nacimientoFila, 'ingreso' => $ingresoFila, 'estado' => $estadoFila,
            'raza' => $razaFila, 'especie' => $especieFila, 'ciudad' => $ciudadFila,
        ];
    }
    $consultaCatalogo->close();
} catch (Throwable $error) {
    error_log('MonPet catálogo: no se pudo cargar el listado: ' . $error->getMessage());
    $errorCatalogo = true;
    $mascotasCatalogo = [];
}
$tipoSeleccionadoCatalogo = $tipoCatalogo;
$nombreUsuario = trim((string) ($_SESSION['nombres'] ?? '') . ' ' . (string) ($_SESSION['apellidos'] ?? ''));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-favoritos" content="<?= $escaparCatalogo($tokenFavoritosCatalogo) ?>">
  <title>MonPet - Catálogo de Mascotas</title>
  <link rel="stylesheet" href="../css/estilo_catalogo_mascotas.css?v=20261201-monpet-reference">
  <!-- Hoja de estilos principal -->
  <!-- Carga de iconos SVG simples usando la librería FontAwesome (opcional para renderizar íconos) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

  <header>
    <div class="contenedor-logo">
        <a href="../index.php" aria-label="Ir al inicio de MonPet">
            <div class="icono-logo"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
            <div class="texto-logo">
                <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
                <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart" aria-hidden="true"></i></p>
            </div>
        </a>
    </div>
    <?php
    $monpetVisitanteAccionesComoBotones = true;
    require __DIR__ . '/../includes/menu_horizontal.php';
    require __DIR__ . '/../includes/acciones_usuario.php';
    ?>
</header>

  


  <!-- ========================================== -->
  <!-- CONTENIDO PRINCIPAL (MAIN)                 -->
  <!-- ========================================== -->
  <main class="main-content">

    <!-- Migas de pan (Breadcrumbs) para guiar la navegación del usuario -->
    <nav class="breadcrumbs" aria-label="Migas de pan">
      <a href="../index.php"><i class="fa-solid fa-house"></i> Inicio</a>
      <span aria-hidden="true">/</span>
      <a href="catalogo_mascotas.php">Adopción</a>
      <span aria-hidden="true">/</span>
      <span class="current" aria-current="page">Catálogo de mascotas</span>
    </nav>

    <!-- Sección del Encabezado de la página y Banner Promocional -->
    <section class="page-header-section">
      <div class="page-title-container">
        <div class="title-icon">
          <i class="fa-solid fa-paw"></i>
        </div>
        <div>
          <h2>Catálogo de mascotas</h2>
          <p>Encuentra a tu nuevo mejor amigo</p>
        </div>
      </div>

      <!-- Banner promocional de adopción -->
      <div class="banner-card">
        <div class="banner-images">
          <img src="https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=150&auto=format&fit=crop"
            alt="Perro feliz">
          <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=150&auto=format&fit=crop"
            alt="Gato doméstico">
        </div>
        <div class="banner-text">
          <h3>Adopta, no compres <i class="fa-solid fa-heart"></i></h3>
          <p>Miles de mascotas esperan por un hogar lleno de amor.</p>
        </div>
        <div class="banner-watermark">
          <i class="fa-solid fa-paw"></i>
        </div>
      </div>
    </section>

    <!-- Contenedor general que divide Filtros (Izquierda) y Catálogo (Derecha) -->
    <div class="catalog-layout">

      <!-- ========================================== -->
      <!-- PANEL LATERAL DE FILTROS                   -->
      <!-- ========================================== -->
      <aside class="filters-sidebar">
        <div class="filters-header">
          <h3><i class="fa-solid fa-sliders"></i> Filtros</h3>
          <button id="clear-filters-btn" class="clear-btn">Limpiar todo</button>
        </div>

        <form id="filters-form" action="catalogo_mascotas.php" method="get">
          <input type="hidden" id="pet-type-filter" name="tipo" value="<?= $escaparCatalogo($tipoSeleccionadoCatalogo) ?>">

          <!-- Filtro: Tipo de mascota -->
          <div class="filter-group">
            <label class="filter-label">Tipo de mascota</label>
            <div class="pet-type-selector">
              <button type="button" class="type-btn" data-type="perros" aria-pressed="false">
                <i class="fa-solid fa-dog"></i> Perros
              </button>
              <button type="button" class="type-btn" data-type="gatos">
                <i class="fa-solid fa-cat"></i> Gatos
              </button>
            </div>
          </div>

          <!-- Filtro: Tamaño -->
          <div class="filter-group">
            <label class="filter-label">Tamaño</label>
            <label class="checkbox-container">
              <input type="checkbox" name="size[]" value="pequeno">
              <span class="checkmark"></span>
              Pequeño
            </label>
            <label class="checkbox-container">
              <input type="checkbox" name="size[]" value="mediano">
              <span class="checkmark"></span>
              Mediano
            </label>
            <label class="checkbox-container">
              <input type="checkbox" name="size[]" value="grande">
              <span class="checkmark"></span>
              Grande
            </label>
          </div>

          <!-- Filtro: Sexo -->
          <div class="filter-group">
            <label class="filter-label">Sexo</label>
            <label class="checkbox-container">
              <input type="checkbox" disabled>
              <span class="checkmark"></span>
              Macho
            </label>
            <label class="checkbox-container">
              <input type="checkbox" disabled>
              <span class="checkmark"></span>
              Hembra
            </label>
            <small>El registro de mascotas no incluye sexo.</small>
          </div>

          <!-- Filtro: Rango de Edad -->
          <div class="filter-group">
            <label class="filter-label">Edad</label>
            <div class="range-slider">
              <input type="range" min="0" max="10" value="0" name="edad_min" class="slider age-min" id="ageMin" aria-label="Edad mínima">
              <input type="range" min="0" max="10" value="10" name="edad_max" class="slider age-max" id="ageRange" aria-label="Edad máxima">
              <div class="range-labels">
                <span id="age-min-label">0 meses</span>
                <span id="age-max-label">10+ años</span>
              </div>
            </div>
          </div>

          <!-- Filtro: Ubicación -->
          <div class="filter-group">
            <label class="filter-label">Ubicación</label>
            <select class="select-input" id="city-filter" name="city">
              <option value="" <?= $ciudadCatalogo === '' ? 'selected' : '' ?>>Todas las ciudades</option>
              <?php foreach ($ciudadesCatalogo as $ciudadOpcionCatalogo): ?>
                <option value="<?= $escaparCatalogo($ciudadOpcionCatalogo) ?>" <?= $ciudadCatalogo === $ciudadOpcionCatalogo ? 'selected' : '' ?>><?= $escaparCatalogo($ciudadOpcionCatalogo) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Botón de aplicar filtros -->
          <button type="submit" class="apply-filters-btn">
            <i class="fa-solid fa-magnifying-glass"></i> Aplicar filtros
          </button>
        </form>
      </aside>

      <!-- ========================================== -->
      <!-- SECCIÓN DEL CATÁLOGO DE TARJETAS          -->
      <!-- ========================================== -->
      <section class="pets-catalog">

        <!-- Barra superior de resultados y ordenamiento -->
        <div class="catalog-top-bar">
          <span class="results-count" id="results-count"><strong><?= (int) $totalMascotasCatalogo ?></strong> <?= (int) $totalMascotasCatalogo === 1 ? 'mascota disponible' : 'mascotas disponibles' ?></span>

          <div class="sort-and-view">
            <label for="sort">Ordenar por:</label>
            <select id="sort" class="select-input sort-select" aria-label="Ordenar mascotas">
              <option value="recientes">Más recientes</option>
              <option value="antiguos">Más antiguos</option>
              <option value="nombre">Por nombre</option>
            </select>

            <!-- Toggle de vista (Grilla vs Lista) -->
            <div class="view-toggle">
              <button class="view-btn active" title="Vista en cuadrícula"><i
                  class="fa-solid fa-border-all"></i></button>
              <button class="view-btn" title="Vista en lista"><i class="fa-solid fa-list"></i></button>
            </div>
          </div>
        </div>

        <!-- Grilla que contiene las tarjetas de mascotas -->
        <div class="pets-grid" id="pets-grid">

          <?php foreach ($mascotasCatalogo as $mascotaCatalogo): ?>
            <?php
              $idMascotaCatalogo = (int) $mascotaCatalogo['id'];
              $nombreMascotaCatalogo = trim((string) $mascotaCatalogo['nombre']);
              $especieMascotaCatalogo = trim((string) ($mascotaCatalogo['especie'] ?? ''));
              $razaMascotaCatalogo = trim((string) ($mascotaCatalogo['raza'] ?? '')) ?: 'Raza no registrada';
              $tamanoMascotaCatalogo = trim((string) ($mascotaCatalogo['tamano'] ?? '')) ?: 'Tamaño no registrado';
              $ciudadMascotaCatalogo = trim((string) ($mascotaCatalogo['ciudad'] ?? '')) ?: 'Ubicación no registrada';
              $fotoMascotaCatalogo = monpetUrlFotoMascota((string) ($mascotaCatalogo['foto'] ?? ''), '../');
              $estadoFavoritoCatalogo = $estadoFavoritosCatalogo[$idMascotaCatalogo] ?? ['marcado' => false, 'cantidad' => 0];
              $edadMascotaCatalogo = monpetEdadMascota($mascotaCatalogo['nacimiento'] ?? null);
              $tipoMascotaCatalogo = preg_match('/gat/i', $especieMascotaCatalogo) ? 'gatos' : 'perros';
              $tamanoNormalizadoCatalogo = function_exists('mb_strtolower') ? mb_strtolower($tamanoMascotaCatalogo, 'UTF-8') : strtolower($tamanoMascotaCatalogo);
              if (str_contains($tamanoNormalizadoCatalogo, 'peque')) $tamanoNormalizadoCatalogo = 'pequeno';
              elseif (str_contains($tamanoNormalizadoCatalogo, 'median')) $tamanoNormalizadoCatalogo = 'mediano';
              elseif (str_contains($tamanoNormalizadoCatalogo, 'grand')) $tamanoNormalizadoCatalogo = 'grande';
              else $tamanoNormalizadoCatalogo = '';
            ?>
            <article class="pet-card" data-tarjeta-mascota data-mascota-url="informacion_mascota.php?id=<?= $idMascotaCatalogo ?>" role="link" tabindex="0" aria-label="Ver información de <?= $escaparCatalogo($nombreMascotaCatalogo) ?>" data-name="<?= $escaparCatalogo($nombreMascotaCatalogo) ?>" data-type="<?= $escaparCatalogo($tipoMascotaCatalogo) ?>" data-size="<?= $escaparCatalogo($tamanoNormalizadoCatalogo) ?>">
              <div class="card-image-container">
                <a href="informacion_mascota.php?id=<?= $idMascotaCatalogo ?>" aria-label="Ver información de <?= $escaparCatalogo($nombreMascotaCatalogo) ?>">
                  <?php if ($fotoMascotaCatalogo): ?>
                    <img src="<?= $escaparCatalogo($fotoMascotaCatalogo) ?>" alt="Foto de <?= $escaparCatalogo($nombreMascotaCatalogo) ?>">
                  <?php else: ?>
                    <span class="foto-mascota-vacia" role="img" aria-label="Mascota sin fotografía"><i class="fa-solid fa-paw" aria-hidden="true"></i></span>
                  <?php endif; ?>
                </a>
                <span class="status-badge"><?= $escaparCatalogo($mascotaCatalogo['estado'] ?: 'Disponible') ?></span>
                <button type="button" class="favorite-btn" data-favorito-mascota data-mascota-id="<?= $idMascotaCatalogo ?>" data-marcado="<?= $estadoFavoritoCatalogo['marcado'] ? '1' : '0' ?>" data-cantidad="<?= (int) $estadoFavoritoCatalogo['cantidad'] ?>" data-autenticado="<?= $documentoCatalogo !== '' ? '1' : '0' ?>" aria-pressed="<?= $estadoFavoritoCatalogo['marcado'] ? 'true' : 'false' ?>" aria-label="Agregar <?= $escaparCatalogo($nombreMascotaCatalogo) ?> a favoritos"><i class="fa-regular fa-heart" aria-hidden="true"></i></button>
              </div>
              <div class="card-content">
                <div class="pet-title">
                  <h3><a href="informacion_mascota.php?id=<?= $idMascotaCatalogo ?>"><?= $escaparCatalogo($nombreMascotaCatalogo) ?></a></h3>
                  <span class="gender-icon" aria-label="<?= $escaparCatalogo($especieMascotaCatalogo ?: 'Especie no registrada') ?>"><i class="fa-solid <?= $tipoMascotaCatalogo === 'gatos' ? 'fa-cat' : 'fa-dog' ?>" aria-hidden="true"></i></span>
                </div>
                <p class="pet-breed"><?= $escaparCatalogo($razaMascotaCatalogo) ?></p>
                <div class="pet-details">
                  <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= $escaparCatalogo($edadMascotaCatalogo) ?></span>
                  <span><i class="fa-solid fa-paw" aria-hidden="true"></i> <?= $escaparCatalogo($tamanoMascotaCatalogo) ?></span>
                </div>
                <p class="pet-location"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $escaparCatalogo($ciudadMascotaCatalogo) ?></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <p id="empty-state" class="empty-state" <?= $mascotasCatalogo ? 'hidden' : '' ?>><?= $errorCatalogo ? 'No se pudieron cargar las mascotas en este momento.' : 'No hay mascotas disponibles con los filtros seleccionados.' ?></p>

        <!-- Paginación inferior -->
        <nav class="pagination" aria-label="Paginación del catálogo">
          <?php if ($paginaCatalogo > 1): ?>
            <a class="page-btn nav-btn" aria-label="Página anterior" href="?<?= $escaparCatalogo(http_build_query(array_merge($_GET, ['page' => $paginaCatalogo - 1]))) ?>"><i class="fa-solid fa-chevron-left"></i></a>
          <?php else: ?><span class="page-btn nav-btn" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i></span><?php endif; ?>
          <?php for ($paginaNumero = max(1, $paginaCatalogo - 2); $paginaNumero <= min($paginasCatalogo, $paginaCatalogo + 2); $paginaNumero++): ?>
            <?php if ($paginaNumero === $paginaCatalogo): ?><span class="page-btn active" aria-current="page"><?= $paginaNumero ?></span><?php else: ?><a class="page-btn" href="?<?= $escaparCatalogo(http_build_query(array_merge($_GET, ['page' => $paginaNumero]))) ?>"><?= $paginaNumero ?></a><?php endif; ?>
          <?php endfor; ?>
          <?php if ($paginaCatalogo < $paginasCatalogo): ?>
            <a class="page-btn nav-btn" aria-label="Página siguiente" href="?<?= $escaparCatalogo(http_build_query(array_merge($_GET, ['page' => $paginaCatalogo + 1]))) ?>"><i class="fa-solid fa-chevron-right"></i></a>
          <?php else: ?><span class="page-btn nav-btn" aria-disabled="true"><i class="fa-solid fa-chevron-right"></i></span><?php endif; ?>
        </nav>
      </section>

    </div>
  </main>

  <!-- ========================================== -->
  <!-- PIE DE PÁGINA (FOOTER)                    -->
  <!-- ========================================== -->
  <script src="../js/script_catalogo_mascotas.js?v=20261130-ficha" defer></script>
  <script src="../js/favoritos_mascotas.js" defer></script>
<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

  <!-- Script JS al final para no bloquear la carga visual -->
</body>

</html>
