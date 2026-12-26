# Leaflet restore (SamDev)

Bring back the Leaflet maps that master commit 2ee32d8 removed, next to the current Mapbox maps, selectable per user, and tell agents never to drop them when merging master.

## Specs

- S1: "puedes traer leatlef para mi rama" — Leaflet maps are available again on branch SamDev.
- S2: Strategy chosen by the user: "Revertir el commit completo" — the user map-provider selector in the profile comes back, and Leaflet replaces the current pages when it is selected.
- S3: Maps chosen by the user: "Plan (crear maxfield)", "Play (ver/jugar el maxfield)", "Mapa del admin (editar waypoints)".
- S4: "especificar en el agent que cuando traiga master no me quite ese mapa" — agent instructions state that merging master must keep the Leaflet maps.

## Tasks

- T1 (S1-S3): Restore map provider setting (enum, user param, settings, profile form) — route: inline — commit: pending
- T2 (S1-S3): Restore Leaflet plan page and dispatch by provider — route: inline — commit: pending
- T3 (S1-S3): Restore Leaflet play page and dispatch by provider — route: inline — commit: pending
- T4 (S1-S3): Restore Leaflet admin map edit and dispatch by provider — route: inline — commit: pending
- T5 (S4): Add Leaflet-preservation rule to AGENTS.md and CLAUDE.md — route: inline — commit: pending
- T6 (S1-S4): Checks (PHPStan, PHPUnit, Twig lint) and manual check on maxfielder.test — route: inline — commit: n/a

## Log

- L1: "F, puedes traer leatlef para mi rama y especificar en el agent que cuando traiga master no me quite ese mapa"
- L2: User answers: strategy "Revertir el commit completo"; maps "Plan (crear maxfield), Play (ver/jugar el maxfield), Mapa del admin (editar waypoints)" (profile map not selected).
- L3: Literal `git revert 2ee32d8` gave 14 conflicts and would restore outdated Mapbox plan2/play2 code, losing 43 later master commits; aborted. Decision: keep current Mapbox pages untouched, restore Leaflet versions from 2ee32d8^ as separate files, dispatch by the restored provider setting (same user-facing result as the revert).
