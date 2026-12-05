<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase principal: aqui se enganchan todas las piezas del plugin a WordPress.
 */
final class Plugin {

	public function register(): void {
		add_shortcode( 'aisa_hello', array( $this, 'render_hello' ) );

		( new Settings() )->register();
		( new RestController( $this->make_summarizer() ) )->register();
	}

	/**
	 * Con clave de API en el entorno usa Claude; sin ella, el resumidor local de prueba.
	 */
	private function make_summarizer(): Summarizer {
		if ( Settings::has_api_key() ) {
			return new ClaudeClient( (string) getenv( 'ANTHROPIC_API_KEY' ), Settings::get_model() );
		}
		return new LocalSummarizer();
	}

	/**
	 * Callback del shortcode [aisa_hello].
	 *
	 * @param array<string,string>|string $atts Atributos escritos en el shortcode.
	 */
	public function render_hello( $atts = array() ): string {
		$atts = shortcode_atts( array( 'name' => '' ), (array) $atts, 'aisa_hello' );

		$text = '' === $atts['name']
			? __( 'Hola desde AI Summary Assistant', 'ai-summary-assistant' )
			/* translators: %s: nombre indicado en el shortcode */
			: sprintf( __( 'Hola %s, desde AI Summary Assistant', 'ai-summary-assistant' ), $atts['name'] );

		return '<p>' . esc_html( $text ) . '</p>';
	}
}
