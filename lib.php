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
 * Callbacks of block_slxdslider.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serve the slide images and their responsive variants.
 *
 * URLs have the form /{contextid}/block_slxdslider/slides/{itemid}/{fileid}/{filename}; the file id only busts
 * browser caches when slides are reordered or replaced. The variants have the form
 * /{contextid}/block_slxdslider/slidevariants/{itemid}/{width}/{contenthash}.{webp|jpg} (see
 * \block_slxdslider\local\responsive_image): they are generated when first requested and cached by browsers for
 * a long time, with the same access rules as the slide images.
 *
 * @param stdClass $course Course object.
 * @param stdClass $birecord Block instance record.
 * @param context $context Block context.
 * @param string $filearea File area.
 * @param array $args Remaining path arguments.
 * @param bool $forcedownload Whether to force the download.
 * @param array $options Additional options affecting the file serving.
 * @return bool False if the file is not found.
 */
function block_slxdslider_pluginfile($course, $birecord, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $CFG;

    $areas = [\block_slxdslider\slides::FILEAREA, \block_slxdslider\slides::VARIANTSAREA];
    if ($context->contextlevel != CONTEXT_BLOCK || !in_array($filearea, $areas, true) || count($args) < 3) {
        return false;
    }

    if ($context->get_course_context(false)) {
        require_course_login($course);
    } else if ($CFG->forcelogin) {
        require_login();
    }

    if ($filearea === \block_slxdslider\slides::VARIANTSAREA) {
        $request = \block_slxdslider\local\responsive_image::parse_request($args);
        $source = $request ? \block_slxdslider\slides::get_image_file($context, $request['itemid']) : null;
        if ($source && $request['subdir'] === '') {
            \block_slxdslider\slides::get_responsive_image()->send($source, $request, $options);
        }
        return false;
    }

    $itemid = (int) array_shift($args);
    array_shift($args); // File id, only used to bust caches.
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $file = get_file_storage()->get_file($context->id, 'block_slxdslider', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }

    \core\session\manager::write_close();
    send_stored_file($file, null, 0, $forcedownload, $options);
}
