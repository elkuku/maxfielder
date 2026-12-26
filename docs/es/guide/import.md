# Importar portales

Solo puedes planificar con los portales que Maxfielder conoce. Los administradores los añaden desde IITC, el
mapa Intel de Ingress con plugins: abre **Admin → Importar** en la barra superior.

<img class="shot-web light-only" src="/screenshots/es/import-light.jpg" alt="La página de importación">
<img class="shot-web dark-only" src="/screenshots/es/import-dark.jpg" alt="La página de importación">

## Exporta los portales desde IITC

Usa uno de estos plugins de IITC:

- [**KExport**](https://iitc.app/community_plugins#export-by-elkuku) (export by elkuku): exporta los portales
  a la vista o dentro de un polígono como JSON.
- [**Multi Export**](https://raw.githubusercontent.com/IITC-CE/Community-plugins/master/dist/modkin/multi_export.user.js)
  (portal multi export by modkin): exporta los portales como JSON.

Maxfielder reconoce ambos formatos por sí solo.

## Impórtalos

1. Pega la exportación en **Lista de portales**, o suelta el archivo `.json` sobre ella. Maxfielder muestra el
   formato y el número de portales que encontró.
2. Elige las opciones:
   - **Descargar imágenes de los portales**: trae también las imágenes de los portales, para la página Jugar
     y el resultado. Más lento: la importación envía entonces 5 portales a la vez.
   - **Actualizar portales existentes**: sobrescribe el nombre y la imagen de los portales que ya están
     guardados.
3. Haz clic en **Importar**.

La página envía los portales por lotes y muestra el progreso: el lote, el tiempo transcurrido y el restante, y
la velocidad. **Detener** pausa la importación, **Continuar** la reanuda.

La lista de abajo muestra qué pasó con cada portal: **Nuevos**, **Actualizados**, **GUID agregado**, **Sin
cambios**, **Omitidos** o **No válidos**, y el resultado de su imagen. **Seguir** mantiene a la vista la línea
más reciente.

Un portal en la ubicación de uno ya guardado nunca se añade dos veces. Cuando termina la importación, **Ver en
el mapa** abre los portales en el mapa, e **Importar más** empieza de nuevo.
