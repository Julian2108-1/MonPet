<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
$tokenInicioSesion = $_SESSION['csrf_inicio_sesion'] ??= bin2hex(random_bytes(32));
$mensajeInicioSesion = (string) ($_SESSION['flash_inicio_sesion'] ?? '');
unset($_SESSION['flash_inicio_sesion']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>MonPet - Iniciar Sesión</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="stylesheet" href="../css/estilo_inicio_sesion.css?v=20261128-4" />
  <link rel="stylesheet" href="../css/componentes_compartidos.css" />
  <link rel="stylesheet" href="../css/footer_compartido.css" />
</head>

<body>
  <header>
    <div class="contenedor-logo">
      <a href="../index.php" aria-label="Ir al inicio de MonPet">
        <div class="icono-logo">
          <i class="fa-solid fa-paw" aria-hidden="true"></i>
        </div>
        <div class="texto-logo">
          <h1><span class="texto-titulo-1">Mon</span><span class="texto-titulo-2">Pet</span></h1>
          <p class="slogan-banner">Amor que cambia vidas <i class="fa-solid fa-heart" aria-hidden="true"></i></p>
        </div>
      </a>
    </div>
    <div class="accion-navegacion" aria-label="Acciones de navegación">
      <a href="../index.php" class="boton-secundario"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio</a>
      <a href="registrarse.php" class="boton-secundario-reg">Registrarse</a>
    </div>
  </header>
  
  <main class="contenedor-principal">

      <section class="seccion-izq">

        <div class="contenido-izq">
          <h1 class="titulo-izq">Bienvenido<i class="fa-regular fa-heart"></i><br>a <span>Mon</span><span>Pet</span></h1>
          <p class="subtitulo-izq">
            Inicia sesión para continuar ayudando <br>a mas mascotas y ser parte del cambio.
          </p>
          <div class="imagen-bienvenida">
            <img src="../img/fondo_2.png" alt="Mascotas">
          </div>
          <div class="informacion-izq">
              <i class="fa-solid fa-paw icono-inicio"></i>
            <p>Cada pequeño acto de amor <br>puede cambiar una vida. <i class="fa-solid fa-heart"></i></p>
          </div>
          <div class="onda-izq">
            <img src="../img/fondo_onda_2.png" alt="Onda_imagen">
          </div>
          <div class="fondo-onda"></div>
        </div>
      </section>

      <section class="seccion-formulario">

        <div class="contenedor-formulario">

          <div class="encabezado-formulario">
              <i class="fa-solid fa-paw"></i>
            <h2>Iniciar sesión</h2>
            <p>Ingresa tus datos para continuar</p>
          </div>
          <form action="../admin/Iniciar_sesion/iniciar_sesion.php" method="POST" id="form-crear" class="formulario-inicio">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenInicioSesion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
            <?php if ($mensajeInicioSesion !== ''): ?>
              <p role="alert"><?= htmlspecialchars($mensajeInicioSesion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="insertar">
              <label for="email">Correo electronico</label>

              <div class="insertar-recuadro">
                <i class="fa-regular fa-envelope insertar-icono"></i>
                <input type="email" name="correo" id="email" placeholder="ejemplo@correo.com" required />
              </div>
            </div>

            <div class="insertar">
              <label for="password">Contraseña</label>

              <div class="insertar-recuadro">
                <i class="fa-solid fa-lock insertar-icono"></i>
                <input type="password" name="contrasena" id="password" placeholder="Ingresa tu contraseña" required />
                <i class="fa-regular fa-eye-slash toggle-password"></i>
              </div>
            </div>

            <div class="opciones-formulario">
              <label class="recordarme">
                <input type="checkbox" id="recordar" disabled title="La opción para recordar sesiones no está implementada." />
                <span class="custom-checkbox"></span>
                Recordarme
              </label>
              <a href="no_disponible.php?seccion=recuperar-contrasena" class="forgot-link">¿Olvidaste tu contraseña?</a>
            </div>
            <button type="submit" name="botingresar" class="boton-primario">
              Iniciar sesion <i class="fa-solid fa-arrow-right"></i>
            </button>
          </form>
          <div class="divisor">
            <span>o continua con</span>
          </div>
          <div class="red-social">
            <a href="no_disponible.php?seccion=autenticacion-social" class="boton-red"><i class="fa-brands fa-google"></i>Google</a>
            <a href="no_disponible.php?seccion=autenticacion-social" class="boton-red"><i class="fa-brands fa-facebook-f facebook-icono"></i>Facebook</a>
          </div>
          <div class="pie-formulario">
            <span>¿No tienes una cuenta?</span>
            <a href="registrarse.php" class="register-link">Crear cuenta <span><i class="fa-solid fa-arrow-right"></i></span></a>
          </div>
        </div>
      </section>
  </main>
  <footer class="footer footer-solo-legal">
    <div class="footer-inferior">
      <p>© <?= date('Y') ?> MonPet. Todos los derechos reservados.</p>
    </div>
  </footer>
</body>

</html>
