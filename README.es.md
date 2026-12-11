# block_slxdslider — Carrusel accesible

English: [README.md](README.md)

Bloque de Moodle (4.5 a 5.3, versión alfa 0.3.0) de Studio LXD que muestra un carrusel (*slider*) de diapositivas con
**imagen, título, descripción y enlace**, todos opcionales. Es genérico: no contiene datos de ninguna organización; los
colores y el aspecto los pone el tema mediante propiedades personalizadas de CSS o sobrescribiendo las plantillas.

## Qué hace

- **Bloque multiinstancia**: se pueden poner varios carruseles en la misma página.
- **De 1 a n diapositivas** por bloque, cada una con imagen (una por diapositiva, en el área de ficheros `slides` del
  bloque), texto alternativo, título, descripción y enlace. En la configuración del bloque se **añaden** («Añadir otra
  diapositiva»), se **quitan** («Quitar esta diapositiva») y se **reordenan** (campo «Posición»: al guardar se ordenan
  por ese número). Las diapositivas vacías se descartan al guardar.
- **Opciones de cada instancia**:
  - **Paso automático** sí/no y **segundos por diapositiva** (por defecto: sí, 6 s; entre 3 y 30).
  - **Modo de visualización**: *simple* (una diapositiva a todo el ancho) o *con vecinas* (la diapositiva actual en el
    centro y la anterior y la siguiente asomando a los lados, atenuadas).
  - **Mostrar pie de foto**: título y descripción en una barra sobre la parte inferior de la imagen. Las diapositivas
    sin imagen muestran siempre su texto sobre el color de acento. Si se oculta el pie, el texto queda disponible para
    lectores de pantalla.
  - **Tamaño**: proporción 16:9 (por defecto), 21:9, 3:1, 4:3 o 1:1, o una altura fija en píxeles.
  - **Altura máxima** (solo con proporción): tope en píxeles para que no resulte demasiado alto en pantallas anchas;
    0 (por defecto) sin límite.
  - **Título del bloque** opcional; si está vacío, el bloque se muestra sin cabecera.
- **Controles**: flechas anterior/siguiente, puntos (indicadores) y botón de pausar/reanudar, visible solo cuando hay
  paso automático. Con una sola diapositiva no se muestran controles.
- **Dónde se puede añadir**: portada (`site-index`) y cursos (`course-view-*`). Ocupa todo el ancho de la región en la
  que se coloque (en la portada, el tema puede ofrecer una región a todo el ancho de la ventana).
- **No se puede añadir en el área personal (Dashboard)**: allí cualquier usuario podría subir imágenes a un bloque de su
  contexto de usuario, que pasarían a ser datos personales; así el plugin no guarda datos personales y su proveedor de
  privacidad es `null_provider`. Por eso no existe la capacidad `block/slxdslider:myaddinstance`.

## Imágenes adaptables (rendimiento)

- Cada imagen se sirve con **variantes reducidas** de 480, 800, 1200 y 1600 px de ancho (nunca más anchas que el
  original: si este mide menos de 1600 px, la última variante es el propio ancho del original), en **WebP** si la
  extensión GD de PHP lo admite (`imagewebp`) y Moodle conoce el tipo WebP (desde la 5.0) y, si no, en JPEG; calidad 80. Sin dependencias externas.
- Se generan **al pedirlas por primera vez** y se guardan en el almacén de ficheros, área `slidevariants` del contexto del
  bloque: `itemid` = número de diapositiva, ruta `/{ancho}/` y nombre `{contenthash del original}.webp`. Las
  siguientes peticiones salen de ahí (no se regeneran). Se sirven por el `pluginfile` del bloque con las mismas reglas de
  acceso que las imágenes originales y caché del navegador de un año (`immutable`): la URL lleva el hash del original.
- **Invalidación**: al cambiar la imagen de una diapositiva cambia su hash, así que cambia la URL; la variante nueva
  sustituye a la antigua del mismo ancho al generarse. Al guardar la configuración se borran las variantes de las
  diapositivas que ya no existen, y al borrar el bloque, todas. Las variantes no viajan en las copias de seguridad (se
  regeneran).
- Las plantillas llevan `srcset`, `sizes` (100vw en el modo simple; 86vw/76vw con vecinas; con altura fija, al menos el
  ancho que cubre esa altura), `width`/`height` del original para reservar el espacio, `fetchpriority="high"` en la
  primera diapositiva (sin carga diferida) y `loading="lazy"` + `decoding="async"` en las demás. El texto alternativo no
  cambia. Las imágenes que no se pueden reducir (SVG, GIF, más de 40 megapíxeles) se sirven tal cual.
- La clase `block_slxdslider\local\responsive_image` es genérica (componente y área de variantes en el constructor) y
  puede reutilizarse para otras imágenes del bloque.

## Accesibilidad (WCAG 2.1 AA)

Sigue el [patrón de carrusel de WAI-ARIA](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/):

- **Pausa (2.2.2)**: botón para detener y reanudar el paso automático. Además, el paso automático se detiene mientras el
  puntero o el foco del teclado están dentro del carrusel (salvo que se haya pulsado expresamente «Reanudar»).
- **`prefers-reduced-motion`**: si el sistema pide reducir el movimiento, no hay paso automático (ni botón de pausa) ni
  transiciones.
- **Teclado completo**: todos los controles son botones nativos (Tab, Enter, Espacio); con el foco en el carrusel,
  ←/→ cambian de diapositiva e Inicio/Fin van a la primera y a la última; desde los puntos, el foco sigue al punto
  activo. Foco visible con doble anillo (claro y oscuro) sobre cualquier fondo.
