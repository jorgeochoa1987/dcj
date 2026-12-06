<?php
/**
 * Protección de expiración para el acceso directo al archivo de Desvelo.
 * Disponible hasta el 18 de diciembre de 2026 a las 23:59 hora de Bogotá (UTC-5).
 * 
 * Este archivo solo se ejecuta si se accede directamente a /wp-content/themes/devconjorge/desvelo/index.php
 * La ruta recomendada es /desvelo/ que usa la plantilla page-desvelo.php
 */

// Fecha límite: 18 de diciembre de 2026, 23:59 hora de Bogotá (UTC-5).
$fecha_limite = strtotime( '2026-12-18 23:59:00 America/Bogota' );
$ahora        = time();

if ( $ahora > $fecha_limite ) {
	header( 'HTTP/1.1 410 Gone' );
	header( 'Content-Type: text/html; charset=utf-8' );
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
			<a href="/">Volver al inicio</a>
		</div>
	</body>
	</html>
	<?php
	exit;
}

// Si todavía está disponible, servir el archivo HTML.
header( 'Content-Type: text/html; charset=utf-8' );
readfile( __DIR__ . '/index.html' );
