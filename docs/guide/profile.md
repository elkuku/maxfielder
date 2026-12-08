# Your profile

Open your profile from the 👤 menu at the top right.

<img class="shot-web light-only" src="/screenshots/en/profile-light.jpg" alt="The profile page">
<img class="shot-web dark-only" src="/screenshots/en/profile-dark.jpg" alt="The profile page">

## Agent name

Your agent name in Ingress. It is filled in for you on the plans' [mobile page](./result#the-mobile-page).

## Maps

- **Your Mapbox access token**: your own key for the maps. It's free; see
  [Your Mapbox token](./#your-mapbox-token) for how to get one.
- **Default style**: the map style the [play page](/play/) opens with. You can change it there in the
  menu at any time.
- **Default profile**: walking, cycling or driving: how the play page draws the routes.

## Where the plan map opens

The **Map view center** is where the [plan](./plan) map opens. Drag and zoom the map until the crosshairs
sit on the place you want, then save.

## The maxfield engine

Maxfield can run in three ways. Usually you leave this as it is.

| Engine | |
|---|---|
| **Docker** | Maxfield in a Docker container on the server. The default. |
| **Php** | Maxfielder's own version of maxfield. Fast, but without *skip map background* and *walk less*. |
| **Python** | The maxfield program installed on the server. |

**Docker Container ID**: another Docker image of maxfield. Leave it empty for the default.
