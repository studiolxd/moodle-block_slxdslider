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

use block_slxdslider\output\slider;
use context_block;
use context_user;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;

#[CoversClass(slides::class)]
#[CoversClass(slider::class)]
#[CoversClass(\block_slxdslider::class)]
/**
 * Tests of the configuration helpers and of the slider renderable.
 *
 * @package    block_slxdslider
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_slxdslider\slides
 * @covers     \block_slxdslider\output\slider
 * @covers     \block_slxdslider
 */
final class slider_test extends \advanced_testcase {
    /**
     * Create a slider block in a new course.
     *
     * @param stdClass|null $config Block configuration.
     * @return context_block
     */
    protected function create_block(?stdClass $config = null): context_block {
        $course = $this->getDataGenerator()->create_course();
        $options = $config ? ['configdata' => base64_encode(serialize($config))] : [];
        $block = $this->getDataGenerator()->create_block('slxdslider', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'pagetypepattern' => 'course-view-*',
        ], $options);
        return context_block::instance($block->id);
    }

    /**
     * Create a draft area with one image.
     *
     * @param string $filename File name.
     * @return int Draft item id.
     */
    protected function create_draft_image(string $filename): int {
        global $CFG, $USER;
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => $filename,
        ], $CFG->dirroot . '/blocks/slxdslider/tests/fixtures/slide.png');
        return $draftid;
    }

    /**
     * Defaults and sanitising of the instance settings.
     */
    public function test_get_settings_defaults(): void {
        $settings = slides::get_settings(null);
        $this->assertTrue($settings->autoplay);
        $this->assertSame(6, $settings->interval);
        $this->assertSame(slides::MODE_SIMPLE, $settings->displaymode);
        $this->assertTrue($settings->showcaption);
        $this->assertSame('16x9', $settings->aspectratio);
        $this->assertSame(0, $settings->maxheight);
        $this->assertSame([], $settings->slides);

        $settings = slides::get_settings((object) ['autoplay' => 0, 'interval' => 1000, 'displaymode' => 'bogus',
            'aspectratio' => 'bogus', 'showcaption' => 0, 'maxheight' => -5,
            'slides' => [['title' => ' A ', 'url' => 'javascript:alert(1)']]]);
        $this->assertFalse($settings->autoplay);
        $this->assertSame(0, $settings->maxheight);
        $this->assertSame(slides::MAX_INTERVAL, $settings->interval);
        $this->assertSame(slides::MODE_SIMPLE, $settings->displaymode);
        $this->assertSame('16x9', $settings->aspectratio);
        $this->assertFalse($settings->showcaption);
        $this->assertSame('A', $settings->slides[0]->title);
        $this->assertSame('', $settings->slides[0]->url);
    }

    /**
     * Saving the form: empty slides are dropped, slides are sorted and images follow their slide.
     */
    public function test_save_from_form(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = $this->create_block();

        $data = (object) [
            'title' => 'News',
            'autoplay' => 1,
            'interval' => 8,
            'displaymode' => slides::MODE_PEEK,
            'showcaption' => 1,
            'aspectratio' => '3x1',
            'height' => 400,
            'maxheight' => 500,
            'slidecount' => 3,
            'slideimage' => [0 => $this->create_draft_image('first.png'), 1 => 0, 2 => $this->create_draft_image('third.png'),
                3 => file_get_unused_draft_itemid()],
            'slidealt' => [0 => 'First image', 1 => '', 2 => '', 3 => ''],
            'slidedecorative' => [0 => 0, 1 => 0, 2 => 1, 3 => 0],
            'slidetitle' => [0 => 'First', 1 => 'Second', 2 => '', 3 => ''],
            'slidedescription' => [0 => '', 1 => 'Text only', 2 => '', 3 => ''],
            'slideurl' => [0 => 'https://example.com', 1 => '', 2 => '', 3 => ''],
            'slideposition' => [0 => 3, 1 => 1, 2 => 2, 3 => 4],
        ];
        $config = slides::save_from_form($data, $context);

        $this->assertSame('News', $config->title);
        $this->assertSame(slides::MODE_PEEK, $config->displaymode);
        $this->assertSame(500, $config->maxheight);
        $this->assertCount(3, $config->slides);
        $this->assertSame('Second', $config->slides[0]->title);
        $this->assertSame('', $config->slides[1]->title);
        $this->assertSame(1, $config->slides[1]->decorative);
        $this->assertSame('First', $config->slides[2]->title);
        $this->assertSame('https://example.com', $config->slides[2]->url);

        $fs = get_file_storage();
        $this->assertTrue($fs->is_area_empty($context->id, 'block_slxdslider', slides::FILEAREA, 0));
        $files = $fs->get_area_files($context->id, 'block_slxdslider', slides::FILEAREA, 1, 'id', false);
        $this->assertSame('third.png', reset($files)->get_filename());
        $files = $fs->get_area_files($context->id, 'block_slxdslider', slides::FILEAREA, 2, 'id', false);
        $this->assertSame('first.png', reset($files)->get_filename());

        // Removing slides deletes the images that are left over.
        $data->slidetitle = [0 => 'Only'];
        $data->slideimage = [0 => 0];
        $config = slides::save_from_form($data, $context);
        $this->assertCount(1, $config->slides);
        $this->assertTrue($fs->is_area_empty($context->id, 'block_slxdslider', slides::FILEAREA, false));
    }

    /**
     * The block keeps an already normalised configuration (e.g. instance_config_commit()) untouched.
     */
    public function test_instance_config_save_keeps_normalised_config(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = $this->create_block();
        $record = $DB->get_record('block_instances', ['id' => $context->instanceid]);
        $block = block_instance('slxdslider', $record);
        $config = (object) ['title' => 'Kept', 'slides' => [(object) ['title' => 'One']]];
        $block->instance_config_save($config);

        $record = $DB->get_record('block_instances', ['id' => $context->instanceid]);
        $stored = unserialize_object(base64_decode($record->configdata));
        $this->assertSame('Kept', $stored->title);
        $this->assertSame('One', $stored->slides[0]->title);
    }

    /**
     * Data exported for the templates.
     */
    public function test_export_for_template(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $config = (object) [
            'title' => '',
            'autoplay' => 1,
            'interval' => 5,
            'displaymode' => slides::MODE_PEEK,
            'showcaption' => 0,
            'aspectratio' => '21x9',
            'slides' => [
                (object) ['title' => 'With image', 'description' => '', 'url' => 'https://example.com', 'alt' => 'Alt',
                    'decorative' => 0],
                (object) ['title' => 'Text only', 'description' => 'More', 'url' => '', 'alt' => '', 'decorative' => 0],
            ],
        ];
        $context = $this->create_block($config);
        get_file_storage()->create_file_from_pathname(
            ['contextid' => $context->id, 'component' => 'block_slxdslider',
            'filearea' => slides::FILEAREA, 'itemid' => 0, 'filepath' => '/', 'filename' => 'slide.png'],
            __DIR__ . '/fixtures/slide.png'
        );

        $slider = new slider($config, $context, 'News');
        $this->assertTrue($slider->has_slides());
        $data = $slider->export_for_template($PAGE->get_renderer('block_slxdslider'));

        $this->assertSame('News', $data['label']);
        $this->assertTrue($data['peek']);
        $this->assertTrue($data['autoplay']);
        $this->assertTrue($data['multiple']);
        $this->assertSame(5000, $data['interval']);
        $this->assertSame('--slxdslider-ratio: 21 / 9;', $data['style']);
        $this->assertCount(2, $data['slides']);
        $this->assertCount(2, $data['indicators']);

        // A maximum height caps the aspect ratio.
        $config->maxheight = 500;
        $capped = (new slider($config, $context))->export_for_template($PAGE->get_renderer('block_slxdslider'));
        $this->assertSame('--slxdslider-ratio: 21 / 9; --slxdslider-max-height: 500px;', $capped['style']);

        [$first, $second] = $data['slides'];
        $this->assertSame('1 of 2', $first['label']);
        $this->assertTrue($first['active']);
        $this->assertTrue($first['hasimage']);
        // The fixture is 320px wide: a single responsive variant, as wide as the original.
        $hash = sha1_file(__DIR__ . '/fixtures/slide.png');
        $ext = local\responsive_image::get_extension();
        $this->assertStringContainsString('/block_slxdslider/slidevariants/0/320/' . $hash . '.' . $ext, $first['imageurl']);
        $this->assertStringEndsWith(' 320w', $first['srcset']);
        $this->assertSame('(max-width: 575.98px) 86vw, 76vw', $first['sizes']);
        $this->assertSame(320, $first['imagewidth']);
        $this->assertSame(180, $first['imageheight']);
        $this->assertSame('', $second['srcset']);
        $this->assertSame('Alt', $first['alt']);
        $this->assertTrue($first['haslink']);
        $this->assertFalse($first['showcaption']);
        $this->assertFalse($second['active']);
        $this->assertFalse($second['hasimage']);
        $this->assertTrue($second['textonly']);
        // Slides without image always show their text.
        $this->assertTrue($second['showcaption']);

        // A single slide has no automatic advance and no controls.
        $config->slides = [$config->slides[1]];
        $config->aspectratio = slides::SIZE_HEIGHT;
        $config->height = 300;
        // The maximum height only applies to aspect ratios.
        $data = (new slider($config, $context))->export_for_template($PAGE->get_renderer('block_slxdslider'));
        $this->assertFalse($data['autoplay']);
        $this->assertFalse($data['multiple']);
        $this->assertSame('Slider', $data['label']);
        $this->assertSame('--slxdslider-height: 300px;', $data['style']);

        // Rendering through the renderer uses the templates.
        $html = $PAGE->get_renderer('block_slxdslider')->render(new slider($config, $context));
        $this->assertStringContainsString('aria-roledescription="carousel"', $html);
    }

    /**
     * The "sizes" attribute follows the display mode and, with a fixed height, the ratio of the image.
     */
    public function test_get_image_sizes(): void {
        $settings = slides::get_settings((object) ['displaymode' => slides::MODE_SIMPLE]);
        $this->assertSame('100vw', slides::get_image_sizes($settings, 1600, 900));

        $settings = slides::get_settings((object) ['displaymode' => slides::MODE_PEEK]);
        $this->assertSame('(max-width: 575.98px) 86vw, 76vw', slides::get_image_sizes($settings, 1600, 900));

        $settings = slides::get_settings((object) ['aspectratio' => slides::SIZE_HEIGHT, 'height' => 450]);
        $this->assertSame('max(100vw, 800px)', slides::get_image_sizes($settings, 1600, 900));
    }

    /**
     * The first image has a high fetch priority; the rest are lazy. All of them keep their alternative text.
     */
    public function test_slide_images_markup(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $slide = fn($alt) => (object) ['title' => '', 'description' => '', 'url' => '', 'alt' => $alt, 'decorative' => 0];
        $config = (object) ['displaymode' => slides::MODE_SIMPLE, 'slides' => [$slide('First'), $slide('Second')]];
        $context = $this->create_block($config);
        foreach ([0, 1] as $index) {
            get_file_storage()->create_file_from_pathname(
                ['contextid' => $context->id, 'component' => 'block_slxdslider',
                'filearea' => slides::FILEAREA, 'itemid' => $index, 'filepath' => '/', 'filename' => 'slide.png'],
                __DIR__ . '/fixtures/slide.png'
            );
        }

        $html = $PAGE->get_renderer('block_slxdslider')->render(new slider($config, $context));

        preg_match_all('#<img class="slxdslider-image"[^>]*>#', $html, $matches);
        $this->assertCount(2, $matches[0]);
        [$first, $second] = $matches[0];
        $this->assertStringContainsString('alt="First"', $first);
        $this->assertStringContainsString('sizes="100vw"', $first);
        $this->assertStringContainsString('width="320" height="180"', $first);
        $this->assertStringContainsString('fetchpriority="high"', $first);
        $this->assertStringNotContainsString('loading=', $first);
        $this->assertStringContainsString('alt="Second"', $second);
        $this->assertStringContainsString('/slidevariants/1/320/', $second);
        $this->assertStringContainsString('loading="lazy" decoding="async"', $second);
        $this->assertStringNotContainsString('fetchpriority', $second);
    }

    /**
     * Saving the form deletes the variants of the slides that no longer exist.
     */
    public function test_save_from_form_deletes_old_variants(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = $this->create_block();
        $fs = get_file_storage();
        $generator = slides::get_responsive_image();
        foreach ([0, 1] as $index) {
            $source = $fs->create_file_from_pathname(
                ['contextid' => $context->id, 'component' => 'block_slxdslider',
                'filearea' => slides::FILEAREA, 'itemid' => $index, 'filepath' => '/', 'filename' => 'slide.png'],
                __DIR__ . '/fixtures/slide.png'
            );
            $this->assertNotNull($generator->get_variant($source, $index, '', 320));
        }

        $data = (object) [
            'slidecount' => 1,
            'slidetitle' => [0 => 'Only one'],
            'slidedescription' => [0 => ''],
            'slideurl' => [0 => ''],
            'slidealt' => [0 => ''],
            'slideposition' => [0 => 0],
            'slideimage' => [0 => 0],
        ];
        slides::save_from_form($data, $context);

        $this->assertTrue($fs->is_area_empty($context->id, 'block_slxdslider', slides::VARIANTSAREA, 1));
        $this->assertTrue($fs->is_area_empty($context->id, 'block_slxdslider', slides::FILEAREA, 1));
    }

    /**
     * Images are deleted and copied with the block.
     */
    public function test_instance_delete_and_copy(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = $this->create_block();
        $fs = get_file_storage();
        $fs->create_file_from_pathname(
            ['contextid' => $context->id, 'component' => 'block_slxdslider',
            'filearea' => slides::FILEAREA, 'itemid' => 0, 'filepath' => '/', 'filename' => 'slide.png'],
            __DIR__ . '/fixtures/slide.png'
        );

        $copycontext = $this->create_block();
        $copy = block_instance('slxdslider', $DB->get_record('block_instances', ['id' => $copycontext->instanceid]));
        $copy->instance_copy($context->instanceid);
        $this->assertFalse($fs->is_area_empty($copycontext->id, 'block_slxdslider', slides::FILEAREA, 0));

        $copy->instance_delete();
        $this->assertTrue($fs->is_area_empty($copycontext->id, 'block_slxdslider', slides::FILEAREA, false));
    }

    /**
     * The block can be added to the front page and courses, never to the Dashboard.
     */
    public function test_applicable_formats(): void {
        $block = block_instance('slxdslider');
        $formats = $block->applicable_formats();
        $this->assertTrue($formats['site-index']);
        $this->assertTrue($formats['course-view']);
        $this->assertFalse($formats['my']);
        $this->assertTrue($block->instance_allow_multiple());
    }
}
