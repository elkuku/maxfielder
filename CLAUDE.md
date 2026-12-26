@AGENTS.md

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Maxfielder is a PHP frontend for the maxfield Python script, built with Symfony 8.2 and PHP 8.5+. It provides an interactive map interface for planning Ingress field operations.

## Common Commands

### Development
```bash
bin/install          # Full setup: Docker, migrations, Symfony server
bin/start            # Start Docker + Symfony dev server
bin/stop             # Stop all services
```

### Testing & Quality
```bash
make tests                     # Full test suite (PHPUnit, Rector dry-run, PHPStan, PHP CS Fixer)
make cs                        # Fix code style with PHP CS Fixer
composer test-phpunit          # PHPUnit only
composer test-phpstan          # PHPStan only
composer ci                    # Run all tests (PHPUnit + PHPStan)
symfony php bin/phpunit --filter=TestName  # Run single test
```

### Database
```bash
symfony console doctrine:migrations:migrate -n
symfony console doctrine:fixtures:load -n
symfony console user-admin     # Create admin user
```

### Assets
```bash
symfony console importmap:install
symfony console asset-map:compile  # Production
```

### Deployment
```bash
bin/deploy           # Production deployment
```

## Known Pitfalls

- PHPStan: fix the reported error. Never add entries to the baseline or `@phpstan-ignore` comments to make it pass.
- Migrations: after `doctrine:migrations:diff`, remove the "Auto-generated Migration" docblock, fill in `getDescription()`, and check that the migration contains only the schema changes of the current task.
- Run PHP and console commands through `symfony php` and `symfony console`. Plain `php` and `bin/console` don't see the env vars of the Docker containers, so database commands fail.

## Branch SamDev: Leaflet maps

On branch `SamDev` the Leaflet maps (maxfield plan, play, admin waypoint map) stay next to the Mapbox maps, chosen by the user's map provider setting. Master removed them in commit 2ee32d8; when merging master, never remove them and resolve conflicts keeping both. See "Branch SamDev: keep the Leaflet maps" in `AGENTS.md`.

## Architecture

### Backend (Symfony 8)
- **Entities**: `src/Entity/` - User (roles: USER/AGENT/ADMIN), Maxfield, Waypoint
- **Services**: `src/Service/` - Business logic (MaxFieldGenerator, MaxFieldHelper, WayPointHelper)
- **Controllers**: `src/Controller/` - Route handlers; `src/Controller/Admin/` - EasyAdmin CRUD
- **Authentication**: Form login + OAuth2 (GitHub, Google) via custom authenticators in `src/Security/`

### Frontend
- **Templates**: Twig in `templates/`, base layouts: `base.html.twig`, `base-map.html.twig`
- **JavaScript**: Stimulus controllers in `assets/controllers/`
- **Maps**: Mapbox GL for all maps; the token is the user's own (profile) or the shared `MAPBOX_DEFAULT_TOKEN` (`App\Service\MapboxToken`, Twig `mapboxToken()`)
- **CSS**: Bootstrap 5.3 + custom styles in `assets/styles/`
- **Assets**: Managed via Symfony Importmap (see `importmap.php`)

### Key Integration
- Maxfield runs with the engine each user picks on the profile page (`UserSettings::$maxfieldEngine`): a Docker container (default, see `MAXFIELD_DEFAULT_ENGINE` and `App\Service\UserSettingsProvider`; the image is a profile setting, `UserSettings::$dockerContainer`, falling back to `MAXFIELD_DOCKER_IMAGE`), the built-in PHP implementation or the Python script (`MAXFIELDS_EXEC`)
- Results stored in `public/maxfields/`
- Each run saves its options (`App\Type\MaxfieldOptions`) as `options.json` next to the output; older plans fall back to parsing `command.txt`. "Re-run" on the result page (`maxfield_generate_variant`) starts a new `-vN` plan with the same or edited options. Maxfield (all engines) picks fields at random, so a re-run with the same options still gives a new plan

## Code Quality Configuration

- **PHPStan**: Level 10, 100% type coverage required, Doctrine-aware via `tests/object-manager.php` (`phpstan.neon.dist`)
- **Rector**: PHP 8.5 sets plus Symfony, Doctrine and PHPUnit rules (`rector.php`)
- **PHP CS Fixer**: `@Symfony` ruleset (`.php-cs-fixer.dist.php`)
- **CI**: `.github/workflows/ci.yml` runs tests, lints, PHPStan, Rector and PHP CS Fixer on every PR; all must pass
- Baseline files exist for managing existing issues

## Environment Variables

Key variables in `.env`:
- `DATABASE_URL` - PostgreSQL connection
- `OAUTH_GOOGLE_*`, `OAUTH_GITHUB_*` - OAuth credentials
- `GOOGLE_API_KEY` - For map services
- `APP_DEFAULT_LAT/LON/ZOOM` - Default map position
- `MAPBOX_DEFAULT_TOKEN` - Shared Mapbox token for users without their own
