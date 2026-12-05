<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carga el JavaScript del panel "Resumen con IA" en el editor de bloques.
 */
final class EditorAssets {

	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
	}

	public function enqueue(): void {
		// Solo quien puede editar entradas ve el panel (el endpoint lo exige tambien en servidor).
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_enqueue_script(
			'aisa-editor',
			plugins_url( 'assets/editor.js', AISA_FILE ),
			// Paquetes de WordPress que usa el script: se cargan antes automaticamente.
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-api-fetch', 'wp-i18n' ),
			AISA_VERSION,
			true
		);
	}
}
