# Farm mode

Before you can link, you need the keys. In farm mode the map shows every portal of the plan with the number
of keys the plan needs from it, and the counter at the top left tells you how many portals are still to
farm.

<img class="shot-phone right light-only" src="/screenshots/en/play-farm-light.jpg" alt="Farm mode">
<img class="shot-phone right dark-only" src="/screenshots/en/play-farm-dark.jpg" alt="Farm mode">

## The portals

Each portal is a circle with the number of keys the plan needs from it:

- **3**: you need 3 keys of this portal. A **-** means none: the plan only links *to* other portals from there.
- A **gold** circle needs more than 3 keys: plan some extra time to farm it, or hack it with a Multi-hack or
  a Heat Sink.
- After you [load your keys](#load-your-keys), a small second number shows how many you have. A faded circle
  means you have enough.
- Portals you marked **done** have a dashed border.

When the page knows your position, every portal within 40 m that you are not done with gets a circle around
it: you are close enough to hack it.

## A portal's popup

Tap a portal to open its popup:

- its picture and name, the keys you need and, after loading your keys, the keys you have, at hand and in
  capsules;
- **Done**: tick it when you have the keys. The portal gets a dashed border and the counter goes down. Untick
  it if you made a mistake;
- **NAV**: draws the route from your position to the portal, with the route profile from the menu;
- **Route**: tick it on several portals and the page draws the shortest route through all of them.

<div class="shots">
  <img class="light-only" src="/screenshots/en/play-farm-popup-light.jpg" alt="The popup of a portal">
  <img class="dark-only" src="/screenshots/en/play-farm-popup-dark.jpg" alt="The popup of a portal">
</div>

## Show or hide the done portals

**Done** in the [menu](./#the-menu) shows or hides the portals you are done with, so the map shows only what
is left to farm.

## Load your keys

You don't have to count your keys yourself: load them from IITC, and every portal shows how many you have.

1. In IITC, export your keys with one of these plugins:
   - **KInventory**: on the *Export* tab, tick *Keys*, choose *All keys* (or *Only keys inside polygon(s)*)
     and *Detailed (atHand + capsules)* to see your capsules too. The inventory and the agent name are not
     needed.
   - **KExport**: the portals in *View* or in *Polygon(s)* around the plan, the field *Key Details* (or
     *Keys*), format JSON.
2. On the play page, open the menu and tap **Keys**.
3. Choose the export file, or paste the export (**Paste** reads it from the clipboard).
4. Tap **Upload**. The page tells you for how many portals of the plan it found keys.

Load the keys again whenever you have farmed: the new numbers replace the old ones.

<div class="shots">
  <img class="light-only" src="/screenshots/en/play-keys-light.jpg" alt="Loading the keys">
  <img class="dark-only" src="/screenshots/en/play-keys-dark.jpg" alt="Loading the keys">
</div>

## Start over

The red **🗑** button in the menu clears your progress on this plan: the portals marked done, the keys you
loaded and the link you are at. It does so right away, without asking first.
