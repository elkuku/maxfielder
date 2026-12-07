# Maxfielder

Project page: [status](https://elkuku.github.io/maxfielder/)

This is a PHP frontend for the [maxfield](https://github.com/tvwenger/maxfield) Python script.

Plan and Play.

### Local DEV setup

* Clone the repo then use the `bin/install` command or execute the script content manually.
* Use `symfony console user-admin` to create an admin user.
* Use the `bin/start` and `bin/stop` scripts to start and stop the environment.

```shell
bin/start
```
```shell
bin/stop
```

### Import

Two import formats are supported.

**KExport** (IITC export by elkuku)

Use the IITC community plugin:

* https://iitc.app/community_plugins#export-by-elkuku

Expected format:
```json
[{"guid":"...","title":"Portal Name","lat":0.0,"lng":0.0,"image":"..."}]
```

**Multi Export JSON** (portal multi export by modkin)

Use the IITC plugin to export portals in JSON format:

* https://raw.githubusercontent.com/IITC-CE/Community-plugins/master/dist/modkin/multi_export.user.js

Expected format:
```json
[{"guid":"...","title":"Portal Name","coordinates":{"lat":0.0,"lng":0.0},"image":"..."}]
```

Paste either format into the one text field on the import page (or drop the `.json` file on it); the format is detected automatically. **Download portal images** also fetches the portal images, and **Update existing portals** overwrites stored portals with matching coordinates. The page sends the list in batches and shows the progress and the result of every portal (new, updated, GUID added, unchanged, skipped, invalid, and the image result).

### Maps

All maps use [Mapbox GL](https://docs.mapbox.com/mapbox-gl-js/). Each user can enter their own Mapbox access token on the profile page; users without one get the shared token from `MAPBOX_DEFAULT_TOKEN` (set it in `.env.local`). The home page, the maps and the profile page ask these users to add their own free token, so the shared quota is not used up.

The plan previews on the home page and in the search are SVG images drawn from each plan's portals and links (`preview-light.svg`, `preview-dark.svg`). New plans get them when their run is seen as finished. Create them for existing plans with:

```bash
symfony console app:maxfield:previews          # only plans without previews
symfony console app:maxfield:previews --force  # all plans
```

### Maxfield generator options

Each user picks the maxfield engine on their profile page: **Docker** (the maxfield container; the default unless `MAXFIELD_DEFAULT_ENGINE` says otherwise), **Php** (the built-in implementation, `bin/console maxfield:plan`) or **Python** (the external `maxfield-plan` script). Users can enter their own Docker image on the profile page; without one the image from `MAXFIELD_DOCKER_IMAGE` is used. The engines and the generator are configured via `.env.local` variables:

| Variable | Default | Description |
|---|---|---|
| `MAXFIELDS_EXEC` | `maxfield-plan` | Path/name of the maxfield executable, used by the Python engine. |
| `MAXFIELD_VERSION` | `4` | Maxfield version. Values `< 4` use the legacy Python CLI flags (`-d`, `-f`, `-n`). Version `4+` uses `--outdir`, `--num_agents`, etc. |
| `MAXFIELD_DEFAULT_ENGINE` | `docker` | Engine for users who did not pick one on their profile page (`docker`, `php` or `python`). |
| `MAXFIELD_DOCKER_IMAGE` | `maxfield` | Docker image of the Docker engine for users who did not enter one on their profile page. |
| `INTEL_URL` | _(empty)_ | Base URL for Ingress Intel links embedded in the portal list (e.g. `https://intel.ingress.com/intel`). |

Generator options available on the generate page:

| Option | Flag passed | Description |
|---|---|---|
| Skip plots | `--skip_plots` | Skip generating static field plot images. |
| Skip step plots | `--skip_step_plots` | Skip generating per-step plot images. |
| Skip map background | `--skip_map_background` | Python/Docker engines only: don't download the OpenStreetMap background for the plots (smaller files, no network access). |
| Walk less | `--walk_less` | Python/Docker engines only: optimize harder for a short walk, accepting more keys at some portals. Takes about twice as long. Needs maxfield from the elkuku fork (Dec 2026 or newer); older Docker images reject the flag. |

The Python and Docker engines try 100 random field plans (`--num_field_iterations 100`) and keep the one with the shortest walk.

Each run writes `log.txt` and `pid.txt` (the PID of the maxfield process) into its folder under `public/maxfields/`. The status page shows **error** when the run's process is gone before it finished (for example killed by the out-of-memory killer), or, for older runs without `pid.txt`, when nothing changed in the folder for an hour.

The Python and Docker engines draw the plots on an OpenStreetMap background (downloaded from the OSM tile server, no
API key needed). The Google Maps API key options were removed from maxfield.

### Maxfield docker container
Build the image from the maxfield fork, then pick the **Docker** engine on your profile page and enter the image name
(here `maxfield`) as the **Docker Container ID**:

```bash
git clone https://github.com/elkuku/maxfield.git
cd maxfield
docker build -t maxfield .
```

----

Happy fielding `=;)`
