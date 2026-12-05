<?php
/**
 * Plugin Name: AI Summary Assistant
 * Description: Genera resumenes de entradas con la API de Claude. Proyecto de aprendizaje de WordPress/PHP.
 * Version: 0.6.0
 * Requires PHP: 8.1
 * Author: David Martinez Muelas
 * License: GPL-2.0-or-later
 * Text Domain: ai-summary-assistant
 */

declare( strict_types=1 );

// Si alguien abre este fichero directamente (sin pasar por WordPress), salimos.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AISA_VERSION', '0.6.0' );
define( 'AISA_FILE', __FILE__ );
define( 'AISA_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Autoload PSR-4 minimo: la clase AiSummaryAssistant\Foo se busca en src/Foo.php.
 * Asi no hay que hacer require de cada fichero a mano.
 * En la fase 4 lo sustituiremos por el autoload de Composer.
 */
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'AiSummaryAssistant\\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$file     = AISA_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// Arrancamos el plugin cuando WordPress ha cargado todos los plugins.
add_action(
	'plugins_loaded',
	static function (): void {
		( new AiSummaryAssistant\Plugin() )->register();
	}
);
