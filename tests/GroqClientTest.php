<?php
declare( strict_types=1 );

namespace AiSummaryAssistant\Tests;

use AiSummaryAssistant\GroqClient;
use PHPUnit\Framework\TestCase;

final class GroqClientTest extends TestCase {

	/** @return array<string,mixed> */
	private function decode( string $json ): array {
		return json_decode( $json, true, 512, JSON_THROW_ON_ERROR );
	}

	public function test_build_body_puts_system_prompt_first(): void {
		$body = $this->decode( GroqClient::build_body( 'openai/gpt-oss-20b', 'Texto' ) );

		$this->assertSame( 'openai/gpt-oss-20b', $body['model'] );
		$this->assertSame( 'system', $body['messages'][0]['role'] );
		$this->assertSame( 'user', $body['messages'][1]['role'] );
		$this->assertSame( 'Texto', $body['messages'][1]['content'] );
	}

	public function test_reasoning_effort_only_for_gpt_oss(): void {
		$oss  = $this->decode( GroqClient::build_body( 'openai/gpt-oss-120b', 'x' ) );
		$qwen = $this->decode( GroqClient::build_body( 'qwen/qwen3.8-27b', 'x' ) );

		$this->assertSame( 'low', $oss['reasoning_effort'] );
		$this->assertArrayNotHasKey( 'reasoning_effort', $qwen );
	}

	public function test_parse_response_reads_first_choice(): void {
		$raw = (string) json_encode(
			array(
				'choices' => array(
					array(
						'finish_reason' => 'stop',
						'message'       => array( 'role' => 'assistant', 'content' => '  Resumen.  ', 'reasoning' => 'pensando' ),
					),
				),
			)
		);
		$this->assertSame( 'Resumen.', GroqClient::parse_response( 200, $raw ) );
	}

	public function test_parse_response_empty_content_throws(): void {
		// Caso real: el modelo gasta todos los tokens razonando y no queda respuesta.
		$raw = (string) json_encode( array( 'choices' => array( array( 'finish_reason' => 'length', 'message' => array( 'content' => '' ) ) ) ) );
		$this->expectException( \RuntimeException::class );
		GroqClient::parse_response( 200, $raw );
	}

	public function test_parse_response_without_choices_throws(): void {
		$this->expectException( \RuntimeException::class );
		GroqClient::parse_response( 200, '{}' );
	}

	public function test_http_error_message_hides_provider_text(): void {
		try {
			GroqClient::parse_response( 429, '{"error":{"message":"detalle interno"}}' );
			$this->fail( 'Debia lanzar excepcion' );
		} catch ( \RuntimeException $e ) {
			$this->assertStringContainsString( 'Limite', $e->getMessage() );
			$this->assertStringNotContainsString( 'detalle interno', $e->getMessage() );
		}
	}

	public function test_summarize_sends_bearer_auth_to_groq(): void {
		$captured  = array();
		$transport = function ( string $url, array $headers, string $json ) use ( &$captured ): array {
			$captured = compact( 'url', 'headers', 'json' );
			return array( 200, (string) json_encode( array( 'choices' => array( array( 'message' => array( 'content' => 'Ok.' ) ) ) ) ) );
		};

		$summary = ( new GroqClient( 'gsk_test', 'openai/gpt-oss-20b', $transport ) )->summarize( '<p>Hola</p>' );

		$this->assertSame( 'Ok.', $summary );
		$this->assertSame( 'https://api.groq.com/openai/v1/chat/completions', $captured['url'] );
		$this->assertSame( 'Bearer gsk_test', $captured['headers']['authorization'] );
		$this->assertSame( 'Hola', $this->decode( $captured['json'] )['messages'][1]['content'] );
	}
}
