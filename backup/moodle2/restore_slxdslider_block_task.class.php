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
 * Restore task of block_slxdslider: the configuration travels in configdata and the images in the slides file area.
 *
 * @package    block_slxdslider
 * @category   backup
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore task of block_slxdslider.
 *
 * @package    block_slxdslider
 * @category   backup
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_slxdslider_block_task extends restore_block_task {
    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * No specific steps: configdata and file areas are handled by the generic block steps.
     */
    protected function define_my_steps() {
    }

    /**
     * File areas of the block.
     *
     * @return array
     */
    public function get_fileareas() {
        return ['slides'];
    }

    /**
     * No configdata attributes need link encoding.
     *
     * @return array
     */
    public function get_configdata_encoded_attributes() {
        return [];
    }

    /**
     * No contents to decode.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [];
    }

    /**
     * No decode rules.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [];
    }
}
