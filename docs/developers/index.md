# Running Maxfielder

Maxfielder is a [Symfony](https://symfony.com) application (PHP 8.5) with a PostgreSQL database. The
frontend uses Stimulus controllers, Bootstrap and [Mapbox GL](https://docs.mapbox.com/mapbox-gl-js/). The
code is on [GitHub](https://github.com/elkuku/maxfielder).

## Local setup

You need PHP 8.5, Composer, Docker and the [Symfony CLI](https://symfony.com/download).

```bash
git clone https://github.com/elkuku/maxfielder.git
cd maxfielder
bin/install                    # Docker, the database, the migrations and the Symfony server
symfony console user-admin     # create an admin user
```

Then start and stop the environment with:

```bash
bin/start
bin/stop
```

In the dev environment, the login page has a form that signs you in as any existing user, without a
password.

## Configuration

Put your settings into `.env.local`:

| Variable | Description |
|---|---|
| `DATABASE_URL` | The PostgreSQL database. |
| `OAUTH_GOOGLE_ID`, `OAUTH_GOOGLE_SECRET` | The Google OAuth client for *Sign in with Google*. |
| `MAPBOX_DEFAULT_TOKEN` | The shared Mapbox token for users without one of their own. |
| `APP_DEFAULT_LAT`, `APP_DEFAULT_LON`, `APP_DEFAULT_ZOOM` | Where the maps open for users who did not set a place. |
| `INTEL_URL` | Base URL of the Ingress Intel links in the portal list, e.g. `https://intel.ingress.com/intel`. |

## The maxfield engines

Each user picks the engine on their profile page:

- **Docker** (the default unless `MAXFIELD_DEFAULT_ENGINE` says otherwise): maxfield in a container. Users
  can enter their own image; without one, `MAXFIELD_DOCKER_IMAGE` is used.
- **Php**: the built-in implementation, `bin/console maxfield:plan`.
- **Python**: the `maxfield-plan` script, from `MAXFIELDS_EXEC`.

| Variable | Default | Description |
|---|---|---|
| `MAXFIELDS_EXEC` | `maxfield-plan` | The maxfield executable of the Python engine. |
| `MAXFIELD_VERSION` | `4` | Below 4, the legacy flags (`-d`, `-f`, `-n`) are used; from 4 on `--outdir`, `--num_agents` and so on. |
| `MAXFIELD_DEFAULT_ENGINE` | `docker` | The engine of users who did not pick one: `docker`, `php` or `python`. |
| `MAXFIELD_DOCKER_IMAGE` | `maxfield` | The image of the Docker engine. |

Build the Docker image from the maxfield fork:

```bash
git clone https://github.com/elkuku/maxfield.git
cd maxfield
docker build -t maxfield .
```

The Python and Docker engines try 100 random field plans (`--num_field_iterations`, set per run in the
re-run dialog) and keep the one with the shortest walk. They draw the plots on an OpenStreetMap background,
without an API key. *Walk less* needs maxfield from the elkuku fork (December 2026 or newer).

Each run writes its files to `public/maxfields/<path>/`, with `options.json` (the options of the run),
`log.txt` and `pid.txt` (the process ID). The status page shows **Error** when the process is gone before it
finished, for example after the out-of-memory killer, or, for older runs without `pid.txt`, when nothing
changed in the folder for an hour.

## Plan previews

The pictures in the plan list are SVG files drawn from each plan's portals and links. New plans get them when
their run is seen as finished. For existing plans:

```bash
symfony console app:maxfield:previews          # plans without previews
symfony console app:maxfield:previews --force  # all plans
```

## Tests and code quality

```bash
make tests   # PHPUnit, Rector, PHPStan (level 10) and PHP CS Fixer
make cs      # fix the code style
```

The CI on GitHub runs the same on every pull request. The
[coverage report](https://elkuku.github.io/maxfielder/coverage/) and a
[status page](https://elkuku.github.io/maxfielder/status/) are published next to this documentation.

## This documentation

The documentation is a [VitePress](https://vitepress.dev) site in `docs/`, published on GitHub Pages.

```bash
cd docs
npm ci
npm run dev           # preview at http://localhost:5173/maxfielder/
npm run screenshots   # retake the screenshots from the running dev environment
```

The screenshot script signs in with the dev login form and needs a plan with portals; see the comment at the
top of `docs/scripts/screenshots.mjs`.
