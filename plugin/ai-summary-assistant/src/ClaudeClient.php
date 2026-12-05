<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resumidor que llama a la API de Claude (Messages API) por HTTP.
 *
 * No usa SDK: en un plugin de WordPress lo normal es wp_remote_post (sin dependencias).
 * La logica pura (build_body, parse_response) esta separada del envio HTTP para poder
 * testearla sin red y sin WordPress.
 */
final class ClaudeClient implements Summarizer {

	public const ENDPOINT    = 'https://api.anthropic.com/v1/messages';
	public const API_VERSION = '2026-10-21';

	/** @var callable(string, array<string,string>, string): array{0:int,1:string} */
	private $transport;

	/**
	 * @param callable(string, array<string,string>, string): array{0:int,1:string}|null $transport
	 *        Envia el POST y devuelve [status HTTP, cuerpo]. Si es null se usa HttpTransport::post.
	 */
	public function __construct(
		private string $api_key,
		private string $model,
		?callable $transport = null
	) {
		$this->transport = $transport ?? array( HttpTransport::class, 'post' );
	}

	public function summarize( string $text ): string {
		$clean = SummaryPrompt::prepare( $text );

		$headers = array(
			'content-type'      => 'application/json',
			'x-api-key'         => $this->api_key,
			'anthropic-version' => self::API_VERSION,
		);

		[ $status, $raw ] = ( $this->transport )( self::ENDPOINT, $headers, self::build_body( $this->model, $clean ) );

		return self::parse_response( $status, $raw );
	}

	/**
	 * Cuerpo JSON de la peticion.
	 * - effort "low": resumir es una tarea simple, no hace falta razonar a fondo (mas barato y rapido).
	 * - max_tokens holgado: el razonamiento interno tambien cuenta contra este limite.
	 */
	public static function build_body( string $model, string $clean_text ): string {
		try {
			return json_encode(
				array(
					'model'         => $model,
					'max_tokens'    => 2048,
					'system'        => SummaryPrompt::SYSTEM,
					'output_config' => array( 'effort' => 'low' ),
					'messages'      => array(
						array(
							'role'    => 'user',
							'content' => $clean_text,
						),
					),
				),
				JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
			);
		} catch ( \JsonException $e ) {
			throw new \RuntimeException( 'El texto contiene caracteres no validos.', 0, $e );
		}
	}

	/**
	 * Convierte la respuesta HTTP en texto de resumen, o lanza RuntimeException con un
	 * mensaje seguro para mostrar al editor.
	 */
	public static function parse_response( int $status, string $raw ): string {
		if ( 200 !== $status ) {
			throw new \RuntimeException( HttpErrors::message_for( $status ) );
		}

		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			throw new \RuntimeException( 'Respuesta de la API no valida.' );
		}

		// La API puede rechazar por seguridad con HTTP 200 y stop_reason "refusal".
		if ( 'refusal' === ( $data['stop_reason'] ?? null ) ) {
			throw new \RuntimeException( 'La API ha rechazado resumir este contenido.' );
		}

		$parts = array();
		foreach ( (array) ( $data['content'] ?? array() ) as $block ) {
			if ( is_array( $block ) && 'text' === ( $block['type'] ?? null ) && is_string( $block['text'] ?? null ) ) {
				$parts[] = $block['text'];
			}
		}

		$summary = trim( implode( '', $parts ) );
		if ( '' === $summary ) {
			throw new \RuntimeException( 'La API no devolvio ningun texto.' );
		}
		return $summary;
	}
}
