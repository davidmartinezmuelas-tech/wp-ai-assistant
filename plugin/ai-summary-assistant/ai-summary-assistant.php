<?php
/**
 * Plugin Name: AI Summary Assistant
 * Description: Genera resumenes de entradas con la API de Claude. Proyecto de aprendizaje de WordPress/PHP.
 * Version: 0.1.0
 * Requires PHP: 8.1
 * Author: David Martinez Muelas
 * License: GPL-2.0-or-later
 * Text Domain: ai-summary-assistant
 */

// Si alguien abre este fichero directamente (sin pasar por WordPress), salimos.
// ABSPATH solo existe cuando WordPress ya se ha cargado.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AISA_VERSION', '0.1.0' );
define( 'AISA_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Fase 0: shortcode de prueba.
 * En una entrada o pagina escribe [aisa_hello] y WordPress lo sustituye por este HTML.
 * add_shortcode( nombre, funcion_callback ) es un "hook" de WordPress.
 */
function aisa_hello_shortcode(): string {
	return '<p>' . esc_html__( 'Hola desde AI Summary Assistant', 'ai-summary-assistant' ) . '</p>';
}
add_shortcode( 'aisa_hello', 'aisa_hello_shortcode' );
