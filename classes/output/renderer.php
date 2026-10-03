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

/**
 * Renderer of block_slxdslider. Themes can override it or, more simply, the Mustache templates.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends \plugin_renderer_base {
    /**
     * Render a slider.
     *
     * @param slider $slider Slider.
     * @return string HTML.
     */
    protected function render_slider(slider $slider): string {
        return $this->render_from_template($slider->get_template_name($this), $slider->export_for_template($this));
    }
}
