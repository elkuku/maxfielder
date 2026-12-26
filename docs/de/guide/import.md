# Portale importieren

Du kannst nur mit den Portalen planen, die Maxfielder kennt. Administratoren fügen sie aus IITC hinzu, der
Ingress-Intel-Karte mit Plugins: Öffne **Admin → Import** in der oberen Leiste.

<img class="shot-web light-only" src="/screenshots/de/import-light.jpg" alt="Die Import-Seite">
<img class="shot-web dark-only" src="/screenshots/de/import-dark.jpg" alt="Die Import-Seite">

## Die Portale aus IITC exportieren

Nimm eines dieser IITC-Plugins:

- [**KExport**](https://iitc.app/community_plugins#export-by-elkuku) (export by elkuku): exportiert die Portale
  im Sichtbereich oder in einem Polygon als JSON.
- [**Multi Export**](https://raw.githubusercontent.com/IITC-CE/Community-plugins/master/dist/modkin/multi_export.user.js)
  (portal multi export by modkin): exportiert die Portale als JSON.

Maxfielder erkennt beide Formate von selbst.

## Sie importieren

1. Füge den Export in die **Portalliste** ein, oder zieh die `.json`-Datei darauf. Maxfielder zeigt das Format
   und die Zahl der gefundenen Portale.
2. Wähle die Optionen:
   - **Portalbilder herunterladen**: holt auch die Bilder der Portale, für die Spielen-Seite und das
     Ergebnis. Langsamer: Der Import sendet dann 5 Portale auf einmal.
   - **Vorhandene Portale aktualisieren**: überschreibt den Namen und das Bild von Portalen, die schon
     gespeichert sind.
3. Klicke auf **Import**.

Die Seite sendet die Portale in Paketen und zeigt den Fortschritt: das Paket, die vergangene und die
verbleibende Zeit und die Geschwindigkeit. **Anhalten** unterbricht den Import, **Fortsetzen** macht weiter.

Die Liste darunter zeigt, was mit jedem Portal passiert ist: **Neu**, **Aktualisiert**, **GUID ergänzt**,
**Unverändert**, **Übersprungen** oder **Ungültig**, und was aus seinem Bild wurde. **Mitlaufen** hält die
neueste Zeile im Blick.

Ein Portal an der Position eines gespeicherten wird nie doppelt angelegt. Wenn der Import fertig ist, öffnet
**Auf der Karte zeigen** die Portale auf der Karte, und **Weitere importieren** fängt von vorn an.
