=== Media Usage Checker ===
Contributors: michelechesi
Tags: medios, medios sin usar, limpieza, biblioteca de medios, cuarentena
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lista los medios no adjuntos, muestra dónde se siguen usando y, opcionalmente, mueve los archivos sin usar a una cuarentena.

== Description ==

Lista todos los medios sin asignar a una entrada y muestra, para cada archivo, dónde se sigue usando (contenido, metadatos, opciones, Enfold, etc.). El análisis es de solo lectura; los archivos solo se modifican con un clic explícito.

* Cuarentena: mueve los candidatos a una carpeta protegida, restáuralos o elimínalos definitivamente.
* Fecha de acceso y limpieza automática opcional de los medios sin usar que no se han solicitado en X meses (nunca elimina automáticamente).
* Análisis del registro de acceso en el navegador: muestra si los medios se siguen solicitando (no se guardan direcciones IP ni agentes de usuario).
* Se detectan y protegen los duplicados y las entradas sin archivo.

«Sin coincidencias» es una indicación, no una prueba. Haz siempre una copia de seguridad antes de eliminar.

== Installation ==

1. Sube el ZIP en Plugins → Añadir nuevo → Subir plugin y actívalo.
2. Abre Medios → Usage Checker e inicia el análisis.
3. Al cambiar desde la carpeta antigua medien-verwendungspruefer, desactiva y elimina antes la versión antigua; los ajustes y la cuarentena se conservan.

== Changelog ==

= 1.11.0 =
* Nuevo botón «Descargar y luego eliminar permanentemente» en la vista de cuarentena: empaqueta los medios seleccionados (originales, tamaños y copias) en un ZIP, inicia la descarga y pregunta una vez más antes de eliminar.

= 1.10.1 =
* Antes de eliminar medios de forma permanente, un aviso recuerda crear una copia de uploads si UpdraftPlus está instalado.

= 1.10.0 =
* Si UpdraftPlus está activo, un nuevo botón inicia una copia solo de la carpeta uploads (recomendado antes de eliminar medios de forma permanente). Se ejecuta en segundo plano mediante WP-Cron con tus ajustes de almacenamiento de UpdraftPlus; un enlace abre la página de UpdraftPlus.

= 1.9.0 =
* Análisis opcional del frontend: obtiene todos los tipos de contenido públicos, los archivos de términos/autores/fechas y las hojas de estilo encontradas (incl. @import) y busca medios en la salida renderizada. Encuentra medios usados solo por la salida del tema o de plugins. La limpieza automática repite el análisis del frontend si el último análisis manual lo usó.

= 1.8.2 =
* Traducciones añadidas: español, portugués (Brasil), neerlandés, polaco, japonés y chino (simplificado).

= 1.8.1 =
* Se añadió un enlace «Ajustes» en la lista de plugins que abre la página del plugin.

= 1.8.0 =
* Actualizaciones automáticas mediante versiones de GitHub (Plugin Update Checker 6.x) con ventana «Ver detalles» localizada; el inglés es ahora el idioma de origen (alemán, danés, italiano y francés como traducciones); nombre «Media Usage Checker»; slug, carpeta y dominio de texto renombrados a wp-media-usage-checker.

= 1.7.0 =
* Los candidatos que no se pueden mover (duplicados de elementos en uso, archivos ausentes) se detectan y marcan; nuevas acciones para eliminar solo la entrada; la ejecución automática los omite.

= 1.6.1 =
* Las tarjetas del resumen se muestran en una sola línea en pantallas anchas.

= 1.6.0 =
* La tarjeta «Candidatos» cuenta en directo solo los medios sin usar fuera de la cuarentena; nueva tarjeta «Tamaño de la cuarentena».

= 1.5.0 =
* Fusión con «Medien-Aufräumer»: fecha de acceso, columna y filtro «Último acceso», cuadro de ajustes y ejecución automática opcional por WP-Cron (solo mueve a la cuarentena, nunca elimina).

= 1.4.0 =
* Opción para excluir la carpeta de cuarentena de las copias de UpdraftPlus.

= 1.3.2 =
* Corrección: con selecciones grandes que incluyen duplicados, ya no se indica «No es candidato» para medios ya movidos a través de su grupo de duplicados.

= 1.3.1 =
* Corrección: «Seleccionar todo» marca todos los resultados del filtro actual; las acciones masivas se ejecutan en lotes de 25.

= 1.3.0 =
* Análisis del registro de acceso (en el navegador), columna y filtro «Solicitudes», advertencia adicional antes de la cuarentena, columnas CSV.

= 1.2.2 =
* Corrección: los duplicados se tratan como grupo al mover; un archivo usado por otra entrada ya no se mueve.

= 1.2.1 =
* Corrección: mensaje más claro con la ruta esperada; los archivos ausentes se marcan como «Archivo ausente».

= 1.2.0 =
* Cabeceras de tabla ordenables (en el servidor, sobre todos los resultados), manejables con el teclado.

= 1.1.0 =
* Cuarentena con restauración y eliminación definitiva, filtro «En cuarentena», acciones masivas, comprobaciones de seguridad.

= 1.0.0 =
* Primera versión: análisis, filtros, búsqueda, paginación, exportación CSV, solo lectura.
