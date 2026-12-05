<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Endpoint: POST /wp-json/aisa/v1/summarize  { "post_id": 123 }
 */
final class RestController {

	public const ROUTE_NAMESPACE = 'aisa/v1';

	public function __construct( private Summarizer $summarizer ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/summarize',
			array(
				'methods'             => \WP_REST_Server::CREATABLE, // POST
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => array( $this, 'can_summarize' ),
				'args'                => array(
					'post_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'minimum'           => 1,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Quien puede llamar al endpoint. Se ejecuta ANTES del callback.
	 * Sin esto cualquiera en internet podria gastar tu cuota de la API.
	 */
	public function can_summarize( \WP_REST_Request $request ): bool {
		$post_id = (int) $request->get_param( 'post_id' );
		return $post_id > 0 && current_user_can( 'edit_post', $post_id );
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle( \WP_REST_Request $request ) {
		$post = get_post( (int) $request->get_param( 'post_id' ) );
		if ( ! $post instanceof \WP_Post ) {
			return new \WP_Error( 'aisa_not_found', __( 'Entrada no encontrada.', 'ai-summary-assistant' ), array( 'status' => 404 ) );
		}

		try {
			$summary = $this->summarizer->summarize( $post->post_content );
		} catch ( \RuntimeException $e ) {
			return new \WP_Error( 'aisa_failed', $e->getMessage(), array( 'status' => 422 ) );
		}

		return new \WP_REST_Response(
			array(
				'post_id' => $post->ID,
				'summary' => $summary,
			),
			200
		);
	}
}
