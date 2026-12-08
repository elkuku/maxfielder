# Instalar Maxfielder

Maxfielder es una aplicación [Symfony](https://symfony.com) (PHP 8.5) con una base de datos PostgreSQL. El
frontend usa controladores Stimulus, Bootstrap y [Mapbox GL](https://docs.mapbox.com/mapbox-gl-js/). El código
está en [GitHub](https://github.com/elkuku/maxfielder).

## Instalación local

Necesitas PHP 8.5, Composer, Docker y la [CLI de Symfony](https://symfony.com/download).

```bash
git clone https://github.com/elkuku/maxfielder.git
cd maxfielder
bin/install                    # Docker, la base de datos, las migraciones y el servidor de Symfony
symfony console user-admin     # crear un usuario administrador
```

Luego inicia y detén el entorno con:

```bash
bin/start
bin/stop
```

En el entorno de desarrollo, la página de inicio de sesión tiene un formulario que te conecta como cualquier
usuario existente, sin contraseña.

## Configuración

Pon tus ajustes en `.env.local`:

| Variable | Descripción |
|---|---|
| `DATABASE_URL` | La base de datos PostgreSQL. |
| `OAUTH_GOOGLE_ID`, `OAUTH_GOOGLE_SECRET` | El cliente OAuth de Google para iniciar sesión con Google. |
| `MAPBOX_DEFAULT_TOKEN` | El token de Mapbox compartido para los usuarios que no tienen uno propio. |
| `APP_DEFAULT_LAT`, `APP_DEFAULT_LON`, `APP_DEFAULT_ZOOM` | Dónde se abren los mapas para los usuarios que no configuraron un lugar. |
| `INTEL_URL` | URL base de los enlaces a Ingress Intel en la lista de portales, p. ej. `https://intel.ingress.com/intel`. |

## Los motores de maxfield

Cada usuario elige el motor en su página de perfil:

- **Docker** (el predeterminado, salvo que `MAXFIELD_DEFAULT_ENGINE` diga otra cosa): maxfield en un
  contenedor. Los usuarios pueden indicar su propia imagen; sin una, se usa `MAXFIELD_DOCKER_IMAGE`.
- **Php**: la implementación integrada, `bin/console maxfield:plan`.
- **Python**: el script `maxfield-plan`, desde `MAXFIELDS_EXEC`.

| Variable | Predeterminado | Descripción |
|---|---|---|
| `MAXFIELDS_EXEC` | `maxfield-plan` | El ejecutable de maxfield del motor Python. |
| `MAXFIELD_VERSION` | `4` | Por debajo de 4 se usan las opciones antiguas (`-d`, `-f`, `-n`); desde 4, `--outdir`, `--num_agents`, etc. |
| `MAXFIELD_DEFAULT_ENGINE` | `docker` | El motor de los usuarios que no eligieron uno: `docker`, `php` o `python`. |
| `MAXFIELD_DOCKER_IMAGE` | `maxfield` | La imagen del motor Docker. |

Construye la imagen Docker a partir del fork de maxfield:

```bash
git clone https://github.com/elkuku/maxfield.git
cd maxfield
docker build -t maxfield .
```

Los motores Python y Docker prueban 100 planes de campos al azar (`--num_field_iterations`, configurable en
cada ejecución en el diálogo de recálculo) y se quedan con el de la caminata más corta. Dibujan los gráficos
sobre un fondo de OpenStreetMap, sin clave de API. *Caminar menos* necesita maxfield del fork de elkuku
(diciembre de 2026 o posterior).

Cada ejecución escribe sus archivos en `public/maxfields/<path>/`, con `options.json` (las opciones de la
ejecución), `log.txt` y `pid.txt` (el ID del proceso). La página de estado muestra **Error** cuando el proceso
desaparece antes de terminar, por ejemplo tras el out-of-memory killer, o, en ejecuciones antiguas sin
`pid.txt`, cuando nada cambió en la carpeta durante una hora.

## Vistas previas de los planes

Las imágenes de la lista de planes son archivos SVG dibujados a partir de los portales y enlaces de cada plan.
Los planes nuevos las reciben cuando su ejecución se da por terminada. Para los planes existentes:

```bash
symfony console app:maxfield:previews          # planes sin vista previa
symfony console app:maxfield:previews --force  # todos los planes
```

## Pruebas y calidad del código

```bash
make tests   # PHPUnit, Rector, PHPStan (nivel 10) y PHP CS Fixer
make cs      # corregir el estilo del código
```

La CI de GitHub ejecuta lo mismo en cada pull request. El
[informe de cobertura](https://elkuku.github.io/maxfielder/coverage/) y una
[página de estado](https://elkuku.github.io/maxfielder/status/) se publican junto a esta documentación.

## Esta documentación

La documentación es un sitio [VitePress](https://vitepress.dev) en `docs/`, publicado en GitHub Pages.

```bash
cd docs
npm ci
npm run dev           # vista previa en http://localhost:5173/maxfielder/
npm run screenshots   # volver a tomar las capturas desde el entorno de desarrollo en marcha
```

El script de capturas inicia sesión con el formulario de desarrollo y necesita un plan con portales; mira el
comentario al principio de `docs/scripts/screenshots.mjs`.
