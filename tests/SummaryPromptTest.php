<?php
declare( strict_types=1 );

namespace AiSummaryAssistant\Tests;

use AiSummaryAssistant\SummaryPrompt;
use PHPUnit\Framework\TestCase;

final class SummaryPromptTest extends TestCase {

	public function test_strips_html_and_trims(): void {
		$this->assertSame( 'Hola mundo', SummaryPrompt::prepare( "  <p>Hola <b>mundo</b></p>\n" ) );
	}

	public function test_truncates_long_input_by_characters(): void {
		$out = SummaryPrompt::prepare( str_repeat( 'ñ', SummaryPrompt::MAX_INPUT_CHARS + 500 ) );
		$this->assertSame( SummaryPrompt::MAX_INPUT_CHARS, mb_strlen( $out ) );
	}

	public function test_short_input_is_not_truncated(): void {
		$this->assertSame( 'abcdefghij', SummaryPrompt::prepare( 'abcdefghij' ) );
	}

	public function test_empty_after_stripping_throws(): void {
		$this->expectException( \RuntimeException::class );
		SummaryPrompt::prepare( '<p>   </p>' );
	}

	public function test_invalid_utf8_throws(): void {
		$this->expectException( \RuntimeException::class );
		SummaryPrompt::prepare( "texto \xB1 roto" );
	}
}
