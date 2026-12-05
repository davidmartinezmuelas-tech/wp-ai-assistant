# Boton "Resumir" en el editor de bloques

## Que se anadio

- `assets/editor.js`: panel "Resumen con IA" en la barra lateral del editor (Gutenberg) con un boton Resumir, el resultado, y "Usar como extracto".
- `src/EditorAssets.php`: encola ese JavaScript solo en el editor.
- `RestController`: el endpoint acepta un parametro opcional `content` (el texto actual del editor).

## Como se conecta todo

1. PHP: el hook `enqueue_block_editor_assets` se dispara cuando WordPress prepara el editor. Ahi `wp_enqueue_script` registra el fichero y declara sus dependencias (`wp-plugins`, `wp-element`, `wp-components`, `wp-data`, `wp-api-fetch`...). WordPress las carga antes, en orden.
2. JS: el editor expone esas librerias como globales (`wp.plugins`, `wp.element`...). No hay build: ni Webpack ni JSX; se usa `createElement` directamente (`el(...)`). Es mas verboso, pero cero herramientas.
3. `registerPlugin` registra el componente; `PluginDocumentSettingPanel` lo pinta como panel plegable del documento.
4. `useSelect` lee del "store" de datos de WordPress (id de la entrada, si el tipo admite extracto). `useDispatch('core/editor').editPost({ excerpt })` escribe en el.
5. `wp.apiFetch` hace la llamada a `/aisa/v1/summarize`. Anade solo el nonce de seguridad y la ruta base, y rechaza con el JSON de error (`WP_Error`) si falla: por eso el mensaje que ve el editor es el de `HttpErrors`.

## Decisiones

- **Se envia el contenido actual del editor**, no solo `post_id`. Si no, el resumen seria del texto guardado y el editor se confundiria con cambios sin guardar. El servidor usa `content` si viene y, si no, el de la base de datos (`pick_text`, con test). No amplia permisos: quien lo envia ya pasa `edit_post`.
- **React escapa el texto** que se pinta: aunque la IA devolviera HTML, saldria literal. En un panel hecho a mano con `innerHTML` habria que escapar tu mismo.
- **"Usar como extracto" solo aparece si el tipo de contenido lo soporta** (las entradas si, las paginas no). Se comprueba con `getPostType().supports.excerpt`.
- **Sin tests de JS**: habria que montar Node con Jest. Para este tamano, no compensa; se comprueba la sintaxis en CI y se probo a mano en el navegador.

## Pruebas hechas en el navegador

- El panel aparece en entradas y paginas.
- Resumir devuelve el resumen en ~1 s.
- "Usar como extracto" rellena el extracto.
- Cambiando el contenido sin guardar y pulsando Resumir, el resumen habla del contenido nuevo.

## Ejercicio

1. En el editor, escribe un parrafo nuevo sin guardar y pulsa Resumir.
2. Cambia el modelo en Ajustes > AI Summary y compara resumenes.
3. Abre las herramientas de desarrollo (F12), pestana Network, pulsa Resumir y mira la peticion `summarize` y su respuesta.
