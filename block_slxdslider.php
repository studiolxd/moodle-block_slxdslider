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
 * Slider block: an accessible carousel of slides with image, title, description and link.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_slxdslider\slides;

/**
 * Slider block class.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_slxdslider extends block_base {
    /**
     * Initialise the block.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_slxdslider');
    }

    /**
     * Set the title from the instance configuration.
     */
    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = format_string($this->config->title, true, ['context' => $this->context]);
        } else {
            $this->title = get_string('pluginname', 'block_slxdslider');
        }
    }

    /**
     * Where the block can be added: front page and courses, never the Dashboard.
     *
     * The Dashboard is excluded because any user could then upload images into a block in their user context,
     * which would turn them into personal data.
     *
     * @return array
     */
    public function applicable_formats() {
        return [
            'all' => false,
            'site-index' => true,
            'course-view' => true,
            'my' => false,
        ];
    }

    /**
     * Several sliders may live on the same page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return true;
    }

    /**
     * No site-wide settings.
     *
     * @return bool
     */
    public function has_config() {
        return false;
    }

    /**
     * Hide the block header when no title has been configured.
     *
     * @return bool
     */
    public function hide_header() {
        return empty($this->config->title);
    }

    /**
     * Build the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';

        if (empty($this->instance)) {
            return $this->content;
        }

        $slider = new \block_slxdslider\output\slider($this->config ?? new stdClass(), $this->context, $this->title);
        if (!$slider->has_slides()) {
            if ($this->page->user_is_editing() && $this->user_can_edit()) {
                $this->content->text = $this->page->get_renderer('block_slxdslider')->render_from_template(
                    'block_slxdslider/empty',
                    []
                );
            }
            return $this->content;
        }

        $this->content->text = $this->page->get_renderer('block_slxdslider')->render($slider);
        return $this->content;
    }

    /**
     * Add a class so themes can target the block region.
     *
     * @return array
     */
    public function html_attributes() {
        $attributes = parent::html_attributes();
        $attributes['class'] .= ' block_slxdslider-' . slides::get_settings($this->config ?? null)->displaymode;
        return $attributes;
    }

    /**
     * Turn the submitted form data into the stored configuration and move the images to the block file area.
     *
     * @param stdClass $data Form data (config_ prefix already removed).
     * @param bool $nolongerused Not used.
     */
    public function instance_config_save($data, $nolongerused = false) {
        if (isset($data->slidecount)) {
            $data = slides::save_from_form($data, $this->context);
        }
        parent::instance_config_save($data, $nolongerused);
    }

    /**
     * Delete the images when the block is deleted.
     *
     * @return bool
     */
    public function instance_delete() {
        get_file_storage()->delete_area_files($this->context->id, 'block_slxdslider');
        return true;
    }

    /**
     * Copy the images when the block is copied.
     *
     * @param int $fromid Id of the block instance being copied.
     * @return bool
     */
    public function instance_copy($fromid) {
        $fromcontext = context_block::instance($fromid);
        $fs = get_file_storage();
        $files = $fs->get_area_files($fromcontext->id, 'block_slxdslider', slides::FILEAREA, false, 'id ASC', false);
        foreach ($files as $file) {
            $fs->create_file_from_storedfile(['contextid' => $this->context->id], $file);
        }
        return true;
    }
}