- **Semántica**: región `<section aria-roledescription="carrusel">` con nombre accesible (el título del bloque o
  «Carrusel»); cada diapositiva es un `role="group"` con `aria-roledescription="diapositiva"` y la etiqueta «X de N»;
  las diapositivas no visibles llevan `aria-hidden` e `inert` (no se puede tabular a sus enlaces); el punto activo lleva
  `aria-current="true"`.
- **Anuncios**: el contenedor de diapositivas es `aria-live="polite"` solo en navegación manual y `off` mientras el
  paso automático está en marcha.
- **Texto alternativo obligatorio** si hay imagen, salvo que se marque como **decorativa** (`alt=""`). Un enlace exige
  título, descripción o imagen con texto alternativo, para que tenga nombre accesible.
- **Contraste del pie de foto**: fondo sólido o semitransparente oscuro (por defecto `rgba(0, 0, 0, 0.78)` con texto
  blanco, > 7:1 incluso sobre una imagen blanca). Los controles tienen fondo propio para contrastar sobre la imagen.

## Plantillas sobrescribibles

Toda la salida está en plantillas Mustache (clase de salida `\block_slxdslider\output\slider`, *renderable* y
*named_templatable*), que el tema puede sobrescribir en `theme/<tema>/templates/block_slxdslider/`:

| Plantilla | Contenido |
|---|---|
| `block_slxdslider/slider` | Contenedor (región del carrusel), escenario e inicialización del módulo AMD. |
| `block_slxdslider/slide` | Una diapositiva (imagen, pie de foto, enlace). |
| `block_slxdslider/controls` | Botón de pausa/reanudar y flechas. |
| `block_slxdslider/indicators` | Puntos (un botón por diapositiva). |
| `block_slxdslider/empty` | Aviso para quien edita cuando el bloque aún no tiene diapositivas. |

Al sobrescribirlas hay que conservar los atributos `data-region` y `data-action`, que usa el módulo
`block_slxdslider/slider` (JavaScript sin dependencias).

## Propiedades personalizadas de CSS

Se pueden definir en `:root`, en el bloque (`.block_slxdslider`) o en el carrusel (`.slxdslider`):

| Propiedad | Por defecto | Uso |
|---|---|---|
| `--slxdslider-accent` | `#0f6cbf` | Punto activo y fondo de las diapositivas sin imagen. |
| `--slxdslider-caption-bg` | `rgba(0, 0, 0, 0.78)` | Fondo del pie de foto (mantener contraste con el texto). |
| `--slxdslider-caption-color` | `#fff` | Texto del pie de foto. |
| `--slxdslider-control-bg` | `rgba(0, 0, 0, 0.6)` | Fondo de flechas y botón de pausa. |
| `--slxdslider-control-bg-hover` | `rgba(0, 0, 0, 0.8)` | Fondo de los controles al pasar el ratón. |
| `--slxdslider-control-color` | `#fff` | Icono de flechas y botón de pausa. |
| `--slxdslider-dot-color` | `#6a737b` | Puntos inactivos. |
| `--slxdslider-focus-color` | `#fff` | Anillo interior del foco. |
| `--slxdslider-focus-shadow` | `#000` | Anillo exterior del foco. |
| `--slxdslider-peek-width` | `76%` | Ancho de la diapositiva central en el modo con vecinas (`--slxdslider-peek-width-small`, 86 %, en móvil). |
| `--slxdslider-gap` | `0px` | Separación entre diapositivas. |
| `--slxdslider-neighbour-opacity` | `0.5` | Opacidad de las vecinas. |
| `--slxdslider-duration` | `0.5s` | Duración de la transición. |
| `--slxdslider-radius` | `0` | Radio de las esquinas de las diapositivas. |

El tamaño lo fija cada instancia con `--slxdslider-ratio` (p. ej. `16 / 9`) o `--slxdslider-height`. Con una proporción,
la opción «Altura máxima» de la instancia (0 = sin límite, por defecto) añade `--slxdslider-max-height`: el carrusel
mantiene la proporción mientras es estrecho y deja de crecer en altura al alcanzar ese valor (las imágenes se recortan con
`object-fit: cover`).

## Capacidades

- `block/slxdslider:addinstance`: arquetipos *manager* y *editingteacher* (clonada de `moodle/site:manageblocks`). En la
  portada lo añaden la administración y el gestor; en los cursos, el profesorado con permiso de edición.

## Copia de seguridad y privacidad

- La configuración viaja en `configdata` y las imágenes en el área `slides`, que se incluye en copias de seguridad y
  restauraciones (y al duplicar el bloque). Las variantes adaptables (`slidevariants`) no se copian: se regeneran.
- Privacidad: `null_provider`; el bloque solo guarda configuración e imágenes subidas por quien edita.

## Requisitos e instalación

- Moodle 4.5 a 5.3 (`requires = 2024100700`, `supported = [405, 503]`). Sin dependencias.
- Copiar la carpeta a `blocks/slxdslider` (en Moodle 5.1 o superior, `public/blocks/slxdslider`) y ejecutar `admin/cli/upgrade.php`.

## Desarrollo

- JavaScript en `amd/src/slider.js`; compilar con `grunt amd --root=public/blocks/slxdslider`.
- Tests: PHPUnit (`tests/slider_test.php`, `tests/local/responsive_image_test.php`, `tests/privacy/provider_test.php`) y
  Behat (`tests/behat/slider.feature`).

## Licencia

GNU GPL v3 o posterior. © 2026 Studio LXD.
