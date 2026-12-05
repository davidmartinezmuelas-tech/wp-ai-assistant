# Fase 0: conceptos

## Que hay en el repo y por que

- `docker-compose.yml`: define dos contenedores. `db` (MariaDB, la base de datos que usa WordPress, equivalente a MySQL) y `wordpress` (Apache + PHP 8.3 + WordPress ya instalado). Se hablan por la red interna de Docker: WordPress llega a la base de datos con el host `db`.
- Volumen `./plugin/ai-summary-assistant:/var/www/html/wp-content/plugins/ai-summary-assistant`: carpeta de tu PC "montada" dentro del contenedor. Editas aqui, WordPress lo ve al momento. Sin esto tendrias que copiar ficheros dentro del contenedor a cada cambio.
- `.env`: contrasenas y clave de API. Docker Compose lo lee solo. Nunca va a git.

## Como funciona un plugin de WordPress

Un plugin es una carpeta con un fichero `.php` que empieza con un comentario de cabecera (`Plugin Name: ...`). WordPress escanea `wp-content/plugins/`, lee esa cabecera y lo lista en el panel.

## Hooks: la idea central de WordPress

WordPress no se modifica: se engancha. Hay dos tipos:

- Actions: "cuando pase X, ejecuta mi funcion" (`add_action`).
- Filters: "antes de mostrar X, dejame cambiarlo" (`add_filter`).

`add_shortcode` es un caso parecido: registras un nombre (`aisa_hello`) y una funcion. Cuando WordPress encuentra `[aisa_hello]` en un texto, llama a tu funcion y pone lo que devuelve.

## Detalles de seguridad ya presentes

- `if ( ! defined( 'ABSPATH' ) ) exit;` evita que el fichero se ejecute fuera de WordPress.
- `esc_html__()` traduce y escapa la salida. Regla: escapar siempre lo que se imprime (esc_html, esc_attr, esc_url) y sanear siempre lo que entra (sanitize_text_field...).

## Ejercicio

1. Arranca el entorno, activa el plugin y crea una entrada con `[aisa_hello]`.
2. Cambia el texto en el PHP, guarda y recarga la entrada. Comprueba que se actualiza sin reiniciar nada.
3. Rompe el PHP a proposito (quita un `;`) y mira el error: `WORDPRESS_DEBUG` esta activo para verlo.
