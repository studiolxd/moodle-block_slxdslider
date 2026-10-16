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

namespace block_slxdslider\output;

use block_slxdslider\slides;
use context;
use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use stdClass;

/**
 * Renderable slider of a block instance.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class slider implements named_templatable, renderable {
    /** @var stdClass Sanitised settings. */
    protected stdClass $settings;

    /** @var context Block context. */
    protected context $context;

    /** @var string Accessible name of the carousel. */
    protected string $label;

    /**
     * Constructor.
     *
     * @param stdClass $config Stored block configuration.
     * @param context $context Block context.
     * @param string $label Accessible name of the carousel (usually the block title).
     */
    public function __construct(stdClass $config, context $context, string $label = '') {
        $this->context = $context;
        $this->label = $label;
        $this->settings = slides::get_settings($config);
    }

    /**
     * Whether there is at least one slide to show.
     *
     * @return bool
     */
    public function has_slides(): bool {
        return !empty($this->settings->slides);
    }

    /**
     * Template name.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'block_slxdslider/slider';
    }

    /**
     * Data for the slider template.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $settings = $this->settings;
        $total = count($settings->slides);
        $multiple = $total > 1;

        $slides = [];
        $responsive = slides::get_responsive_image();
        foreach ($settings->slides as $index => $slide) {
            $imagefile = slides::get_image_file($this->context, $index);
            $imageurl = $imagefile ? slides::get_image_url($this->context, $index) : null;
            $image = $imagefile ? $responsive->get_image_data($imagefile, $index) : null;
            $title = $slide->title !== '' ? format_string($slide->title, true, ['context' => $this->context]) : '';
            $description = $slide->description !== ''
                ? format_string($slide->description, true, ['context' => $this->context]) : '';
            $slides[] = [
                'index' => $index,
                'number' => $index + 1,
                'label' => get_string('slidexofn', 'block_slxdslider', ['number' => $index + 1, 'total' => $total]),
                'active' => $index === 0,
                'hasimage' => $imageurl !== null,
                'imageurl' => $image['src'] ?? ($imageurl ? $imageurl->out(false) : ''),
                'srcset' => $image['srcset'] ?? '',
                'sizes' => $image ? slides::get_image_sizes($settings, $image['width'], $image['height']) : '',
                'imagewidth' => $image['width'] ?? 0,
                'imageheight' => $image['height'] ?? 0,
                'alt' => ($imageurl && !$slide->decorative) ? $slide->alt : '',
                'title' => $title,
                'description' => $description,
                'hastext' => $title !== '' || $description !== '',
                'url' => $slide->url,
                'haslink' => $slide->url !== '',
                // Text is always shown on slides without image; on the rest only if captions are enabled.
                'showcaption' => ($title !== '' || $description !== '') && ($settings->showcaption || $imageurl === null),
                'textonly' => $imageurl === null,
            ];
        }

        if ($settings->aspectratio === slides::SIZE_HEIGHT) {
            $style = '--slxdslider-height: ' . $settings->height . 'px;';
        } else {
            $style = '--slxdslider-ratio: ' . slides::get_ratios()[$settings->aspectratio] . ';';
            if ($settings->maxheight) {
                $style .= ' --slxdslider-max-height: ' . $settings->maxheight . 'px;';
            }
        }

        $autoplay = $multiple && $settings->autoplay;
        return [
            'uniqid' => uniqid('slxdslider-'),
            'label' => $this->label !== '' ? $this->label : get_string('pluginname', 'block_slxdslider'),
            'displaymode' => $settings->displaymode,
            'peek' => $settings->displaymode === slides::MODE_PEEK,
            'fixedheight' => $settings->aspectratio === slides::SIZE_HEIGHT,
            'style' => $style,
            'autoplay' => $autoplay,
            'interval' => $settings->interval * 1000,
            'multiple' => $multiple,
            'total' => $total,
            'slides' => $slides,
            'indicators' => array_map(fn($slide) => [
                'index' => $slide['index'],
                'number' => $slide['number'],
                'active' => $slide['active'],
            ], $slides),
        ];
    }
}
