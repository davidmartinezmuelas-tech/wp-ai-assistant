<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Traduce un codigo HTTP de error de la API a un mensaje seguro para el editor.
 * Se decide siempre por el codigo, nunca por el texto del error del proveedor
 * (puede cambiar y podria revelar detalles internos).
 */
final class HttpErrors {

	public static function message_for( int $status ): string {
		return match ( true ) {
			401 === $status => 'Clave de API no valida.',
			403 === $status => 'La clave de API no tiene permiso para este modelo o la peticion fue bloqueada.',
			404 === $status => 'Modelo no disponible para esta cuenta.',
			429 === $status => 'Limite de uso alcanzado. Reintenta mas tarde.',
			$status >= 500  => 'El servicio de IA esta ocupado. Reintenta mas tarde.',
			default         => 'Error al llamar a la API (HTTP ' . $status . ').',
		};
	}
}
