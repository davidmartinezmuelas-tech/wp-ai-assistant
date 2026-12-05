<?php
declare( strict_types=1 );

// Los ficheros del plugin salen si ABSPATH no existe (guard de seguridad de WordPress).
// En los tests no hay WordPress, asi que lo definimos nosotros.
define( 'ABSPATH', __DIR__ . '/' );

require dirname( __DIR__ ) . '/vendor/autoload.php';
