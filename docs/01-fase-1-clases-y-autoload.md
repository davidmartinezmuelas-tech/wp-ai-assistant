# Fase 1: clases, namespaces y autoload

## Que cambia respecto a la fase 0

El fichero principal ya no contiene logica. Solo hace tres cosas: cabecera del plugin, autoload, y arrancar la clase `Plugin`. La logica vive en `src/`.

## Conceptos PHP que aparecen

- `declare( strict_types=1 )`: PHP deja de convertir tipos en silencio (`"5"` ya no vale donde se pide `int`). Menos bugs raros. Equivale a la disciplina de TypeScript en modo estricto.
- Namespace (`namespace AiSummaryAssistant;`): como un "paquete". Evita choques de nombres con otros plugins. WordPress es global y hay miles de plugins: sin namespace, dos plugins con una clase `Settings` se rompen entre si.
- Tipos de retorno (`: string`, `: void`): igual que en TypeScript/Kotlin.
- `final class`: no se puede heredar. Por defecto, final salvo que haya motivo.
- `str_starts_with`: funcion de PHP 8. Por eso el plugin pide PHP 8.1 (`Requires PHP`).

## Autoload PSR-4

PSR-4 es la convencion: el nombre de la clase dice donde esta el fichero. `AiSummaryAssistant\Plugin` esta en `src/Plugin.php`. `spl_autoload_register` registra una funcion que PHP llama la primera vez que se usa una clase desconocida; la funcion hace el `require`. En la fase 4 pasaremos a Composer, que hace exactamente esto de forma estandar.

## Hook nuevo: `plugins_loaded`

Se dispara cuando WordPress ya cargo todos los plugins. Es el sitio seguro para arrancar el tuyo.

## Shortcode con atributos

`[aisa_hello name="David"]` muestra "Hola David, ...". `shortcode_atts` rellena valores por defecto. Importante: el atributo viene del usuario, asi que se escapa al imprimir (`esc_html`).

## Ejercicio

1. Crea una pagina con `[aisa_hello name="<b>x</b>"]` y comprueba que sale el texto literal, sin negrita (eso es lo que hace `esc_html`).
2. Quita `esc_html` a proposito y repite: eso seria una vulnerabilidad XSS real.
3. Cambia el nombre de `Plugin.php` a `plugin.php` y mira el error. En Windows funciona, en Linux no: el contenedor es Linux y distingue mayusculas.
