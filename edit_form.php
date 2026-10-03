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
 * Configuration form of block_slxdslider.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_slxdslider\slides;

/**
 * Configuration form of block_slxdslider: instance options and a repeatable list of slides.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_slxdslider_edit_form extends block_edit_form {
    /** @var int Maximum number of slides in the position selector. */
    const MAX_POSITIONS = 50;

    /**
     * Form fields specific to this block.
     *
     * @param MoodleQuickForm $mform The form being built.
     */
    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('settingsheader', 'block_slxdslider'));

        $mform->addElement('text', 'config_title', get_string('configtitle', 'block_slxdslider'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->addHelpButton('config_title', 'configtitle', 'block_slxdslider');

        $mform->addElement('advcheckbox', 'config_autoplay', get_string('autoplay', 'block_slxdslider'));
        $mform->setDefault('config_autoplay', 1);
        $mform->addHelpButton('config_autoplay', 'autoplay', 'block_slxdslider');

        $intervals = [];
        for ($i = slides::MIN_INTERVAL; $i <= slides::MAX_INTERVAL; $i++) {
            $intervals[$i] = $i;
        }
        $mform->addElement('select', 'config_interval', get_string('interval', 'block_slxdslider'), $intervals);
        $mform->setDefault('config_interval', slides::DEFAULT_INTERVAL);
        $mform->hideIf('config_interval', 'config_autoplay', 'notchecked');

        $mform->addElement('select', 'config_displaymode', get_string('displaymode', 'block_slxdslider'), [
            slides::MODE_SIMPLE => get_string('displaymode_simple', 'block_slxdslider'),
            slides::MODE_PEEK => get_string('displaymode_peek', 'block_slxdslider'),
        ]);
        $mform->setDefault('config_displaymode', slides::MODE_SIMPLE);
        $mform->addHelpButton('config_displaymode', 'displaymode', 'block_slxdslider');

        $mform->addElement('advcheckbox', 'config_showcaption', get_string('showcaption', 'block_slxdslider'));
        $mform->setDefault('config_showcaption', 1);
        $mform->addHelpButton('config_showcaption', 'showcaption', 'block_slxdslider');

        $sizes = [];
        foreach (array_keys(slides::get_ratios()) as $ratio) {
            $sizes[$ratio] = get_string('ratio_' . $ratio, 'block_slxdslider');
        }
        $sizes[slides::SIZE_HEIGHT] = get_string('ratio_height', 'block_slxdslider');
        $mform->addElement('select', 'config_aspectratio', get_string('aspectratio', 'block_slxdslider'), $sizes);
        $mform->setDefault('config_aspectratio', '16x9');

        $mform->addElement('text', 'config_height', get_string('height', 'block_slxdslider'), ['size' => 5]);
        $mform->setType('config_height', PARAM_INT);
        $mform->setDefault('config_height', slides::DEFAULT_HEIGHT);
        $mform->hideIf('config_height', 'config_aspectratio', 'neq', slides::SIZE_HEIGHT);

        $mform->addElement('text', 'config_maxheight', get_string('maxheight', 'block_slxdslider'), ['size' => 5]);
        $mform->setType('config_maxheight', PARAM_INT);
        $mform->setDefault('config_maxheight', 0);
        $mform->addHelpButton('config_maxheight', 'maxheight', 'block_slxdslider');
        $mform->hideIf('config_maxheight', 'config_aspectratio', 'eq', slides::SIZE_HEIGHT);

        // Repeatable slides.
        $count = max(1, count((array) ($this->block->config->slides ?? [])));
        $positions = [];
        for ($i = 1; $i <= self::MAX_POSITIONS; $i++) {
            $positions[$i] = $i;
        }

        $elements = [
            $mform->createElement('header', 'slideheader', get_string('slideheader', 'block_slxdslider')),
            $mform->createElement(
                'filemanager',
                'config_slideimage',
                get_string('slideimage', 'block_slxdslider'),
                null,
                slides::get_filemanager_options()
            ),
            $mform->createElement('text', 'config_slidealt', get_string('slidealt', 'block_slxdslider'), ['size' => 60]),
            $mform->createElement('advcheckbox', 'config_slidedecorative', get_string('slidedecorative', 'block_slxdslider')),
            $mform->createElement('text', 'config_slidetitle', get_string('slidetitle', 'block_slxdslider'), ['size' => 60]),
            $mform->createElement(
                'textarea',
                'config_slidedescription',
                get_string('slidedescription', 'block_slxdslider'),
                ['rows' => 3, 'cols' => 60]
            ),
            $mform->createElement('text', 'config_slideurl', get_string('slideurl', 'block_slxdslider'), ['size' => 60]),
            $mform->createElement(
                'select',
                'config_slideposition',
                get_string('slideposition', 'block_slxdslider'),
                $positions
            ),
            $mform->createElement('submit', 'config_slidedelete', get_string('slidedelete', 'block_slxdslider'), [], false),
        ];
        $options = [
            'slideheader' => ['expanded' => true],
            'config_slidealt' => ['type' => PARAM_TEXT, 'helpbutton' => ['slidealt', 'block_slxdslider']],
            'config_slidedecorative' => ['disabledif' => ['config_slidealt', 'neq', '']],
            'config_slidetitle' => ['type' => PARAM_TEXT],
            'config_slidedescription' => ['type' => PARAM_TEXT],
            'config_slideurl' => ['type' => PARAM_URL],
            'config_slideposition' => ['helpbutton' => ['slideposition', 'block_slxdslider']],
        ];
        $repeats = $this->repeat_elements(
            $elements,
            $count,
            $options,
            'config_slidecount',
            'slideadd',
            1,
            get_string('slideadd', 'block_slxdslider'),
            false,
            'config_slidedelete'
        );
        for ($i = 0; $i < $repeats; $i++) {
            if ($mform->elementExists("config_slideposition[$i]")) {
                $mform->setDefault("config_slideposition[$i]", $i + 1);
            }
        }
    }

    /**
     * Load the stored slides into the repeated fields.
     *
     * @param stdClass $defaults Default values.
     */
    public function set_data($defaults) {
        $config = $this->block->config ?? null;
        $slides = slides::get_settings($config)->slides;
        foreach ($slides as $i => $slide) {
            $draftid = 0;
            file_prepare_draft_area(
                $draftid,
                $this->block->context->id,
                'block_slxdslider',
                slides::FILEAREA,
                $i,
                slides::get_filemanager_options()
            );
            $defaults->{"config_slideimage[$i]"} = $draftid;
            $defaults->{"config_slidealt[$i]"} = $slide->alt;
            $defaults->{"config_slidedecorative[$i]"} = (int) $slide->decorative;
            $defaults->{"config_slidetitle[$i]"} = $slide->title;
            $defaults->{"config_slidedescription[$i]"} = $slide->description;
            $defaults->{"config_slideurl[$i]"} = $slide->url;
            $defaults->{"config_slideposition[$i]"} = $i + 1;
        }

        // The slides list has no form element of its own; keep parent::set_data() from copying it.
        if ($config && isset($config->slides)) {
            $stored = $config->slides;
            unset($this->block->config->slides);
            parent::set_data($defaults);
            $this->block->config->slides = $stored;
        } else {
            parent::set_data($defaults);
        }
    }

    /**
     * Validate the slides: alternative text for images and an accessible name for links.
     *
     * @param array $data Submitted data.
     * @param array $files Submitted files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (($data['config_aspectratio'] ?? '') === slides::SIZE_HEIGHT) {
            $height = (int) ($data['config_height'] ?? 0);
            if ($height < 100 || $height > 2000) {
                $errors['config_height'] = get_string('errorheight', 'block_slxdslider');
            }
        } else {
            $maxheight = (int) ($data['config_maxheight'] ?? 0);
            if ($maxheight !== 0 && ($maxheight < 100 || $maxheight > 2000)) {
                $errors['config_maxheight'] = get_string('errormaxheight', 'block_slxdslider');
            }
        }

        foreach (array_keys((array) ($data['config_slidetitle'] ?? [])) as $i) {
            $hasimage = !empty($data['config_slideimage'][$i]) && slides::draft_has_files((int) $data['config_slideimage'][$i]);
            $alt = trim((string) ($data['config_slidealt'][$i] ?? ''));
            $decorative = !empty($data['config_slidedecorative'][$i]);
            $title = trim((string) ($data['config_slidetitle'][$i] ?? ''));
            $description = trim((string) ($data['config_slidedescription'][$i] ?? ''));
            $url = trim((string) ($data['config_slideurl'][$i] ?? ''));

            if ($hasimage && $alt === '' && !$decorative) {
                $errors["config_slidealt[$i]"] = get_string('erroraltrequired', 'block_slxdslider');
            }
            if ($url !== '') {
                if (clean_param($url, PARAM_URL) === '') {
                    $errors["config_slideurl[$i]"] = get_string('errorurl', 'block_slxdslider');
                } else if ($title === '' && $description === '' && (!$hasimage || $decorative || $alt === '')) {
                    $errors["config_slideurl[$i]"] = get_string('errorlinkname', 'block_slxdslider');
                }
            }
        }
        return $errors;
    }
}
