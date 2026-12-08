# Importing portals

You can only plan with the portals Maxfielder knows. Administrators add them from IITC, the Ingress Intel
map with plugins: open **Admin → Import** in the top bar.

<img class="shot-web light-only" src="/screenshots/en/import-light.jpg" alt="The import page">
<img class="shot-web dark-only" src="/screenshots/en/import-dark.jpg" alt="The import page">

## Export the portals from IITC

Use one of these IITC plugins:

- [**KExport**](https://iitc.app/community_plugins#export-by-elkuku) (export by elkuku): export the portals
  in view or in a polygon as JSON.
- [**Multi Export**](https://raw.githubusercontent.com/IITC-CE/Community-plugins/master/dist/modkin/multi_export.user.js)
  (portal multi export by modkin): export the portals as JSON.

Maxfielder recognizes both formats by itself.

## Import them

1. Paste the export into **Portal list**, or drop the `.json` file on it. Maxfielder shows the format and
   the number of portals it found.
2. Choose the options:
   - **Download portal images**: also fetch the portals' pictures, for the play page and the result. Slower:
     the import then sends 5 portals at a time.
   - **Update existing portals**: overwrite the name and the picture of portals that are already stored.
3. Click **Import**.

The page sends the portals in batches and shows the progress: the batch, the elapsed and remaining time and
the speed. **Stop** pauses the import, **Continue** goes on.

The list below shows what happened to every portal: **new**, **updated**, **GUID added**, **unchanged**,
**skipped** or **invalid**, and the result of its picture. **Follow** keeps the newest line in view.

A portal at the location of a stored one is never added twice. When the import is done, **Show on map**
opens the portals on the map, and **Import more** starts over.
