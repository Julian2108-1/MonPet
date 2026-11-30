<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$monpetTieneSesion = trim((string) ($_SESSION['documento_usuario'] ?? '')) !== '';
$monpetNombreUsuario = trim((string) ($_SESSION['nombres'] ?? '') . ' ' . (string) ($_SESSION['apellidos'] ?? ''));
$nombreUsuario = $monpetNombreUsuario;
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
          <input type="hidden" id="pet-type-filter" name="tipo" value="">

          <!-- Filtro: Tipo de mascota -->
          <div class="filter-group">
            <label class="filter-label">Tipo de mascota</label>
            <div class="pet-type-selector">
              <button type="button" class="type-btn active" data-type="perros">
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
              <input type="checkbox" name="gender[]" value="macho">
              <span class="checkmark"></span>
              Macho
            </label>
            <label class="checkbox-container">
              <input type="checkbox" name="gender[]" value="hembra">
              <span class="checkmark"></span>
              Hembra
            </label>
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
              <option value="" disabled selected>Selecciona un barrio de Soacha</option>
              <option value="compartir">Compartir</option>
              <option value="ciudad-latina">Ciudad Latina</option>
              <option value="ducales">Ducales</option>
              <option value="danubio">Danubio</option>
              <option value="el-carmen">El Carmen</option>
              <option value="leon-xiii">León XIII</option>
              <option value="olivos">Olivos</option>
              <option value="ciudadela-sucre">Ciudadela Sucre</option>
              <option value="luis-carlos-galan">Luis Carlos Galán</option>
              <option value="la-florida">La Florida</option>
              <option value="la-pradera">La Pradera</option>
              <option value="san-nicolas">San Nicolás</option>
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
          <span class="results-count" id="results-count"><strong>8</strong> mascotas disponibles</span>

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

          <!-- PHP_PET_CARDS_START -->
          <!-- TARJETA 1: Buddy -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1552053831-71594a27632d?w=400&auto=format&fit=crop"
                alt="Buddy - Labrador Retriever">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Buddy</h3>
                <span class="gender-icon male"><i class="fa-solid fa-mars"></i></span>
              </div>
              <p class="pet-breed">Labrador Retriever</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 2 años</span>
                <span><i class="fa-solid fa-paw"></i> Grande</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> Compartir, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 2: Luna -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=400&auto=format&fit=crop"
                alt="Luna - Gato doméstico">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Luna</h3>
                <span class="gender-icon female"><i class="fa-solid fa-venus"></i></span>
              </div>
              <p class="pet-breed">Gato doméstico</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 1 año</span>
                <span><i class="fa-solid fa-paw"></i> Mediano</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> Ciudad Latina, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 3: Max -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=400&auto=format&fit=crop"
                alt="Max - Criollo">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Max</h3>
                <span class="gender-icon male"><i class="fa-solid fa-mars"></i></span>
              </div>
              <p class="pet-breed">Criollo</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 3 años</span>
                <span><i class="fa-solid fa-paw"></i> Grande</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> Ciudadela Sucre, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 4: Mía -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1533738363-b7f9aef128ce?w=400&auto=format&fit=crop"
                alt="Mía - Gata doméstica">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Mía</h3>
                <span class="gender-icon female"><i class="fa-solid fa-venus"></i></span>
              </div>
              <p class="pet-breed">Gata doméstica</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 8 meses</span>
                <span><i class="fa-solid fa-paw"></i> Pequeño</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> León XIII, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 5: Rocky -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=400&auto=format&fit=crop"
                alt="Rocky - Pastor Alemán">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Rocky</h3>
                <span class="gender-icon male"><i class="fa-solid fa-mars"></i></span>
              </div>
              <p class="pet-breed">Pastor Alemán</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 4 meses</span>
                <span><i class="fa-solid fa-paw"></i> Mediano</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> Ducales, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 6: Nala -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=400&auto=format&fit=crop"
                alt="Nala - Gato doméstico">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Nala</h3>
                <span class="gender-icon female"><i class="fa-solid fa-venus"></i></span>
              </div>
              <p class="pet-breed">Gato doméstico</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 2 años</span>
                <span><i class="fa-solid fa-paw"></i> Mediano</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> La Florida, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 7: Toby -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=400&auto=format&fit=crop"
                alt="Toby - Criollo">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Toby</h3>
                <span class="gender-icon male"><i class="fa-solid fa-mars"></i></span>
              </div>
              <p class="pet-breed">Criollo</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 1 año</span>
                <span><i class="fa-solid fa-paw"></i> Mediano</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> San Nicolás, Soacha</p>
            </div>
          </article>

          <!-- TARJETA 8: Simba -->
          <article class="pet-card">
            <div class="card-image-container">
              <img src="https://images.unsplash.com/photo-1574158622682-e40e69881006?w=400&auto=format&fit=crop"
                alt="Simba - Gato doméstico">
              <span class="status-badge">Disponible</span>
              <button class="favorite-btn" aria-label="Guardar en favoritos"><i
                  class="fa-regular fa-heart"></i></button>
            </div>
            <div class="card-content">
              <div class="pet-title">
                <h3>Simba</h3>
                <span class="gender-icon male"><i class="fa-solid fa-mars"></i></span>
              </div>
              <p class="pet-breed">Gato doméstico</p>
              <div class="pet-details">
                <span><i class="fa-regular fa-calendar"></i> 3 meses</span>
                <span><i class="fa-solid fa-paw"></i> Pequeño</span>
              </div>
              <p class="pet-location"><i class="fa-solid fa-location-dot"></i> Danubio, Soacha</p>
            </div>
          </article>

          <!-- PHP_PET_CARDS_END -->
        </div>

        <p id="empty-state" class="empty-state" hidden>No encontramos mascotas con esos filtros. Prueba cambiando tu búsqueda.</p>

        <!-- Paginación inferior -->
        <div class="pagination">
          <button class="page-btn nav-btn" type="button" disabled aria-label="Página anterior"><i class="fa-solid fa-chevron-left"></i></button>
          <button class="page-btn active" type="button" aria-current="page">1</button>
          <button class="page-btn nav-btn" type="button" disabled aria-label="Página siguiente"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
      </section>

    </div>
  </main>

  <!-- ========================================== -->
  <!-- PIE DE PÁGINA (FOOTER)                    -->
  <!-- ========================================== -->
  <script src="../js/script_catalogo_mascotas.js" defer></script>
<?php require __DIR__ . '/../includes/footer_monpet.php'; ?>

  <!-- Script JS al final para no bloquear la carga visual -->
</body>

</html>
