<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resumidor que llama a la API de Groq (formato "chat completions", compatible con OpenAI).
 * Tiene capa gratuita con limites de uso, util para desarrollo.
 */
final class GroqClient implements Summarizer {

	public const ENDPOINT = 'https://api.groq.com/openai/v1/chat/completions';

	/** @var callable(string, array<string,string>, string): array{0:int,1:string} */
	private $transport;

	/**
	 * @param callable(string, array<string,string>, string): array{0:int,1:string}|null $transport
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
			'content-type'  => 'application/json',
			'authorization' => 'Bearer ' . $this->api_key,
		);

		[ $status, $raw ] = ( $this->transport )( self::ENDPOINT, $headers, self::build_body( $this->model, $clean ) );

		return self::parse_response( $status, $raw );
	}

	public static function build_body( string $model, string $clean_text ): string {
		$body = array(
			'model'      => $model,
			'max_tokens' => 2048,
			'messages'   => array(
				array(
					'role'    => 'system',
					'content' => SummaryPrompt::SYSTEM,
				),
				array(
					'role'    => 'user',
					'content' => $clean_text,
				),
			),
		);

		// Los modelos gpt-oss razonan antes de responder: con esfuerzo bajo gastan menos tokens.
		// Otros modelos pueden no aceptar este parametro, por eso solo se envia a gpt-oss.
		if ( str_starts_with( $model, 'openai/gpt-oss' ) ) {
			$body['reasoning_effort'] = 'low';
		}

		try {
			return json_encode( $body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE );
		} catch ( \JsonException $e ) {
			throw new \RuntimeException( 'El texto contiene caracteres no validos.', 0, $e );
		}
	}

	public static function parse_response( int $status, string $raw ): string {
		if ( 200 !== $status ) {
			throw new \RuntimeException( HttpErrors::message_for( $status ) );
		}

		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			throw new \RuntimeException( 'Respuesta de la API no valida.' );
		}

		$content = $data['choices'][0]['message']['content'] ?? null;
		$summary = is_string( $content ) ? trim( $content ) : '';

		if ( '' === $summary ) {
			// Con modelos que razonan, finish_reason "length" suele significar que el limite
			// de tokens se gasto razonando y no quedo nada para la respuesta.
			throw new \RuntimeException( 'La API no devolvio ningun texto.' );
		}
		return $summary;
	}
}
