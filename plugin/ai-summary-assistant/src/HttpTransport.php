<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transporte real: wp_remote_post. WordPress gestiona SSL, proxies y timeouts.
 * Los clientes reciben una funcion con esta misma firma, asi en los tests se sustituye por una falsa.
 */
final class HttpTransport {

	/**
	 * @param array<string,string> $headers
	 * @return array{0:int,1:string} [codigo HTTP, cuerpo]
	 * @throws \RuntimeException Si no hay conexion.
	 */
	public static function post( string $url, array $headers, string $json ): array {
		$response = wp_remote_post(
			$url,
			array(
				'headers' => $headers,
				'body'    => $json,
				'timeout' => 60,
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new \RuntimeException( 'No se pudo conectar con la API.' );
		}

		return array(
			(int) wp_remote_retrieve_response_code( $response ),
			(string) wp_remote_retrieve_body( $response ),
		);
	}
}
