<?php
declare( strict_types=1 );

namespace AiSummaryAssistant\Tests;

use AiSummaryAssistant\Settings;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	public function test_provider_for_known_models(): void {
		$this->assertSame( Settings::PROVIDER_GROQ, Settings::provider_for( 'openai/gpt-oss-20b' ) );
		$this->assertSame( Settings::PROVIDER_CLAUDE, Settings::provider_for( 'claude-haiku-5-5' ) );
	}

	public function test_provider_for_unknown_model_is_null(): void {
		$this->assertNull( Settings::provider_for( 'modelo-inventado' ) );
		$this->assertNull( Settings::provider_for( '' ) );
	}

	public function test_every_listed_model_resolves_to_its_own_provider(): void {
		foreach ( Settings::providers() as $provider => $info ) {
			foreach ( array_keys( $info['models'] ) as $model ) {
				$this->assertSame( $provider, Settings::provider_for( (string) $model ) );
			}
		}
	}

	public function test_api_key_for_unknown_provider_is_empty(): void {
		$this->assertSame( '', Settings::api_key_for( 'otro' ) );
	}

	#[RunInSeparateProcess]
	public function test_api_key_prefers_wp_config_constant_over_environment(): void {
		putenv( 'ANTHROPIC_API_KEY=desde-entorno' );
		$this->assertSame( 'desde-entorno', Settings::api_key_for( Settings::PROVIDER_CLAUDE ) );

		// define() es global y permanente: por eso este test corre en un proceso aparte.
		define( 'ANTHROPIC_API_KEY', 'desde-constante' );
		$this->assertSame( 'desde-constante', Settings::api_key_for( Settings::PROVIDER_CLAUDE ) );
	}

	public function test_default_model_is_a_known_model(): void {
		$this->assertNotNull( Settings::provider_for( Settings::default_model() ) );
	}
}
