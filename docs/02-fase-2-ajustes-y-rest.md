# Fase 2: ajustes y endpoint REST

## Piezas nuevas

- `Settings.php`: pagina en Ajustes > AI Summary con un desplegable de modelo.
- `RestController.php`: endpoint `POST /wp-json/aisa/v1/summarize` con `{ "post_id": 123 }`.
- `Summarizer.php` (interfaz) y `LocalSummarizer.php`: resumidor de prueba sin IA.

## Settings API de WordPress

Tres pasos que siempre van juntos:

1. `register_setting()` dice a WordPress que la opcion existe y como sanearla.
2. `settings_fields()` en el formulario imprime el nonce y campos ocultos.
3. El formulario apunta a `options.php`, que valida el nonce, llama a tu `sanitize_callback` y guarda con `update_option`.

`sanitize_model` usa lista blanca: si llega un valor que no esta en la lista, se ignora. Mejor que intentar "limpiar" valores raros.

## La clave de la API no se guarda en la base de datos

Se lee de la variable de entorno `ANTHROPIC_API_KEY` con `getenv`. Motivo: lo que esta en la base de datos acaba en copias de seguridad, exportaciones y capturas. Una variable de entorno vive solo en el servidor. La pagina de ajustes solo muestra si esta configurada, nunca su valor.

## REST API

- `register_rest_route( namespace, ruta, opciones )` dentro del hook `rest_api_init`.
- `permission_callback` es obligatorio en la practica: decide quien puede llamar. Aqui `current_user_can( 'edit_post', $id )`. Sin el, cualquiera podria gastar tu cuota de Claude.
- `args` declara y valida parametros. `sanitize_callback => absint` convierte a entero positivo.
- Se devuelve `WP_REST_Response` si todo va bien y `WP_Error` con `status` si no.

Resultado de las pruebas hechas:

| Caso | Respuesta |
|---|---|
| Sin login | 401 `rest_forbidden` |
| Con login, entrada valida | 200 con resumen |
| Falta `post_id` | 400 `rest_missing_callback_param` |
| `post_id` inexistente o invalido | 403 (no revela si la entrada existe) |

## Interfaz y inyeccion de dependencias

`RestController` recibe un `Summarizer` en el constructor y no sabe cual es. En fase 3 se le pasa uno que llama a Claude y el endpoint no cambia. En los tests se le pasa uno falso. Es el patron mas util para poder testear.

## Ejercicio

1. Abre Ajustes > AI Summary, cambia el modelo, guarda y recarga: debe recordarlo.
2. Intenta guardar un modelo inventado con las herramientas del navegador (edita el `value` de una opcion): debe volver al valor por defecto.
3. Llama al endpoint desde la consola del navegador estando logueado en el admin (necesitas la cabecera `X-WP-Nonce`).
