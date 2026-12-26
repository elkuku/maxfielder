# Tu perfil

Abre tu perfil desde el menú 👤 arriba a la derecha.

<img class="shot-web light-only" src="/screenshots/es/profile-light.jpg" alt="La página de perfil">
<img class="shot-web dark-only" src="/screenshots/es/profile-dark.jpg" alt="La página de perfil">

## Nombre del agente

Tu nombre de agente en Ingress. Se rellena por ti en la [página móvil](./result#la-pagina-movil) de los planes.

## Mapas

- **Tu token de acceso de Mapbox**: tu propia clave para los mapas. Es gratis; mira
  [Tu token de Mapbox](./#tu-token-de-mapbox) para saber cómo conseguir uno.
- **Estilo predeterminado**: el estilo de mapa con el que se abre la [página Jugar](/es/play/). Puedes
  cambiarlo allí en el menú cuando quieras.
- **Perfil de ruta predeterminado**: a pie, en bicicleta o en auto: cómo dibuja las rutas la página Jugar.

## Dónde se abre el mapa de planificación

El **Centro del mapa** es donde se abre el mapa de [Planificar](./plan). Arrastra y haz zoom en el mapa hasta
que la cruz quede sobre el lugar que quieres, y guarda.

## El motor de maxfield

Maxfield puede funcionar de tres maneras. Normalmente lo dejas como está.

| Motor | |
|---|---|
| **Docker** | Maxfield en un contenedor Docker en el servidor. El predeterminado. |
| **Php** | La versión propia de maxfield de Maxfielder. Rápida, pero sin *Sin fondo de mapa* ni *Caminar menos*. |
| **Python** | El programa maxfield instalado en el servidor. |

**ID del contenedor Docker**: otra imagen Docker de maxfield. Déjalo vacío para usar la predeterminada.
