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
		( new EditorAssets() )->register();
		( new RestController( $this->make_summarizer() ) )->register();
	}

	/**
	 * Elige el resumidor segun el modelo de Ajustes. Si el proveedor del modelo no tiene
	 * clave en el entorno, usa el resumidor local de prueba (no envia nada a ningun sitio).
	 */
	private function make_summarizer(): Summarizer {
		$model    = Settings::get_model();
		$provider = Settings::provider_for( $model );
		$key      = null === $provider ? '' : Settings::api_key_for( $provider );

		if ( '' === $key ) {
			return new LocalSummarizer();
		}

		return match ( $provider ) {
			Settings::PROVIDER_GROQ   => new GroqClient( $key, $model ),
			Settings::PROVIDER_CLAUDE => new ClaudeClient( $key, $model ),
			default                   => new LocalSummarizer(),
		};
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
