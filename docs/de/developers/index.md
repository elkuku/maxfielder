# Maxfielder betreiben

Maxfielder ist eine [Symfony](https://symfony.com)-Anwendung (PHP 8.5) mit einer PostgreSQL-Datenbank. Das
Frontend verwendet Stimulus-Controller, Bootstrap und [Mapbox GL](https://docs.mapbox.com/mapbox-gl-js/). Der
Code liegt auf [GitHub](https://github.com/elkuku/maxfielder).

## Lokale Einrichtung

Du brauchst PHP 8.5, Composer, Docker und die [Symfony CLI](https://symfony.com/download).

```bash
git clone https://github.com/elkuku/maxfielder.git
cd maxfielder
bin/install                    # Docker, die Datenbank, die Migrationen und der Symfony-Server
symfony console user-admin     # einen Admin-Benutzer anlegen
```

Danach startest und stoppst du die Umgebung mit:

```bash
bin/start
bin/stop
```

In der Entwicklungsumgebung hat die Anmeldeseite ein Formular, das dich ohne Passwort als beliebigen
vorhandenen Benutzer anmeldet.

## Konfiguration

Trag deine Einstellungen in `.env.local` ein:

| Variable | Beschreibung |
|---|---|
| `DATABASE_URL` | Die PostgreSQL-Datenbank. |
| `OAUTH_GOOGLE_ID`, `OAUTH_GOOGLE_SECRET` | Der Google-OAuth-Client für die Anmeldung mit Google. |
| `MAPBOX_DEFAULT_TOKEN` | Der gemeinsame Mapbox-Token für Benutzer ohne eigenen. |
| `APP_DEFAULT_LAT`, `APP_DEFAULT_LON`, `APP_DEFAULT_ZOOM` | Wo sich die Karten für Benutzer öffnen, die keinen Ort eingestellt haben. |
| `INTEL_URL` | Basis-URL der Ingress-Intel-Links in der Portalliste, z. B. `https://intel.ingress.com/intel`. |

## Die Maxfield-Engines

Jeder Benutzer wählt die Engine auf seiner Profilseite:

- **Docker** (der Standard, außer `MAXFIELD_DEFAULT_ENGINE` sagt etwas anderes): maxfield in einem Container.
  Benutzer können ein eigenes Image eintragen; ohne eines wird `MAXFIELD_DOCKER_IMAGE` verwendet.
- **Php**: die eingebaute Implementierung, `bin/console maxfield:plan`.
- **Python**: das Skript `maxfield-plan`, aus `MAXFIELDS_EXEC`.

| Variable | Standard | Beschreibung |
|---|---|---|
| `MAXFIELDS_EXEC` | `maxfield-plan` | Das maxfield-Programm der Python-Engine. |
| `MAXFIELD_VERSION` | `4` | Unter 4 werden die alten Optionen (`-d`, `-f`, `-n`) verwendet, ab 4 `--outdir`, `--num_agents` und so weiter. |
| `MAXFIELD_DEFAULT_ENGINE` | `docker` | Die Engine von Benutzern, die keine gewählt haben: `docker`, `php` oder `python`. |
| `MAXFIELD_DOCKER_IMAGE` | `maxfield` | Das Image der Docker-Engine. |

Bau das Docker-Image aus dem maxfield-Fork:

```bash
git clone https://github.com/elkuku/maxfield.git
cd maxfield
docker build -t maxfield .
```

Die Python- und die Docker-Engine probieren 100 zufällige Feldpläne (`--num_field_iterations`, pro Lauf im
Dialog „Neu berechnen“ einstellbar) und behalten den mit dem kürzesten Weg. Sie zeichnen die Grafiken auf einem
OpenStreetMap-Hintergrund, ohne API-Schlüssel. *Weniger laufen* braucht maxfield aus dem elkuku-Fork (Dezember
2026 oder neuer).

Jeder Lauf schreibt seine Dateien nach `public/maxfields/<path>/`, mit `options.json` (den Optionen des Laufs),
`log.txt` und `pid.txt` (der Prozess-ID). Die Statusseite zeigt **Fehler**, wenn der Prozess weg ist, bevor er
fertig war, zum Beispiel nach dem Out-of-Memory-Killer, oder, bei älteren Läufen ohne `pid.txt`, wenn sich im
Ordner eine Stunde lang nichts geändert hat.

## Planvorschauen

Die Bilder in der Planliste sind SVG-Dateien, gezeichnet aus den Portalen und Links jedes Plans. Neue Pläne
bekommen sie, sobald ihr Lauf als fertig erkannt wird. Für vorhandene Pläne:

```bash
symfony console app:maxfield:previews          # Pläne ohne Vorschau
symfony console app:maxfield:previews --force  # alle Pläne
```

## Tests und Codequalität

```bash
make tests   # PHPUnit, Rector, PHPStan (Level 10) und PHP CS Fixer
make cs      # den Codestil korrigieren
```

Die CI auf GitHub führt dasselbe bei jedem Pull Request aus. Der
[Coverage-Bericht](https://elkuku.github.io/maxfielder/coverage/) und eine
[Statusseite](https://elkuku.github.io/maxfielder/status/) werden neben dieser Dokumentation veröffentlicht.

## Diese Dokumentation

Die Dokumentation ist eine [VitePress](https://vitepress.dev)-Seite in `docs/`, veröffentlicht auf GitHub
Pages.

```bash
cd docs
npm ci
npm run dev           # Vorschau unter http://localhost:5173/maxfielder/
npm run screenshots   # die Screenshots aus der laufenden Entwicklungsumgebung neu aufnehmen
```

Das Screenshot-Skript meldet sich über das Entwicklungs-Anmeldeformular an und braucht einen Plan mit
Portalen; siehe den Kommentar oben in `docs/scripts/screenshots.mjs`.
