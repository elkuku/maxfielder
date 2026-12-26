# Planning a maxfield

Open **Plan** in the top bar. The map shows the portals Maxfielder knows; where there are many, they are
grouped into circles with their number. Click a circle to zoom in.

The map opens where you set it on your [profile](./profile#where-the-plan-map-opens).

<img class="shot-web light-only" src="/screenshots/en/plan-light.jpg" alt="The plan page">
<img class="shot-web dark-only" src="/screenshots/en/plan-dark.jpg" alt="The plan page">

## Select the portals

Select between **4 and 100 portals**. The number at the top left counts them. Portals are orange, and turn
red when selected; a group circle turns yellow when some of its portals are selected, red when all are.

| Button | What it does |
|---|---|
| **+** / **−** | The selection mode. With **+**, the tools below add portals; with **−** they remove them. |
| ▢ **Select rectangle** | Drag a rectangle on the map. |
| △ **Select polygon** | Click the corners of a polygon, and click the first corner again to close it. |

You can also click single portals: a click selects a portal, another click deselects it.

A good plan has portals that are close enough to walk between, and not too many: the more portals, the
longer the walk and the more keys you have to farm.

## Start the plan

Click **MaxField** below the buttons. The dialog shows how many portals you selected.

<img class="shot-web light-only" src="/screenshots/en/plan-dialog-light.jpg" alt="The dialog to create a maxfield">
<img class="shot-web dark-only" src="/screenshots/en/plan-dialog-dark.jpg" alt="The dialog to create a maxfield">

| Option | What it does |
|---|---|
| **Name** | The name of the plan. |
| **#** | The number of agents who play the plan together. Empty means 1. |
| **Skip: Plots** | No pictures of the fields. Faster; the result then has no maps. |
| **Skip: Step plots** | No picture for every step. Faster; the result then has no link movie and no frames. |
| **Skip: Map background** | No map under the pictures, just the portals and links. |
| **Optimize: Walk less** | Tries harder to find a short walk. Some portals may then need more keys, and the plan takes about twice as long. |

Click **Create maxfield**. The status page opens, and the plan is computed on the server.

The last two options depend on the maxfield *engine* you chose on your [profile](./profile#the-maxfield-engine):
the built-in one ignores them.

## While it runs

The status page shows the progress, and the plan's status badge on the home page says **Running**. Small
plans are done in seconds; big ones with all pictures can take some minutes. When the plan is ready, the
status page offers **View** for the [result](./result) and **Play** for the [play page](/play/).

If something goes wrong, the status says **Error**. Try again with fewer portals, or skip the plots.
