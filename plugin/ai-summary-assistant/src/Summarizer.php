<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contrato: cualquier clase que sepa resumir un texto.
 * Fase 2: implementacion local de prueba. Fase 3: implementacion con Claude.
 * Como RestController solo conoce esta interfaz, cambiar de una a otra no toca el endpoint.
 */
interface Summarizer {

	/**
	 * @throws \RuntimeException Si no se puede generar el resumen.
	 */
	public function summarize( string $text ): string;
}
