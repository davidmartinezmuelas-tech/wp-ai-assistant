<?php
declare( strict_types=1 );

namespace AiSummaryAssistant\Tests;

use AiSummaryAssistant\ClaudeClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClaudeClientTest extends TestCase {

	/** @return array<string,mixed> */
	private function decode( string $json ): array {
		return json_decode( $json, true, 512, JSON_THROW_ON_ERROR );
	}

	public function test_build_body_has_expected_fields(): void {
		$body = $this->decode( ClaudeClient::build_body( 'claude-haiku-5-5', 'Hola mundo' ) );

		$this->assertSame( 'claude-haiku-5-5', $body['model'] );
		$this->assertSame( 2048, $body['max_tokens'] );
		$this->assertSame( 'low', $body['output_config']['effort'] );
		$this->assertSame( 'user', $body['messages'][0]['role'] );
		$this->assertSame( 'Hola mundo', $body['messages'][0]['content'] );
		$this->assertArrayHasKey( 'system', $body );
		// No se envian parametros de muestreo (la API nueva los rechaza).
		$this->assertArrayNotHasKey( 'temperature', $body );
	}

	public function test_build_body_truncates_long_input(): void {
		$body = $this->decode( ClaudeClient::build_body( 'm', str_repeat( 'a', ClaudeClient::MAX_INPUT_CHARS + 500 ) ) );
		$this->assertSame( ClaudeClient::MAX_INPUT_CHARS, strlen( $body['messages'][0]['content'] ) );
	}

	public function test_build_body_keeps_unicode(): void {
		$json = ClaudeClient::build_body( 'm', 'Canción de año' );
		$this->assertStringContainsString( 'Canción de año', $json );
	}

	public function test_build_body_rejects_invalid_utf8(): void {
		$this->expectException( \RuntimeException::class );
		ClaudeClient::build_body( 'm', "texto \xB1 roto" );
	}

	public function test_parse_response_joins_text_blocks_and_ignores_others(): void {
		$raw = json_encode(
			array(
				'stop_reason' => 'end_turn',
				'content'     => array(
					array( 'type' => 'thinking', 'thinking' => '' ),
					array( 'type' => 'text', 'text' => 'Primera. ' ),
					array( 'type' => 'text', 'text' => 'Segunda.' ),
				),
			)
		);
		$this->assertSame( 'Primera. Segunda.', ClaudeClient::parse_response( 200, (string) $raw ) );
	}

	public function test_parse_response_refusal_throws(): void {
		$this->expectException( \RuntimeException::class );
		ClaudeClient::parse_response( 200, (string) json_encode( array( 'stop_reason' => 'refusal', 'content' => array() ) ) );
	}

	public function test_parse_response_without_text_throws(): void {
		$this->expectException( \RuntimeException::class );
		ClaudeClient::parse_response( 200, (string) json_encode( array( 'content' => array() ) ) );
	}

	public function test_parse_response_invalid_json_throws(): void {
		$this->expectException( \RuntimeException::class );
		ClaudeClient::parse_response( 200, 'no es json' );
	}

	/** @return array<string,array{int,string}> */
	public static function error_statuses(): array {
		return array(
			'clave invalida' => array( 401, 'Clave de API' ),
			'sin permiso'    => array( 403, 'permiso' ),
			'modelo'         => array( 404, 'Modelo' ),
			'limite'         => array( 429, 'Limite' ),
			'sobrecarga'     => array( 529, 'ocupado' ),
			'servidor'       => array( 500, 'ocupado' ),
			'otro'           => array( 418, 'HTTP 418' ),
		);
	}

	#[DataProvider( 'error_statuses' )]
	public function test_parse_response_maps_http_errors( int $status, string $expected_fragment ): void {
		try {
			ClaudeClient::parse_response( $status, '{"type":"error","error":{"type":"x","message":"secreto interno"}}' );
			$this->fail( 'Debia lanzar excepcion' );
		} catch ( \RuntimeException $e ) {
			$this->assertStringContainsString( $expected_fragment, $e->getMessage() );
			// El mensaje interno de la API no debe llegar al editor.
			$this->assertStringNotContainsString( 'secreto interno', $e->getMessage() );
		}
	}

	public function test_summarize_sends_correct_request_and_strips_html(): void {
		$captured = array();
		$transport = function ( string $url, array $headers, string $json ) use ( &$captured ): array {
			$captured = compact( 'url', 'headers', 'json' );
			return array( 200, (string) json_encode( array( 'content' => array( array( 'type' => 'text', 'text' => ' Resumen. ' ) ) ) ) );
		};

		$client  = new ClaudeClient( 'sk-test', 'claude-haiku-5-5', $transport );
		$summary = $client->summarize( '<p>Hola <b>mundo</b></p>' );

		$this->assertSame( 'Resumen.', $summary );
		$this->assertSame( 'https://api.anthropic.com/v1/messages', $captured['url'] );
		$this->assertSame( 'sk-test', $captured['headers']['x-api-key'] );
		$this->assertSame( ClaudeClient::API_VERSION, $captured['headers']['anthropic-version'] );
		$this->assertSame( 'application/json', $captured['headers']['content-type'] );
		$this->assertSame( 'Hola mundo', $this->decode( $captured['json'] )['messages'][0]['content'] );
	}

	public function test_summarize_empty_text_does_not_call_api(): void {
		$called    = false;
		$transport = function () use ( &$called ): array {
			$called = true;
			return array( 200, '{}' );
		};

		$client = new ClaudeClient( 'sk-test', 'm', $transport );
		try {
			$client->summarize( '<p>  </p>' );
			$this->fail( 'Debia lanzar excepcion' );
		} catch ( \RuntimeException $e ) {
			$this->assertFalse( $called );
		}
	}
}
