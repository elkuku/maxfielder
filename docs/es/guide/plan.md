# Planificar un maxfield

Abre **Planificar** en la barra superior. El mapa muestra los portales que Maxfielder conoce; donde hay
muchos, se agrupan en círculos con su número. Haz clic en un círculo para acercarte.

El mapa se abre donde lo configuraste en tu [perfil](./profile#donde-se-abre-el-mapa-de-planificacion).

<img class="shot-web light-only" src="/screenshots/es/plan-light.jpg" alt="La página Planificar">
<img class="shot-web dark-only" src="/screenshots/es/plan-dark.jpg" alt="La página Planificar">

## Selecciona los portales

Selecciona entre **4 y 100 portales**. El número de arriba a la izquierda los cuenta. Los portales son
naranjas y se vuelven rojos al seleccionarlos; un círculo de grupo se vuelve amarillo cuando algunos de sus
portales están seleccionados, y rojo cuando lo están todos.

| Botón | Qué hace |
|---|---|
| **+** / **−** | El modo de selección. Con **+**, las herramientas de abajo añaden portales; con **−** los quitan. |
| ▢ **Seleccionar rectángulo** | Arrastra un rectángulo sobre el mapa. |
| △ **Seleccionar polígono** | Haz clic en las esquinas de un polígono, y otra vez en la primera esquina para cerrarlo. |

También puedes hacer clic en portales sueltos: un clic selecciona un portal, otro clic lo deselecciona.

Un buen plan tiene portales lo bastante cerca como para ir caminando de uno a otro, y no demasiados: cuantos
más portales, más larga la caminata y más llaves tienes que farmear.

## Lanza el plan

Haz clic en **MaxField**, debajo de los botones. El diálogo muestra cuántos portales seleccionaste.

<img class="shot-web light-only" src="/screenshots/es/plan-dialog-light.jpg" alt="El diálogo para crear un maxfield">
<img class="shot-web dark-only" src="/screenshots/es/plan-dialog-dark.jpg" alt="El diálogo para crear un maxfield">

| Opción | Qué hace |
|---|---|
| **Nombre** | El nombre del plan. |
| **#** | El número de agentes que juegan el plan juntos. Vacío significa 1. |
| **Omitir: Gráficos** | Sin imágenes de los campos. Más rápido; el resultado no tendrá mapas. |
| **Omitir: Gráficos de pasos** | Sin una imagen por cada paso. Más rápido; el resultado no tendrá película de enlaces ni fotogramas. |
| **Omitir: Fondo de mapa** | Sin mapa bajo las imágenes, solo los portales y los enlaces. |
| **Optimizar: Caminar menos** | Se esfuerza más en encontrar una caminata corta. Algunos portales pueden necesitar entonces más llaves, y el plan tarda el doble, más o menos. |

Haz clic en **Crear maxfield**. Se abre la página de estado, y el plan se calcula en el servidor.

Las dos últimas opciones dependen del *motor* de maxfield que elegiste en tu
[perfil](./profile#el-motor-de-maxfield): el integrado las ignora.

## Mientras se calcula

La página de estado muestra el progreso, y en la página de inicio el estado del plan dice **En curso**. Los
planes pequeños están listos en segundos; los grandes, con todas las imágenes, pueden tardar unos minutos.
Cuando el plan está listo, la página de estado ofrece **Ver** para el [resultado](./result) y **Jugar** para la
[página Jugar](/es/play/).

Si algo sale mal, el estado dice **Error**. Vuelve a intentarlo con menos portales, o sin los gráficos.
