# Maxfielder

Plan Ingress fields at home and play them on the ground. Maxfielder is a PHP frontend for the
[maxfield](https://github.com/tvwenger/maxfield) script: pick the portals on a map, let maxfield work out the
links and fields, then follow the plan on your phone, farming the keys and throwing the links step by step.

**Documentation: [elkuku.github.io/maxfielder](https://elkuku.github.io/maxfielder/)**
([English](https://elkuku.github.io/maxfielder/), [Deutsch](https://elkuku.github.io/maxfielder/de/),
[Español](https://elkuku.github.io/maxfielder/es/))

- [Guide](https://elkuku.github.io/maxfielder/guide/): planning, the result, your profile and importing portals
- [Play](https://elkuku.github.io/maxfielder/play/): the play page, in farm and link mode
- [Developers](https://elkuku.github.io/maxfielder/developers/): setup, configuration and the maxfield engines
- [Status](https://elkuku.github.io/maxfielder/status/) and [test coverage](https://elkuku.github.io/maxfielder/coverage/)

## Quick start

```bash
bin/install                    # Docker, the database, the migrations and the Symfony server
symfony console user-admin     # create an admin user
bin/start                      # and bin/stop
```

The documentation lives in [`docs/`](docs/) (VitePress); see
[This documentation](https://elkuku.github.io/maxfielder/developers/#this-documentation) for how to preview it
and retake the screenshots.

----

Happy fielding `=;)`
