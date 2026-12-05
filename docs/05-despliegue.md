# Despliegue

"Desplegar" un plugin de WordPress no es lo mismo que desplegar una web: el plugin se distribuye y cada sitio lo instala. Hay tres niveles, de menos a mas compromiso.

## 1. Demo en el navegador: WordPress Playground

`blueprint.json` describe un WordPress temporal que corre entero en el navegador (PHP compilado a WebAssembly). Pasos del blueprint: iniciar sesion, instalar el plugin desde este repositorio (`git:directory`, carpeta `plugin/ai-summary-assistant`), y actualizar una entrada de ejemplo. Se abre con la URL de Playground y `?blueprint-url=` apuntando al fichero en GitHub.

Coste cero, sin servidor. Limitacion: no hay clave de API, asi que usa el resumidor local.

## 2. Release descargable con GitHub Actions

`.github/workflows/release.yml` se dispara al subir una etiqueta `v*`: pasa los tests, empaqueta SOLO la carpeta del plugin en un `.zip` (sin tests ni Docker) y lo publica como release. Ese zip se instala en cualquier WordPress desde Plugins, Anadir plugin, Subir.

```powershell
git tag v0.6.0
git push origin v0.6.0
```

Importante: la version de la etiqueta debe coincidir con `Version:` de la cabecera del plugin.

## 3. Claves en un sitio real

En Docker usamos variables de entorno. En un hosting compartido normalmente no se pueden definir, y lo habitual en WordPress es una constante en `wp-config.php`. `Settings::api_key_for` busca primero la constante y despues la variable de entorno, y nunca guarda la clave en la base de datos.

## Lo que NO se ha hecho

- Hosting real con dominio: requiere cuenta, pago y mantenimiento (actualizaciones, copias de seguridad, HTTPS). Para un proyecto de aprendizaje, la demo y el release bastan.
- Publicar en el directorio oficial de plugins de WordPress.org: pide revision manual, un `readme.txt` con formato propio y cumplir sus normas (por ejemplo, avisar claramente de que se envian datos a un servicio externo).

## Ejercicio

1. Abre la demo de Playground desde el README y pulsa Resumir.
2. Cambia en el blueprint el texto de la entrada de ejemplo, sube el cambio y recarga la demo.
3. Lee `release.yml` e identifica que pasaria si falla un test.
