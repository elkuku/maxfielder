# Maxfielder

Project page: [elkuku.github.io/maxfielder](https://elkuku.github.io/maxfielder/), with the [code coverage report](https://elkuku.github.io/maxfielder/coverage/) of the latest `master`.
It is published by the GitHub Pages workflow after CI passes on `master`.

This is a PHP frontend for the [maxfield](https://github.com/tvwenger/maxfield) python script.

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

### Deployment

Push to the `elkuku.dev` git remote (Plesk); `bin/deploy` runs on the server after each pull. It turns maintenance
mode on, runs `composer install`, the asset compiler and the migrations, and turns maintenance mode off again, but only
if `bin/console about` succeeds. If a step fails, the site stays in maintenance mode; fix the problem and deploy again.

While maintenance mode is on, `public/index.php` answers every request with the static page
`templates/maintenance.html` (English, Spanish and German at once) and status 503, except requests from the
IP addresses or CIDR ranges given to `on`, e.g. your own, to check the site. Turn it on or off by hand, or show its status:

```shell
bin/maintenance on [IP|CIDR ...]
bin/maintenance off
bin/maintenance status
```

If maintenance mode was turned on with `bin/maintenance`, `bin/deploy` leaves it on.
`bin/deploy`, `bin/maintenance` and `bin/maintenance.php` come from [elkuku/symfony-utils](https://github.com/elkuku/symfony-utils);
don't edit them here: project-specific deploy steps go into `bin/deploy.pre`, `bin/deploy.pre-migrate` or `bin/deploy.post`. `bin/deploy`, `bin/install`, `bin/start` and `bin/stop` run the scripts of that package from `vendor/`, so `composer update elkuku/symfony-utils` updates them (a new deploy script takes effect one deploy later). Only when a release changes the stubs or the maintenance scripts, get them with `composer recipes:install elkuku/symfony-utils --force --reset`.

### Import

Two import formats are supported. Paste the JSON data into the corresponding field on the import page.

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

Both formats support an optional **Import Images** checkbox to download portal images, and a **Force Update** checkbox to overwrite existing waypoints with matching coordinates.

### Maxfield generator options

Each user picks the maxfield engine on their profile page: **Php** (the built-in implementation, `bin/console maxfield:plan`; the default), **Python** (the external `maxfield-plan` script) or **Docker** (the maxfield container; the user enters its image ID on the profile page too). The Python engine and the generator are configured via `.env.local` variables:

| Variable | Default | Description |
|---|---|---|
| `MAXFIELDS_EXEC` | `maxfield-plan` | Path/name of the maxfield executable, used by the Python engine. |
| `MAXFIELD_VERSION` | `4` | Maxfield version. Values `< 4` use the legacy Python CLI flags (`-d`, `-f`, `-n`). Version `4+` uses `--outdir`, `--num_agents`, etc. |
| `INTEL_URL` | _(empty)_ | Base URL for Ingress Intel links embedded in the portal list (e.g. `https://intel.ingress.com/intel`). |
| `GOOGLE_API_KEY` / `GOOGLE_API_SECRET` | _(empty)_ | Google Maps API credentials. When provided, they are passed to the external maxfield command for map generation. |

Generator options available on the generate page:

| Option | Flag passed | Description |
|---|---|---|
| Skip plots | `--skip_plots` | Skip generating static field plot images. |
| Skip step plots | `--skip_step_plots` | Skip generating per-step plot images. |

### Maxfield docker container
There is a maxfield docker container at https://hub.docker.com/r/nikp3h/maxfield. To use it in this frontend, pull the
image, find its ID with `docker images` (e.g. `db53e0717976`), then pick the **Docker** engine on your profile page and
enter it as the **Docker Container ID**.
----

Happy fielding `=;)`

https://leaflet-extras.github.io/leaflet-providers/preview/
