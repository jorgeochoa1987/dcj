<?php
/**
 * Sala de Desvelo. El juego ocupa la pantalla completa, sin menú, reproductor, ni elementos del tema.
 * Disponible hasta el 18 de diciembre de 2026 a las 23:59 hora de Bogotá (UTC-5).
 * 
 * Incluye tracking con Google Analytics y contador propio del lado del servidor.
 * Carga wp_head() y wp_footer() para mantener las métricas del sitio.
 *
 * @package devconjorge
 */

defined( 'ABSPATH' ) || exit;

// Fecha límite: 18 de diciembre de 2026, 23:59 hora de Bogotá (UTC-5).
$fecha_limite = strtotime( '2026-12-18 23:59:00 America/Bogota' );
$ahora        = time();
$expirado     = $ahora > $fecha_limite;

if ( $expirado ) {
	// Si el juego expiró, mostrar mensaje.
	?>
	<!DOCTYPE html>
	<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
		<meta name="theme-color" content="#141628">
		<title>Desvelo · Ya no disponible</title>
		<style>
			body { margin: 0; height: 100vh; display: flex; align-items: center; justify-content: center; background: #141628; color: #f4efe6; font-family: system-ui, -apple-system, sans-serif; text-align: center; padding: 20px; }
			h1 { font-size: 2rem; margin-bottom: 1rem; }
			p { font-size: 1.1rem; color: #9aa0c3; margin-bottom: 1.5rem; }
			a { display: inline-block; padding: 12px 24px; background: #8b7cf6; color: #fff; font-size: 16px; font-weight: 700; border-radius: 8px; text-decoration: none; }
			a:hover { background: #9d8df7; }
		</style>
	</head>
	<body>
		<div>
			<h1>Este juego ya no está disponible</h1>
			<p>Desvelo estuvo disponible hasta el 18 de diciembre de 2026.</p>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Volver al inicio</a>
		</div>
	</body>
	</html>
	<?php
	exit;
}

// Registrar visita en el contador del servidor.
dcj_registrar_visita_desvelo();

// Leer el archivo del juego.
$archivo_juego = get_template_directory() . '/desvelo/index.html';
if ( ! file_exists( $archivo_juego ) ) {
	wp_die( 'El juego no está disponible en este momento.' );
}

$contenido_html = file_get_contents( $archivo_juego );
if ( false === $contenido_html ) {
	wp_die( 'Error al cargar el juego.' );
}

// Capturar wp_head() para inyectarlo en el <head> del juego.
ob_start();
wp_head();
$wp_head_content = ob_get_clean();

// Capturar wp_footer() para inyectarlo antes de </body>.
ob_start();
wp_footer();
$wp_footer_content = ob_get_clean();

// Verificar si wp_head() ya incluye gtag con el ID esperado.
$ga_id                = dcj_obtener_ga_id();
$gtag_ya_en_head      = ! empty( $ga_id ) && stripos( $wp_head_content, $ga_id ) !== false;

// Solo inyectar gtag manualmente si no está en wp_head().
if ( ! $gtag_ya_en_head && ! empty( $ga_id ) && preg_match( '/^(G|GT|GTM|AW|DC)-[A-Z0-9]+$/i', $ga_id ) ) {
	$gtag_script = sprintf(
		"\n<!-- Google Analytics (Desvelo) -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id=%s\"></script>\n<script>\nwindow.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());\ngtag('config', '%s');\n</script>\n",
		esc_attr( $ga_id ),
		esc_attr( $ga_id )
	);
	$wp_head_content .= $gtag_script;
}

// Inyectar wp_head() antes del cierre de </head>.
$contenido_html = str_replace( '</head>', $wp_head_content . "\n</head>", $contenido_html );

// Inyectar wp_footer() antes del cierre de </body>.
$contenido_html = str_replace( '</body>', $wp_footer_content . "\n</body>", $contenido_html );

// Servir el HTML modificado.
header( 'Content-Type: text/html; charset=utf-8' );
echo $contenido_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
exit;
