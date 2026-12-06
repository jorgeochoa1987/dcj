<?php
/**
 * Sala de Desvelo. El juego ocupa la pantalla, sin el menú ni el reproductor.
 * Disponible hasta el 18 de diciembre de 2026 a las 23:59 hora de Bogotá (UTC-5).
 *
 * @package devconjorge
 */

defined( 'ABSPATH' ) || exit;

// Fecha límite: 18 de diciembre de 2026, 23:59 hora de Bogotá (UTC-5).
$fecha_limite = strtotime( '2026-12-18 23:59:00 America/Bogota' );
$ahora        = time();
$expirado     = $ahora > $fecha_limite;

get_header();
?>

<?php if ( $expirado ) : ?>
	<div class="desvelo-expirado">
		<div class="desvelo-expirado__contenido">
			<h1>Este juego ya no está disponible</h1>
			<p>Desvelo estuvo disponible hasta el 18 de diciembre de 2026.</p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="desvelo-expirado__volver">Volver al inicio</a>
		</div>
	</div>
<?php else : ?>
	<div class="desvelo-sala">
		<a class="desvelo-sala__volver" href="<?php echo esc_url( home_url( '/' ) ); ?>">Volver</a>
		<div class="desvelo-sala__presentacion">
			<p class="desvelo-sala__descripcion">Un juego de Jorge, disponible hasta el 18 de diciembre</p>
			<a href="<?php echo esc_url( DCJ_URI . '/desvelo/index.html?v=' . DCJ_VERSION ); ?>" class="desvelo-sala__boton" target="_blank" rel="noopener">Jugar en pantalla completa</a>
		</div>
		<iframe src="<?php echo esc_url( DCJ_URI . '/desvelo/index.html?v=' . DCJ_VERSION ); ?>" title="Desvelo" allow="autoplay; fullscreen" allowfullscreen></iframe>
	</div>
<?php endif; ?>

<?php
get_footer();
