<?php
/*
 * Reutiliza la distribución del footer que sirve como referencia en configuración.php.
 * El prefijo de rutas se calcula según la página para que funcionen desde / y /paginas.
 * Los destinos aún pendientes permanecen navegables y responden con una página 404 real.
 * Los canales de contacto no se inventan cuando el proyecto no ha publicado sus datos.
 * La ilustración, redes, columnas y enlaces conservan el orden visual de MonPet.
 * El año se genera automáticamente para evitar que el pie quede desactualizado.
 * El include centraliza el mismo HTML y facilita mantener un único footer entre interfaces.
 */
$monpetRutaFooter = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$monpetFooterEnPaginas = str_contains($monpetRutaFooter, '/paginas/');
$monpetFooterRaiz = $monpetFooterEnPaginas ? '../' : '';
$monpetFooterPaginas = $monpetFooterEnPaginas ? '' : 'paginas/';
$monpetEscaparFooter = static fn($valor): string => htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<footer class="footer">
    <div class="footer-onda">
        <img src="<?= $monpetEscaparFooter($monpetFooterRaiz . 'img/fondo_onda_2.png') ?>" alt="">
    </div>

    <div class="footer-contenedor">
        <div class="footer-logo">
            <div class="icono-logo2"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
            <div class="footer-informacion">
                <h2>MonPet</h2>
                <p>Conectamos corazones para que cada mascota encuentre un hogar lleno de amor y cuidado.</p>
                <div class="footer-redes" aria-label="Redes sociales">
                    <a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=redes-sociales') ?>" aria-label="Redes oficiales pendientes de configurar" title="Redes oficiales pendientes de configurar"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                    <a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=redes-sociales') ?>" aria-label="Redes oficiales pendientes de configurar" title="Redes oficiales pendientes de configurar"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
                    <a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=redes-sociales') ?>" aria-label="Redes oficiales pendientes de configurar" title="Redes oficiales pendientes de configurar"><i class="fa-brands fa-tiktok" aria-hidden="true"></i></a>
                    <a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=redes-sociales') ?>" aria-label="Redes oficiales pendientes de configurar" title="Redes oficiales pendientes de configurar"><i class="fa-brands fa-youtube" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>

        <div class="footer-enlaces">
            <h3>Enlaces rápidos</h3>
            <ul>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterRaiz . 'index.php') ?>">Inicio</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterRaiz . 'index.php#mascotas') ?>">Adopción</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'reportes_comunidad.php') ?>">Reportes</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=refugios') ?>">Refugios</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=nosotros') ?>">Nosotros</a></li>
            </ul>
        </div>

        <div class="footer-ayuda">
            <h3>Ayuda</h3>
            <ul>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=preguntas-frecuentes') ?>">Preguntas frecuentes</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=como-adoptar') ?>">Cómo adoptar</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'consejos_cuidado.php') ?>">Consejos de cuidado</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=contacto') ?>">Contáctanos</a></li>
            </ul>
        </div>

        <div class="footer-legal">
            <h3>Información legal</h3>
            <ul>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=terminos') ?>">Términos y condiciones</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=privacidad') ?>">Política de privacidad</a></li>
                <li><a href="<?= $monpetEscaparFooter($monpetFooterPaginas . 'no_disponible.php?seccion=aviso-legal') ?>">Aviso legal</a></li>
            </ul>
        </div>

        <div class="footer-contacto">
            <h3>Contacto</h3>
            <ul>
                <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Ubicación de oficina no publicada</li>
                <li><i class="fa-solid fa-envelope" aria-hidden="true"></i> Canal de correo pendiente de configuración</li>
                <li><i class="fa-solid fa-phone" aria-hidden="true"></i> Canal telefónico pendiente de configuración</li>
                <li><i class="fa-regular fa-clock" aria-hidden="true"></i> Horario de soporte pendiente de publicar</li>
            </ul>
        </div>
    </div>

    <div class="footer-inferior">
        <p>© <?= date('Y') ?> MonPet. Todos los derechos reservados.</p>
    </div>
</footer>
