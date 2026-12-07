<?php
/**
 * DevConJorge — funciones del tema.
 *
 * @package devconjorge
 */

defined( 'ABSPATH' ) || exit;

define( 'DCJ_VERSION', '1.44.0' );
define( 'DCJ_DIR', get_template_directory() );
define( 'DCJ_URI', get_template_directory_uri() );

require_once DCJ_DIR . '/inc/redes.php';
require_once DCJ_DIR . '/inc/customizer.php';
require_once DCJ_DIR . '/inc/youtube.php';
require_once DCJ_DIR . '/inc/suscriptores.php';
require_once DCJ_DIR . '/inc/template-tags.php';
require_once DCJ_DIR . '/inc/caps.php';
require_once DCJ_DIR . '/inc/escuchas.php';
require_once DCJ_DIR . '/inc/home-api.php';
require_once DCJ_DIR . '/inc/entrada-api.php';

/**
 * Soportes básicos del tema.
 */
function dcj_setup() {
	load_theme_textdomain( 'devconjorge', DCJ_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 240,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_image_size( 'dcj-vertical', 540, 960, true );

	register_nav_menus(
		array(
			'principal' => __( 'Menú principal', 'devconjorge' ),
		)
	);
}
add_action( 'after_setup_theme', 'dcj_setup' );

/**
 * Fuentes, estilos y scripts.
 */
function dcj_assets() {
	wp_enqueue_style(
		'dcj-fonts',
		'https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'dcj-main', DCJ_URI . '/assets/css/main.css', array( 'dcj-fonts' ), DCJ_VERSION );
	wp_enqueue_script( 'dcj-main', DCJ_URI . '/assets/js/main.js', array(), DCJ_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script(
		'dcj-main',
		'DCJ',
		array(
			'handle'  => '@devconjorge',
			'copied'  => __( 'Enlace copiado', 'devconjorge' ),
			'escucha' => esc_url_raw( rest_url( 'dcj/v1/escucha' ) ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'dcj_assets' );

/**
 * La sala de Zombia no lleva el menú ni el reproductor encima.
 *
 * @param string[] $classes Clases del body.
 * @return string[]
 */
function dcj_body_zombia( $classes ) {
	if ( is_page( 'zombia' ) ) {
		$classes[] = 'zombia-sala';
	}
	return $classes;
}
add_filter( 'body_class', 'dcj_body_zombia' );

/**
 * Crea /zombia/ si todavía no existe.
 */
function dcj_asegurar_zombia() {
	$guardada = (int) get_option( 'dcj_pagina_zombia' );
	if ( $guardada && 'publish' === get_post_status( $guardada ) ) {
		return;
	}
	$pagina = get_page_by_path( 'zombia' );
	$id     = $pagina ? (int) $pagina->ID : wp_insert_post(
		array(
			'post_title'  => 'Zombia',
			'post_name'   => 'zombia',
			'post_type'   => 'page',
			'post_status' => 'publish',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'dcj_pagina_zombia', (int) $id, false );
	}
}
add_action( 'init', 'dcj_asegurar_zombia' );

/**
 * La sala de Desvelo no lleva el menú ni el reproductor encima.
 *
 * @param string[] $classes Clases del body.
 * @return string[]
 */
function dcj_body_desvelo( $classes ) {
	if ( is_page( 'desvelo' ) ) {
		$classes[] = 'desvelo-sala';
	}
	return $classes;
}
add_filter( 'body_class', 'dcj_body_desvelo' );

/**
 * Ocultar la admin bar en la página de Desvelo.
 */
function dcj_ocultar_admin_bar_desvelo() {
	if ( is_page( 'desvelo' ) ) {
		show_admin_bar( false );
	}
}
add_action( 'wp', 'dcj_ocultar_admin_bar_desvelo' );

/**
 * Desencolar estilos del tema en Desvelo para evitar que alteren el juego.
 * Solo mantiene los scripts de métricas (gtag, Site Kit, etc.).
 */
function dcj_desencolar_estilos_desvelo() {
	if ( ! is_page( 'desvelo' ) ) {
		return;
	}
	
	// Desencolar estilos del tema.
	wp_dequeue_style( 'dcj-fonts' );
	wp_dequeue_style( 'dcj-main' );
	wp_dequeue_style( 'dcj-style' );
	wp_dequeue_style( 'devconjorge-style' );
	
	// Desencolar estilos de WordPress que no son necesarios.
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-themes-styles' );
	
	// Desencolar scripts del tema que no son métricas.
	wp_dequeue_script( 'dcj-main' );
	wp_dequeue_script( 'devconjorge-scripts' );
	
	// Remover estilos inline que puedan afectar el juego.
	wp_deregister_style( 'dcj-fonts' );
	wp_deregister_style( 'dcj-main' );
}
add_action( 'wp_enqueue_scripts', 'dcj_desencolar_estilos_desvelo', 999 );

/**
 * Crea /desvelo/ si todavía no existe.
 * Disponible hasta el 18 de diciembre de 2026.
 */
function dcj_asegurar_desvelo() {
	$guardada = (int) get_option( 'dcj_pagina_desvelo' );
	if ( $guardada && 'publish' === get_post_status( $guardada ) ) {
		return;
	}
	$pagina = get_page_by_path( 'desvelo' );
	$id     = $pagina ? (int) $pagina->ID : wp_insert_post(
		array(
			'post_title'  => 'Desvelo',
			'post_name'   => 'desvelo',
			'post_type'   => 'page',
			'post_status' => 'publish',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'dcj_pagina_desvelo', (int) $id, false );
	}
}
add_action( 'init', 'dcj_asegurar_desvelo' );

/**
 * Excluir Desvelo del home, menús y RSS.
 *
 * @param WP_Query $query Query.
 */
function dcj_excluir_desvelo( $query ) {
	if ( ! is_admin() && ( $query->is_home() || $query->is_feed() ) ) {
		$excluir = (int) get_option( 'dcj_pagina_desvelo' );
		if ( $excluir ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), array( $excluir ) ) );
		}
	}
}
add_action( 'pre_get_posts', 'dcj_excluir_desvelo' );

/**
 * Obtiene el ID de Google Analytics/Tag Manager para Desvelo.
 * 
 * Orden de prioridad:
 * 1. Constante DCJ_GA_ID (variable de entorno)
 * 2. Opción dcj_ga_id (configuración manual)
 * 3. ID detectado del sitio (Site Kit, otros plugins, wp_head)
 * 4. ID por defecto: GT-K4TL9JKM
 *
 * @return string ID de GA/GTM o cadena vacía.
 */
function dcj_obtener_ga_id() {
	// 1. Constante DCJ_GA_ID.
	if ( defined( 'DCJ_GA_ID' ) && ! empty( DCJ_GA_ID ) ) {
		return DCJ_GA_ID;
	}
	
	// 2. Opción dcj_ga_id.
	$opcion = get_option( 'dcj_ga_id', '' );
	if ( ! empty( $opcion ) ) {
		return $opcion;
	}
	
	// 3. Intentar detectar del sitio.
	$detectado = dcj_detectar_ga_id_del_sitio();
	if ( ! empty( $detectado ) ) {
		return $detectado;
	}
	
	// 4. ID por defecto (el que ya usa el sitio).
	return 'GT-K4TL9JKM';
}

/**
 * Intenta detectar el ID de GA/GTM que ya usa el sitio.
 * Busca en opciones de Site Kit y en el HTML del home.
 *
 * @return string ID detectado o cadena vacía.
 */
function dcj_detectar_ga_id_del_sitio() {
	// Intentar detectar de Google Site Kit.
	$site_kit = get_option( 'googlesitekit_analytics_settings', array() );
	if ( ! empty( $site_kit['propertyID'] ) ) {
		return $site_kit['propertyID'];
	}
	if ( ! empty( $site_kit['measurementID'] ) ) {
		return $site_kit['measurementID'];
	}
	
	// Intentar detectar de otras opciones comunes.
	$opciones_comunes = array(
		'googlesitekit-analytics-settings',
		'google_analytics_id',
		'ga_property_id',
		'gtm_id',
	);
	
	foreach ( $opciones_comunes as $opcion ) {
		$valor = get_option( $opcion, '' );
		if ( ! empty( $valor ) ) {
			// Si es un array, buscar el ID dentro.
			if ( is_array( $valor ) ) {
				foreach ( $valor as $key => $val ) {
					if ( is_string( $val ) && preg_match( '/^(G|GT|GTM)-[A-Z0-9]+$/i', $val ) ) {
						return $val;
					}
				}
			} elseif ( is_string( $valor ) && preg_match( '/^(G|GT|GTM)-[A-Z0-9]+$/i', $valor ) ) {
				return $valor;
			}
		}
	}
	
	// Intentar capturar del HTML del home (última opción, más lenta).
	$transient_key = 'dcj_ga_id_detectado';
	$cached        = get_transient( $transient_key );
	if ( false !== $cached ) {
		return $cached;
	}
	
	// Capturar el HTML del home en memoria.
	ob_start();
	wp_head();
	$head_html = ob_get_clean();
	
	// Buscar patrones de gtag.js.
	if ( preg_match( '/googletagmanager\.com\/gtag\/js\?id=(G[T]?M?-[A-Z0-9]+)/i', $head_html, $matches ) ) {
		$id = $matches[1];
		set_transient( $transient_key, $id, DAY_IN_SECONDS );
		return $id;
	}
	
	// No se encontró nada.
	set_transient( $transient_key, '', HOUR_IN_SECONDS );
	return '';
}

/**
 * Registra una visita al juego Desvelo.
 * Guarda un contador por día y por utm_source (o "directo").
 * No guarda IPs ni datos personales.
 */
function dcj_registrar_visita_desvelo() {
	$hoy        = wp_date( 'Y-m-d' );
	$utm_source = isset( $_GET['utm_source'] ) ? sanitize_text_field( wp_unslash( $_GET['utm_source'] ) ) : 'directo'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	
	// Limpiar utm_source: solo letras, números, guiones y guiones bajos.
	$utm_source = preg_replace( '/[^a-z0-9_-]/i', '', $utm_source );
	if ( empty( $utm_source ) ) {
		$utm_source = 'directo';
	}
	
	// Obtener el contador actual.
	$stats = get_option( 'dcj_desvelo_stats', array() );
	
	// Inicializar la estructura si no existe.
	if ( ! isset( $stats[ $hoy ] ) ) {
		$stats[ $hoy ] = array();
	}
	if ( ! isset( $stats[ $hoy ][ $utm_source ] ) ) {
		$stats[ $hoy ][ $utm_source ] = 0;
	}
	
	// Incrementar el contador.
	$stats[ $hoy ][ $utm_source ]++;
	
	// Guardar en la opción de WordPress.
	update_option( 'dcj_desvelo_stats', $stats, false );
}

/**
 * Endpoint de API REST para leer las estadísticas de Desvelo.
 * Solo accesible para usuarios administradores o con token válido.
 */
function dcj_registrar_endpoint_desvelo_stats() {
	register_rest_route(
		'dcj/v1',
		'/desvelo-stats',
		array(
			'methods'             => 'GET',
			'callback'            => 'dcj_endpoint_desvelo_stats',
			'permission_callback' => 'dcj_verificar_permiso_desvelo_stats',
		)
	);
}
add_action( 'rest_api_init', 'dcj_registrar_endpoint_desvelo_stats' );

/**
 * Verifica si el usuario tiene permiso para leer las estadísticas de Desvelo.
 * Permite:
 * 1. Usuarios administradores autenticados
 * 2. Requests con el token correcto en el header X-DCJ-Stats-Token
 *
 * @return bool
 */
function dcj_verificar_permiso_desvelo_stats() {
	// Permitir a usuarios administradores.
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	
	// Verificar token en el header.
	$token_enviado = isset( $_SERVER['HTTP_X_DCJ_STATS_TOKEN'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_DCJ_STATS_TOKEN'] ) ) : '';
	$token_valido  = defined( 'DCJ_STATS_TOKEN' ) ? DCJ_STATS_TOKEN : get_option( 'dcj_stats_token', '' );
	
	if ( ! empty( $token_valido ) && hash_equals( $token_valido, $token_enviado ) ) {
		return true;
	}
	
	return false;
}

/**
 * Callback del endpoint para devolver las estadísticas de Desvelo.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function dcj_endpoint_desvelo_stats( $request ) {
	$stats = get_option( 'dcj_desvelo_stats', array() );
	
	// Calcular totales.
	$total_visitas    = 0;
	$total_por_source = array();
	
	foreach ( $stats as $dia => $sources ) {
		foreach ( $sources as $source => $count ) {
			$total_visitas += $count;
			if ( ! isset( $total_por_source[ $source ] ) ) {
				$total_por_source[ $source ] = 0;
			}
			$total_por_source[ $source ] += $count;
		}
	}
	
	// Ordenar por fecha descendente.
	krsort( $stats );
	
	return rest_ensure_response(
		array(
			'success'          => true,
			'total_visitas'    => $total_visitas,
			'total_por_source' => $total_por_source,
			'por_dia'          => $stats,
			'ultimo_acceso'    => wp_date( 'Y-m-d H:i:s' ),
		)
	);
}

/**
 * Preconectar con Google Fonts y YouTube.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Tipo.
 * @return array
 */
function dcj_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com', 'crossorigin' );
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
		$urls[] = 'https://i.ytimg.com';
		$urls[] = 'https://www.youtube-nocookie.com';
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'dcj_resource_hints', 10, 2 );

/**
 * Al activar el tema: crea Inicio y Bitácora y las deja configuradas.
 */
function dcj_activar_tema() {
	$inicio    = get_page_by_path( 'inicio' );
	$bitacora  = get_page_by_path( 'bitacora' );
	$inicio_id = $inicio ? $inicio->ID : wp_insert_post(
		array(
			'post_title'  => 'Inicio',
			'post_name'   => 'inicio',
			'post_type'   => 'page',
			'post_status' => 'publish',
		)
	);
	$bitacora_id = $bitacora ? $bitacora->ID : wp_insert_post(
		array(
			'post_title'  => 'Bitácora',
			'post_name'   => 'bitacora',
			'post_type'   => 'page',
			'post_status' => 'publish',
		)
	);

	if ( $inicio_id && ! is_wp_error( $inicio_id ) && $bitacora_id && ! is_wp_error( $bitacora_id ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $inicio_id );
		update_option( 'page_for_posts', $bitacora_id );
	}

	if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules();
	}
}
add_action( 'after_switch_theme', 'dcj_activar_tema' );

/**
 * Extracto corto.
 *
 * @return int
 */
function dcj_excerpt_length() {
	return 22;
}
add_filter( 'excerpt_length', 'dcj_excerpt_length' );

/**
 * Sin "[...]" al final del extracto.
 *
 * @return string
 */
function dcj_excerpt_more() {
	return '…';
}
add_filter( 'excerpt_more', 'dcj_excerpt_more' );

/**
 * devconjorge.com/wp abre el canal de WhatsApp.
 * No toca /wp-admin, /wp-json ni /wp-content.
 */
function dcj_redirect_whatsapp() {
	$ruta = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	$ruta = trim( (string) $ruta, '/' );
	if ( 'wp' !== $ruta ) {
		return;
	}
	wp_redirect( 'https://whatsapp.com/channel/0029Vb94mD5FXUucEFL2mU47', 301 );
	exit;
}
add_action( 'template_redirect', 'dcj_redirect_whatsapp', 0 );

/**
 * En la página de inicio, la foto se pone desde el editor, no con un ID.
 *
 * @param WP_Post $post Entrada en edición.
 */
function dcj_ayuda_fotos( $post ) {
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return;
	}
	if ( (int) get_option( 'page_on_front' ) !== (int) $post->ID ) {
		return;
	}
	echo '<p class="description" style="margin:12px 0 0">Retrato: imagen destacada, en el panel de la derecha. Fotos extra: bloques de imagen aquí abajo. Se ven solos en la home.</p>';
}
add_action( 'edit_form_after_title', 'dcj_ayuda_fotos' );
