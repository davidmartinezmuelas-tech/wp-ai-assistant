<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resumidor de prueba sin IA: devuelve las primeras palabras del texto.
 * Sirve para probar el endpoint antes de conectar con Claude.
 */
final class LocalSummarizer implements Summarizer {

	private const MAX_WORDS = 40;

	public function summarize( string $text ): string {
		$clean = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) ?? '' );
		if ( '' === $clean ) {
			throw new \RuntimeException( 'El texto esta vacio.' );
		}
		return wp_trim_words( $clean, self::MAX_WORDS, '...' );
	}
}
