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

namespace block_slxdslider;

use context;
use context_user;
use moodle_url;
use stdClass;

/**
 * Configuration helpers of the slider block: defaults, normalisation of the form data and slide images.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slides {
    /** @var string File area holding one image per slide (itemid = slide index). */
    const FILEAREA = 'slides';

    /** @var string File area holding the responsive variants of the slide images (itemid = slide index). */
    const VARIANTSAREA = 'slidevariants';

    /** @var string Simple display mode: one slide at a time. */
    const MODE_SIMPLE = 'simple';

    /** @var string Display mode with the neighbouring slides peeking at both sides. */
    const MODE_PEEK = 'peek';

    /** @var string Size option that uses a fixed height instead of an aspect ratio. */
    const SIZE_HEIGHT = 'height';

    /** @var int Default interval between slides, in seconds. */
    const DEFAULT_INTERVAL = 6;

    /** @var int Default fixed height, in pixels. */
    const DEFAULT_HEIGHT = 400;

    /** @var int Minimum interval, in seconds. */
    const MIN_INTERVAL = 3;

    /** @var int Maximum interval, in seconds. */
    const MAX_INTERVAL = 30;

    /**
     * Available aspect ratios (key => CSS aspect-ratio value).
     *
     * @return array
     */
    public static function get_ratios(): array {
        return [
            '16x9' => '16 / 9',
            '21x9' => '21 / 9',
            '3x1' => '3 / 1',
            '4x3' => '4 / 3',
            '1x1' => '1 / 1',
        ];
    }

    /**
     * Options of the image file manager.
     *
     * @return array
     */
    public static function get_filemanager_options(): array {
        global $CFG;
        require_once($CFG->dirroot . '/repository/lib.php');
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'accepted_types' => ['web_image'],
            'return_types' => \FILE_INTERNAL,
        ];
    }

    /**
     * Instance settings with defaults applied and values sanitised.
     *
     * @param stdClass|null $config Stored block configuration.
     * @return stdClass
     */
    public static function get_settings(?stdClass $config): stdClass {
        $config = $config ?? new stdClass();
        $settings = new stdClass();
        $settings->title = (string) ($config->title ?? '');
        $settings->autoplay = isset($config->autoplay) ? (bool) $config->autoplay : true;
        $interval = (int) ($config->interval ?? self::DEFAULT_INTERVAL);
        $settings->interval = min(self::MAX_INTERVAL, max(self::MIN_INTERVAL, $interval));
        $mode = $config->displaymode ?? self::MODE_SIMPLE;
        $settings->displaymode = in_array($mode, [self::MODE_SIMPLE, self::MODE_PEEK]) ? $mode : self::MODE_SIMPLE;
        $settings->showcaption = isset($config->showcaption) ? (bool) $config->showcaption : true;
        $size = $config->aspectratio ?? '16x9';
        $settings->aspectratio = ($size === self::SIZE_HEIGHT || array_key_exists($size, self::get_ratios())) ? $size : '16x9';
        $height = (int) ($config->height ?? self::DEFAULT_HEIGHT);
        $settings->height = $height > 0 ? $height : self::DEFAULT_HEIGHT;
        $settings->maxheight = max(0, (int) ($config->maxheight ?? 0));
        $settings->slides = [];
        foreach (array_values((array) ($config->slides ?? [])) as $slide) {
            $slide = (object) $slide;
            $settings->slides[] = (object) [
                'title' => trim((string) ($slide->title ?? '')),
                'description' => trim((string) ($slide->description ?? '')),
                'url' => clean_param(trim((string) ($slide->url ?? '')), PARAM_URL),
                'alt' => trim((string) ($slide->alt ?? '')),
                'decorative' => !empty($slide->decorative),
            ];
        }
        return $settings;
    }

    /**
     * Turn the submitted form data into the stored configuration, saving the slide images.
     *
     * Empty slides are dropped, the rest are sorted by their position field and their images are stored with
     * the new slide index as item id.
     *
     * @param stdClass $data Form data without the config_ prefix.
     * @param context $context Block context.
     * @return stdClass Configuration to store.
     */
    public static function save_from_form(stdClass $data, context $context): stdClass {
        $config = new stdClass();
        $config->title = trim((string) ($data->title ?? ''));
        $config->autoplay = empty($data->autoplay) ? 0 : 1;
        $config->interval = (int) ($data->interval ?? self::DEFAULT_INTERVAL);
        $config->displaymode = $data->displaymode ?? self::MODE_SIMPLE;
        $config->showcaption = empty($data->showcaption) ? 0 : 1;
        $config->aspectratio = $data->aspectratio ?? '16x9';
        $config->height = (int) ($data->height ?? self::DEFAULT_HEIGHT);
        $config->maxheight = max(0, (int) ($data->maxheight ?? 0));

        $items = [];
        foreach (array_keys((array) ($data->slidetitle ?? [])) as $i) {
            $draftid = (int) ($data->slideimage[$i] ?? 0);
            $item = (object) [
                'title' => trim((string) ($data->slidetitle[$i] ?? '')),
                'description' => trim((string) ($data->slidedescription[$i] ?? '')),
                'url' => trim((string) ($data->slideurl[$i] ?? '')),
                'alt' => trim((string) ($data->slidealt[$i] ?? '')),
                'decorative' => empty($data->slidedecorative[$i]) ? 0 : 1,
            ];
            $hasimage = $draftid && self::draft_has_files($draftid);
            if (!$hasimage && $item->title === '' && $item->description === '' && $item->url === '') {
                continue;
            }
            if (!$hasimage) {
                $item->alt = '';
                $item->decorative = 0;
            }
            $items[] = ['position' => (int) ($data->slideposition[$i] ?? 0), 'index' => (int) $i,
                'draftid' => $hasimage ? $draftid : 0, 'slide' => $item];
        }
        usort($items, fn($a, $b) => [$a['position'], $a['index']] <=> [$b['position'], $b['index']]);

        $fs = get_file_storage();
        $config->slides = [];
        foreach ($items as $newindex => $item) {
            if ($item['draftid']) {
                file_save_draft_area_files(
                    $item['draftid'],
                    $context->id,
                    'block_slxdslider',
                    self::FILEAREA,
                    $newindex,
                    self::get_filemanager_options()
                );
            } else {
                $fs->delete_area_files($context->id, 'block_slxdslider', self::FILEAREA, $newindex);
            }
            $config->slides[] = $item['slide'];
        }
        // Remove the images (and their variants) of slides that no longer exist. The variants of the other slides
        // are replaced when they are requested again, because their file names are the content hash of the image.
        foreach ([self::FILEAREA, self::VARIANTSAREA] as $filearea) {
            foreach ($fs->get_area_files($context->id, 'block_slxdslider', $filearea, false, 'itemid', false) as $file) {
                if ($file->get_itemid() >= count($config->slides)) {
                    $file->delete();
                }
            }
        }
        return $config;
    }

    /**
     * Whether a draft area holds at least one file.
     *
     * @param int $draftid Draft item id.
     * @return bool
     */
    public static function draft_has_files(int $draftid): bool {
        global $USER;
        $usercontext = context_user::instance($USER->id);
        return !get_file_storage()->is_area_empty($usercontext->id, 'user', 'draft', $draftid);
    }

    /**
     * URL of the image of a slide, if any.
     *
     * @param context $context Block context.
     * @param int $index Slide index.
     * @return moodle_url|null
     */
    public static function get_image_url(context $context, int $index): ?moodle_url {
        $file = self::get_image_file($context, $index);
        if (!$file) {
            return null;
        }
        return moodle_url::make_pluginfile_url(
            $context->id,
            'block_slxdslider',
            self::FILEAREA,
            $index,
            '/' . $file->get_id() . $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Image file of a slide, if any.
     *
     * @param context $context Block context.
     * @param int $index Slide index.
     * @return \stored_file|null
     */
    public static function get_image_file(context $context, int $index): ?\stored_file {
        $files = get_file_storage()->get_area_files($context->id, 'block_slxdslider', self::FILEAREA, $index, 'id DESC', false);
        return reset($files) ?: null;
    }

    /**
     * Generator of the responsive variants of the slide images.
     *
     * @return local\responsive_image
     */
    public static function get_responsive_image(): local\responsive_image {
        return new local\responsive_image('block_slxdslider', self::VARIANTSAREA);
    }

    /**
     * Value of the "sizes" attribute of the slide images: the width of a slide in the viewport, assuming that the
     * slider spans the whole viewport (an upper bound in narrower regions).
     *
     * In the "with neighbouring slides" mode the slide is 86% wide on phones and 76% from 576px (styles.css).
     * With a fixed height, the image covers the slide, so it is at least as wide as that height times its ratio.
     *
     * @param stdClass $settings Settings (see get_settings()).
     * @param int $width Width of the image.
     * @param int $height Height of the image.
     * @return string
     */
    public static function get_image_sizes(stdClass $settings, int $width, int $height): string {
        $sizes = $settings->displaymode === self::MODE_PEEK
            ? ['(max-width: 575.98px)' => '86vw', '' => '76vw']
            : ['' => '100vw'];
        if ($settings->aspectratio === self::SIZE_HEIGHT && $width > 0 && $height > 0) {
            $minwidth = (int) ceil($settings->height * $width / $height);
            $sizes = array_map(fn($size) => "max({$size}, {$minwidth}px)", $sizes);
        }
        $parts = [];
        foreach ($sizes as $media => $size) {
            $parts[] = trim($media . ' ' . $size);
        }
        return implode(', ', $parts);
    }
}
