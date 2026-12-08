# Modo farmear

Antes de enlazar necesitas las llaves. En el modo farmear, el mapa muestra cada portal del plan con el número
de llaves que el plan necesita de él, y el contador de arriba a la izquierda te dice cuántos portales te
quedan por farmear.

<img class="shot-phone right light-only" src="/screenshots/es/play-farm-light.jpg" alt="Modo farmear">
<img class="shot-phone right dark-only" src="/screenshots/es/play-farm-dark.jpg" alt="Modo farmear">

## Los portales

Cada portal es un círculo con el número de llaves que el plan necesita de él:

- **3**: necesitas 3 llaves de este portal. Un **-** significa ninguna: desde allí el plan solo enlaza *hacia*
  otros portales.
- Un círculo **dorado** necesita más de 3 llaves: calcula algo más de tiempo para farmearlo, o hackéalo con un
  Multi-hack o un Heat Sink.
- Después de [cargar tus llaves](#carga-tus-llaves), un segundo número pequeño muestra cuántas tienes. Un
  círculo atenuado significa que ya tienes suficientes.
- Los portales que marcaste como **hechos** tienen un borde discontinuo.

Cuando la página conoce tu posición, cada portal a menos de 40 m que no tengas hecho lleva un círculo
alrededor: estás lo bastante cerca para hackearlo.

## La ventana de un portal

Toca un portal para abrir su ventana:

- su imagen y su nombre, las llaves que necesitas y, después de cargar tus llaves, las que tienes, en mano y en
  cápsulas;
- **Done**: márcalo cuando tengas las llaves. El portal recibe un borde discontinuo y el contador baja.
  Desmárcalo si te equivocaste;
- **NAV**: dibuja la ruta desde tu posición hasta el portal, con el perfil de ruta del menú;
- **Route**: márcalo en varios portales y la página dibuja la ruta más corta que pasa por todos.

<div class="shots">
  <img class="light-only" src="/screenshots/es/play-farm-popup-light.jpg" alt="La ventana de un portal">
  <img class="dark-only" src="/screenshots/es/play-farm-popup-dark.jpg" alt="La ventana de un portal">
</div>

## Mostrar u ocultar los portales hechos

**Hecho** en el [menú](./#el-menu) muestra u oculta los portales que ya tienes hechos, para que el mapa
muestre solo lo que queda por farmear.

## Carga tus llaves

No tienes que contar tus llaves tú mismo: cárgalas desde IITC, y cada portal muestra cuántas tienes.

1. En IITC, exporta tus llaves con uno de estos plugins:
   - **KInventory**: en la pestaña *Export*, marca *Keys*, elige *All keys* (u *Only keys inside
     polygon(s)*) y *Detailed (atHand + capsules)* para ver también tus cápsulas. El inventario y el nombre
     del agente no hacen falta.
   - **KExport**: los portales en *View* o en *Polygon(s)* alrededor del plan, el campo *Key Details* (o
     *Keys*), formato JSON.
2. En la página Jugar, abre el menú y toca **Llaves**.
3. Elige el archivo de exportación, o pega la exportación (**Pegar** la lee del portapapeles).
4. Toca **Subir**. La página te dice para cuántos portales del plan encontró llaves.

Vuelve a cargar las llaves cada vez que hayas farmeado: los números nuevos reemplazan a los anteriores.

<div class="shots">
  <img class="light-only" src="/screenshots/es/play-keys-light.jpg" alt="Cargar las llaves">
  <img class="dark-only" src="/screenshots/es/play-keys-dark.jpg" alt="Cargar las llaves">
</div>

## Empezar de nuevo

El botón rojo **🗑** del menú borra tu progreso en este plan: los portales marcados como hechos, las llaves
que cargaste y el enlace en el que estás. Lo hace enseguida, sin preguntar antes.
