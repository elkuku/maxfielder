# Leaflet restore (SamDev)

Bring back the Leaflet maps that master commit 2ee32d8 removed, next to the current Mapbox maps, selectable per user, and tell agents never to drop them when merging master.

## Specs

- S1: "puedes traer leatlef para mi rama" — Leaflet maps are available again on branch SamDev.
- S2: Strategy chosen by the user: "Revertir el commit completo" — the user map-provider selector in the profile comes back, and Leaflet replaces the current pages when it is selected.
- S3: Maps chosen by the user: "Plan (crear maxfield)", "Play (ver/jugar el maxfield)", "Mapa del admin (editar waypoints)".
- S4: "especificar en el agent que cuando traiga master no me quite ese mapa" — agent instructions state that merging master must keep the Leaflet maps.

## Tasks

- T1 (S1-S3): Restore map provider setting (enum, user param, settings, profile form) — route: inline — commit: 43e3ae0
- T2 (S1-S3): Restore Leaflet plan page and dispatch by provider — route: inline — commit: 510ccc3
- T3 (S1-S3): Restore Leaflet play page and dispatch by provider — route: inline — commit: f737b37
- T4 (S1-S3): Restore Leaflet admin map edit and dispatch by provider — route: inline — commit: fc65f0e
- T5 (S4): Add Leaflet-preservation rule to AGENTS.md and CLAUDE.md — route: inline — commit: 915b4f3
- T6 (S1-S4): Checks (PHPStan, PHPUnit, Twig lint) and manual check on maxfielder.test — route: inline — commit: n/a

## Log

- L1: "F, puedes traer leatlef para mi rama y especificar en el agent que cuando traiga master no me quite ese mapa"
- L2: User answers: strategy "Revertir el commit completo"; maps "Plan (crear maxfield), Play (ver/jugar el maxfield), Mapa del admin (editar waypoints)" (profile map not selected).
- L3: Literal `git revert 2ee32d8` gave 14 conflicts and would restore outdated Mapbox plan2/play2 code, losing 43 later master commits; aborted. Decision: keep current Mapbox pages untouched, restore Leaflet versions from 2ee32d8^ as separate files, dispatch by the restored provider setting (same user-facing result as the revert).
- L4: T1 done (43e3ae0): `MapProvidersEnum` (leaflet|mapbox), `UserSettings::$mapProvider` (default mapbox, so master tests keep passing), `User::getUserParams()` reads param `mapProvider` (invalid -> mapbox), profile field `mapProvider` (empty_data mapbox). Tests in `tests/Leaflet/`.
- L5: Explorer findings for T2-T4 (old = `2ee32d8^`, extract with `git show '2ee32d8^:<path>'`; removed list: `git diff --name-status 2ee32d8^ 2ee32d8`):
  - Old Leaflet files: `assets/controllers/{maxfield-plan,maxfield-play,map-edit}_controller.js`, `templates/maxfield/{plan,play}.html.twig`, `templates/maps/edit.html.twig`, `assets/styles/maxfield/plan.css`, `assets/styles/map/{edit,play,maxfield}.css`, `public/images/leaflet/map-marker/*.png` (4), Leaflet entries in old `importmap.php` (around lines 47-60). Those paths now hold Mapbox code (except removed ones), so restored Leaflet files need NEW names.
  - Plan: old template passed `defaultLat/defaultLon/defaultZoom`; HEAD plan action passes `lat/lon/zoom`. JS fetches `/waypoints_map?bounds=...` (still exists, same `{id,name,lat,lng}` shape). The modal posts to `export-maxfields`, which at HEAD requires the `submit` CSRF token (see current Mapbox plan template).
  - Play: old template passed `path`, serialized `jsonData`, `waypointIdMap`; HEAD play action passes `maxfield`, `mapboxStylesOptions`, `mapboxProfilesOptions`, `defaultStyle`, `defaultProfile`; data available via `MaxFieldHelper` (getMaxField/parser + `getWaypointsIdMap()`) and route `maxfield_get_data`. BREAKAGE: old JS calls `/maxfield/get-user-keys/` and `/maxfield/submit-user-keys/`; HEAD uses `/maxfield/get-user-data/` and `/maxfield/submit-user-data/` with CSRF (see `assets/lib/MapDataLoader.js`, `assets/lib/csrf.js`).
  - Edit (admin waypoints): old Leaflet template needs no variables; JS fetches `/waypoints_map` and `/waypoints_info/{id}` (both still exist). Action: `src/Controller/MapController.php`.
  - `base-map.html.twig` keeps its blocks but shows a Mapbox-key notice unconditionally; HEAD `assets/styles/map/{edit,play}.css` now style Mapbox layouts.
- L6: Design for T2-T4 (merge-friendly): Leaflet files live in their own paths: Stimulus `assets/controllers/leaflet-plan_controller.js`, `leaflet-play_controller.js`, `leaflet-map-edit_controller.js`; templates `templates/leaflet/maxfield/plan.html.twig`, `templates/leaflet/maxfield/play.html.twig`, `templates/leaflet/maps/edit.html.twig`; CSS under `assets/styles/leaflet/`; marker images back at `public/images/leaflet/map-marker/`. Existing actions (plan, play, admin edit) get a minimal early branch: when the user's `mapProvider` is leaflet, render the Leaflet template; otherwise unchanged. Mapbox code stays untouched.
