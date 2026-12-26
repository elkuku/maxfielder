# Farmen

Bevor du linken kannst, brauchst du die Schlüssel. Im Modus Farmen zeigt die Karte jedes Portal des Plans mit
der Zahl der Schlüssel, die der Plan davon braucht, und der Zähler oben links sagt dir, wie viele Portale du
noch farmen musst.

<img class="shot-phone right light-only" src="/screenshots/de/play-farm-light.jpg" alt="Farmen">
<img class="shot-phone right dark-only" src="/screenshots/de/play-farm-dark.jpg" alt="Farmen">

## Die Portale

Jedes Portal ist ein Kreis mit der Zahl der Schlüssel, die der Plan davon braucht:

- **3**: Du brauchst 3 Schlüssel dieses Portals. Ein **-** heißt keiner: Der Plan linkt von dort nur *zu*
  anderen Portalen.
- Ein **goldener** Kreis braucht mehr als 3 Schlüssel: Plane etwas mehr Zeit zum Farmen ein, oder hacke es
  mit einem Multi-hack oder einem Heat Sink.
- Nachdem du [deine Schlüssel geladen](#deine-schlussel-laden) hast, zeigt eine kleine zweite Zahl, wie viele
  du hast. Ein blasser Kreis heißt, du hast genug.
- Portale, die du als **erledigt** markiert hast, haben einen gestrichelten Rand.

Wenn die Seite deine Position kennt, bekommt jedes Portal im Umkreis von 40 m, mit dem du nicht fertig bist,
einen Kreis: Du bist nah genug, um es zu hacken.

## Das Popup eines Portals

Tippe auf ein Portal, um sein Popup zu öffnen:

- sein Bild und Name, die Schlüssel, die du brauchst, und, nachdem du deine Schlüssel geladen hast, die
  Schlüssel, die du hast, in der Hand und in Kapseln;
- **Done**: Hake es ab, wenn du die Schlüssel hast. Das Portal bekommt einen gestrichelten Rand und der
  Zähler geht herunter. Nimm den Haken wieder weg, wenn du dich vertan hast;
- **NAV**: zeichnet die Route von deiner Position zum Portal, mit dem Routenprofil aus dem Menü;
- **Route**: Hake es bei mehreren Portalen an, und die Seite zeichnet die kürzeste Route durch alle.

<div class="shots">
  <img class="light-only" src="/screenshots/de/play-farm-popup-light.jpg" alt="Das Popup eines Portals">
  <img class="dark-only" src="/screenshots/de/play-farm-popup-dark.jpg" alt="Das Popup eines Portals">
</div>

## Erledigte Portale zeigen oder ausblenden

**Erledigt** im [Menü](./#das-menu) zeigt die Portale, mit denen du fertig bist, oder blendet sie aus, damit
die Karte nur zeigt, was noch zu farmen ist.

## Deine Schlüssel laden

Du musst deine Schlüssel nicht selbst zählen: Lade sie aus IITC, und jedes Portal zeigt, wie viele du hast.

1. Exportiere deine Schlüssel in IITC mit einem dieser Plugins:
   - **KInventory**: Kreuze im Tab *Export* *Keys* an, wähle *All keys* (oder *Only keys inside polygon(s)*)
     und *Detailed (atHand + capsules)*, um auch deine Kapseln zu sehen. Das Inventar und der Agentenname
     werden nicht gebraucht.
   - **KExport**: die Portale in *View* oder in *Polygon(s)* um den Plan, das Feld *Key Details* (oder
     *Keys*), Format JSON.
2. Öffne auf der Spielen-Seite das Menü und tippe auf **Schlüssel**.
3. Wähle die Exportdatei, oder füge den Export ein (**Einfügen** liest ihn aus der Zwischenablage).
4. Tippe auf **Hochladen**. Die Seite sagt dir, für wie viele Portale des Plans sie Schlüssel gefunden hat.

Lade die Schlüssel wieder, wann immer du gefarmt hast: Die neuen Zahlen ersetzen die alten.

<div class="shots">
  <img class="light-only" src="/screenshots/de/play-keys-light.jpg" alt="Schlüssel laden">
  <img class="dark-only" src="/screenshots/de/play-keys-dark.jpg" alt="Schlüssel laden">
</div>

## Von vorn anfangen

Der rote Knopf **🗑** im Menü löscht deinen Fortschritt bei diesem Plan: die als erledigt markierten Portale,
die geladenen Schlüssel und den Link, bei dem du bist. Er tut das sofort, ohne vorher zu fragen.
