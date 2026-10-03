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
 * English strings for block_slxdslider.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['aspectratio'] = 'Size';
$string['autoplay'] = 'Advance automatically';
$string['autoplay_help'] = 'Slides advance on their own every few seconds. Visitors can always stop and resume it with the pause button, and it stops while the pointer or the keyboard focus is on the slider. It never runs for people who have asked their system to reduce motion.';
$string['carousel'] = 'carousel';
$string['chooseslide'] = 'Choose a slide';
$string['configtitle'] = 'Block title';
$string['configtitle_help'] = 'Optional. If empty, the block is shown without a header and the slider is announced to screen readers as “Slider”.';
$string['displaymode'] = 'Display mode';
$string['displaymode_help'] = 'Simple: one slide fills the whole width. With neighbouring slides: the current slide is shown in the centre and the previous and next ones peek at both sides, dimmed.';
$string['displaymode_peek'] = 'With neighbouring slides';
$string['displaymode_simple'] = 'Simple';
$string['emptyslider'] = 'This slider has no slides yet. Configure the block to add them.';
$string['erroraltrequired'] = 'Enter an alternative text or mark the image as decorative.';
$string['errorheight'] = 'Enter a height between 100 and 2000 pixels.';
$string['errorlinkname'] = 'A slide with a link needs a title, a description or an image with alternative text, so that the link has an accessible name.';
$string['errormaxheight'] = 'Enter 0 (no limit) or a maximum height between 100 and 2000 pixels.';
$string['errorurl'] = 'Enter a valid URL.';
$string['gotoslide'] = 'Slide {$a}';
$string['height'] = 'Height (pixels)';
$string['interval'] = 'Seconds per slide';
$string['maxheight'] = 'Maximum height (pixels)';
$string['maxheight_help'] = 'Optional, only with an aspect ratio. The slider keeps the aspect ratio while it is narrow and stops growing in height when it reaches this value, so it is not too tall on wide screens; the images are cropped to fill it. 0 means no limit.';
$string['next'] = 'Next slide';
$string['pause'] = 'Stop automatic slide show';
$string['play'] = 'Start automatic slide show';
$string['pluginname'] = 'Slider';
$string['previous'] = 'Previous slide';
$string['privacy:metadata'] = 'The Slider block only stores its configuration and the images uploaded by editors. It does not store any personal data.';
$string['ratio_16x9'] = 'Aspect ratio 16:9';
$string['ratio_1x1'] = 'Aspect ratio 1:1';
$string['ratio_21x9'] = 'Aspect ratio 21:9';
$string['ratio_3x1'] = 'Aspect ratio 3:1';
$string['ratio_4x3'] = 'Aspect ratio 4:3';
$string['ratio_height'] = 'Fixed height';
$string['settingsheader'] = 'Slider settings';
$string['showcaption'] = 'Show caption';
$string['showcaption_help'] = 'Show the title and the description of each slide in a bar over the bottom of the image. Slides without an image always show their text.';
$string['slide'] = 'slide';
$string['slideadd'] = 'Add another slide';
$string['slidealt'] = 'Alternative text';
$string['slidealt_help'] = 'Describe the image for people who cannot see it. Required when there is an image, unless it is marked as decorative.';
$string['slidedecorative'] = 'Decorative image (no alternative text needed)';
$string['slidedelete'] = 'Remove this slide';
$string['slidedescription'] = 'Description';
$string['slideheader'] = 'Slide {no}';
$string['slideimage'] = 'Image';
$string['slideposition'] = 'Position';
$string['slideposition_help'] = 'Order of the slide in the slider. Slides are sorted by this number when the settings are saved.';
$string['slidetitle'] = 'Title';
$string['slideurl'] = 'Link';
$string['slidexofn'] = '{$a->number} of {$a->total}';
$string['slxdslider:addinstance'] = 'Add a new Slider block';
