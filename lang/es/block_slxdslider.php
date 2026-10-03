<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish strings for block_slxdslider.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aspectratio'] = 'Tamaño';
$string['autoplay'] = 'Paso automático';
$string['autoplay_help'] = 'Las diapositivas avanzan solas cada pocos segundos. Siempre se puede detener y reanudar con el botón de pausa, y se detiene mientras el puntero o el foco del teclado están sobre el carrusel. Nunca se activa para quien ha pedido a su sistema reducir el movimiento.';
$string['carousel'] = 'carrusel';
$string['chooseslide'] = 'Elegir diapositiva';
$string['configtitle'] = 'Título del bloque';
$string['configtitle_help'] = 'Opcional. Si se deja vacío, el bloque se muestra sin cabecera y los lectores de pantalla anuncian el carrusel como «Carrusel».';
$string['displaymode'] = 'Modo de visualización';
$string['displaymode_help'] = 'Simple: una diapositiva ocupa todo el ancho. Con vecinas: la diapositiva actual se muestra en el centro y la anterior y la siguiente asoman a los lados, atenuadas.';
$string['displaymode_peek'] = 'Con vecinas';
$string['displaymode_simple'] = 'Simple';
$string['emptyslider'] = 'Este carrusel aún no tiene diapositivas. Configura el bloque para añadirlas.';
$string['erroraltrequired'] = 'Escribe un texto alternativo o marca la imagen como decorativa.';
$string['errorheight'] = 'Indica una altura entre 100 y 2000 píxeles.';
$string['errorlinkname'] = 'Una diapositiva con enlace necesita un título, una descripción o una imagen con texto alternativo, para que el enlace tenga un nombre accesible.';
$string['errormaxheight'] = 'Indica 0 (sin límite) o una altura máxima entre 100 y 2000 píxeles.';
$string['errorurl'] = 'Indica una URL válida.';
$string['gotoslide'] = 'Diapositiva {$a}';
$string['height'] = 'Altura (píxeles)';
$string['interval'] = 'Segundos por diapositiva';
$string['maxheight'] = 'Altura máxima (píxeles)';
$string['maxheight_help'] = 'Opcional, solo con una proporción. El carrusel mantiene la proporción mientras es estrecho y deja de crecer en altura al llegar a este valor, para que no resulte demasiado alto en pantallas anchas; las imágenes se recortan para llenarlo. 0 significa sin límite.';
$string['next'] = 'Diapositiva siguiente';
$string['pause'] = 'Detener el paso automático';
$string['play'] = 'Reanudar el paso automático';
$string['pluginname'] = 'Carrusel';
$string['previous'] = 'Diapositiva anterior';
$string['privacy:metadata'] = 'El bloque Carrusel solo guarda su configuración y las imágenes que suben quienes lo editan. No guarda datos personales.';
$string['ratio_16x9'] = 'Proporción 16:9';
$string['ratio_1x1'] = 'Proporción 1:1';
$string['ratio_21x9'] = 'Proporción 21:9';
$string['ratio_3x1'] = 'Proporción 3:1';
$string['ratio_4x3'] = 'Proporción 4:3';
$string['ratio_height'] = 'Altura fija';
$string['settingsheader'] = 'Configuración del carrusel';
$string['showcaption'] = 'Mostrar pie de foto';
$string['showcaption_help'] = 'Muestra el título y la descripción de cada diapositiva en una barra sobre la parte inferior de la imagen. Las diapositivas sin imagen muestran siempre su texto.';
$string['slide'] = 'diapositiva';
$string['slideadd'] = 'Añadir otra diapositiva';
$string['slidealt'] = 'Texto alternativo';
$string['slidealt_help'] = 'Describe la imagen para quien no puede verla. Es obligatorio si hay imagen, salvo que se marque como decorativa.';
$string['slidedecorative'] = 'Imagen decorativa (no necesita texto alternativo)';
$string['slidedelete'] = 'Quitar esta diapositiva';
$string['slidedescription'] = 'Descripción';
$string['slideheader'] = 'Diapositiva {no}';
$string['slideimage'] = 'Imagen';
$string['slideposition'] = 'Posición';
$string['slideposition_help'] = 'Orden de la diapositiva en el carrusel. Al guardar, las diapositivas se ordenan por este número.';
$string['slidetitle'] = 'Título';
$string['slideurl'] = 'Enlace';
$string['slidexofn'] = '{$a->number} de {$a->total}';
$string['slxdslider:addinstance'] = 'Añadir un bloque Carrusel';
