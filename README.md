# WP AI Assistant

Plugin de WordPress que resume entradas usando la API de Claude. Proyecto de aprendizaje de WordPress y PHP, construido en publico.

Estado: fases 0 a 4 hechas (plugin, ajustes, REST, cliente de Claude, tests y CI). Falta probar con clave real y despliegue.

## Requisitos

- Docker Desktop
- Git

No hace falta instalar PHP ni WordPress en el PC: todo corre en contenedores.

## Arranque

```powershell
Copy-Item .env.example .env   # edita .env y pon contrasenas
docker compose up -d
```

Abre http://localhost:8080, completa el instalador de WordPress, ve a Plugins y activa "AI Summary Assistant". Crea una entrada con el shortcode `[aisa_hello]` para comprobar que funciona.

Parar: `docker compose down`. Borrar tambien los datos: `docker compose down -v`.

## Estructura

- `docker-compose.yml`: WordPress + MariaDB
- `plugin/ai-summary-assistant/`: el plugin (se monta dentro del contenedor)
- `docs/`: notas de aprendizaje por fase

## Fases

0. Entorno y plugin minimo (shortcode)
1. PHP basico y estructura del plugin con clases
2. Pagina de ajustes y endpoint REST
3. Llamada a la API de Claude (hecho, probado con respuestas simuladas)
4. Tests (PHPUnit) y CI (GitHub Actions) (hecho)
5. Despliegue

## Seguridad

La clave de la API va en `.env`, que esta en `.gitignore`. Nunca se sube al repositorio.

## Tests

```powershell
docker run --rm -v "${PWD}:/app" -w /app composer:2 composer install
docker run --rm -v "${PWD}:/app" -w /app php:8.3-cli php vendor/bin/phpunit
```

## Privacidad

Con clave de API configurada, el contenido de la entrada se envia a Anthropic para generar el resumen. Sin clave, el plugin usa un resumidor local que no envia nada.
