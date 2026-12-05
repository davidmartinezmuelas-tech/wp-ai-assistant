<?php
declare( strict_types=1 );

namespace AiSummaryAssistant\Tests;

use AiSummaryAssistant\RestController;
use PHPUnit\Framework\TestCase;

final class RestControllerTest extends TestCase {

	public function test_pick_text_prefers_editor_content(): void {
		$this->assertSame( 'del editor', RestController::pick_text( 'del editor', 'guardado' ) );
	}

	public function test_pick_text_falls_back_to_stored_when_missing_or_blank(): void {
		$this->assertSame( 'guardado', RestController::pick_text( null, 'guardado' ) );
		$this->assertSame( 'guardado', RestController::pick_text( '', 'guardado' ) );
		$this->assertSame( 'guardado', RestController::pick_text( "  \n ", 'guardado' ) );
	}

	public function test_pick_text_ignores_non_string_values(): void {
		$this->assertSame( 'guardado', RestController::pick_text( array( 'x' ), 'guardado' ) );
		$this->assertSame( 'guardado', RestController::pick_text( 123, 'guardado' ) );
	}
}
