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

namespace block_slxdslider\local;

use PHPUnit\Framework\Attributes\CoversClass;
use stored_file;

#[CoversClass(responsive_image::class)]
/**
 * Tests of the responsive variants of the images.
 *
 * @package    block_slxdslider
 * @category   test
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_slxdslider\local\responsive_image
 */
final class responsive_image_test extends \advanced_testcase {
    /**
     * Stores a generated image in the system context.
     *
     * @param int $width Width.
     * @param int $height Height.
     * @param string $filename File name (its extension sets the format: png or jpg).
     * @param int $red Red component of the colour (to get different contents).
     * @return stored_file
     */
    private function create_image(int $width, int $height, string $filename = 'image.png', int $red = 200): stored_file {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, $red, 100, 50));
        ob_start();
        str_ends_with($filename, '.jpg') ? imagejpeg($image) : imagepng($image);
        $content = ob_get_clean();
        return get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'block_slxdslider',
            'filearea' => 'test',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Generator of the tests.
     *
     * @return responsive_image
     */
    private function get_generator(): responsive_image {
        return new responsive_image('block_slxdslider', 'testvariants');
    }

    /**
     * The widths are those narrower than the original, plus the original when it is not wider than the largest one.
     */
    public function test_get_widths(): void {
        $this->assertSame([480, 800, 1200, 1600], responsive_image::get_widths(4000));
        $this->assertSame([480, 800, 1200, 1600], responsive_image::get_widths(1600));
        $this->assertSame([480, 800, 1000], responsive_image::get_widths(1000));
        $this->assertSame([480], responsive_image::get_widths(480));
        $this->assertSame([300], responsive_image::get_widths(300));
        $this->assertSame([], responsive_image::get_widths(0));
    }

    /**
     * The variants are WebP when GD can write it, JPEG otherwise.
     */
    public function test_get_extension(): void {
        $this->assertSame(responsive_image::supports_webp() ? 'webp' : 'jpg', responsive_image::get_extension());
    }

    /**
     * Paths of the variant requests.
     */
    public function test_parse_request(): void {
        $hash = sha1('x');
        $this->assertSame(
            ['itemid' => 3, 'subdir' => '', 'width' => 800, 'contenthash' => $hash, 'extension' => 'webp'],
            responsive_image::parse_request(['3', '800', $hash . '.webp'])
        );
        $this->assertSame(
            ['itemid' => 0, 'subdir' => 'area/photo.jpg', 'width' => 480, 'contenthash' => $hash, 'extension' => 'jpg'],
            responsive_image::parse_request(['0', 'area', 'photo.jpg', '480', $hash . '.jpg'])
        );
        $this->assertNull(responsive_image::parse_request(['3', $hash . '.webp']));
        $this->assertNull(responsive_image::parse_request(['x', '800', $hash . '.webp']));
        $this->assertNull(responsive_image::parse_request(['3', 'big', $hash . '.webp']));
        $this->assertNull(responsive_image::parse_request(['3', '800', 'photo.webp']));
        $this->assertNull(responsive_image::parse_request(['3', '800', $hash . '.png']));
    }

    /**
     * Data for the templates: srcset with the variants, src with the 800px one and the size of the original.
     */
    public function test_get_image_data(): void {
        $this->resetAfterTest();
        $source = $this->create_image(2000, 1000);
        $ext = responsive_image::get_extension();
        $hash = $source->get_contenthash();

        $data = $this->get_generator()->get_image_data($source, 2);

        $this->assertSame(2000, $data['width']);
        $this->assertSame(1000, $data['height']);
        $this->assertStringEndsWith("/block_slxdslider/testvariants/2/800/{$hash}.{$ext}", $data['src']);
        $candidates = explode(', ', $data['srcset']);
        $this->assertCount(4, $candidates);
        foreach ([480, 800, 1200, 1600] as $i => $width) {
            $this->assertStringEndsWith("/testvariants/2/{$width}/{$hash}.{$ext} {$width}w", $candidates[$i]);
        }
        // Rendering does not generate anything.
        $this->assertTrue(get_file_storage()->is_area_empty($source->get_contextid(), 'block_slxdslider', 'testvariants'));

        // A small image: its own width only, also as src.
        $smallfile = $this->create_image(300, 200, 'small.png');
        $small = $this->get_generator()->get_image_data($smallfile, 0, 'sub/dir');
        $this->assertStringEndsWith('/testvariants/0/sub/dir/300/' . $smallfile->get_contenthash() . '.' . $ext, $small['src']);
        $this->assertStringEndsWith(' 300w', $small['srcset']);
    }

    /**
     * Originals that cannot be resized (not images, SVG, GIF) have no variants.
     */
    public function test_get_image_data_not_resizable(): void {
        $this->resetAfterTest();
        $fs = get_file_storage();
        $record = ['contextid' => \context_system::instance()->id, 'component' => 'block_slxdslider', 'filearea' => 'test',
            'itemid' => 0, 'filepath' => '/'];
        $text = $fs->create_file_from_string($record + ['filename' => 'fake.jpg'], 'not an image');
        $svg = $fs->create_file_from_string(
            $record + ['filename' => 'image.svg'],
            '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>'
        );
        $gif = $fs->create_file_from_string(
            $record + ['filename' => 'image.gif'],
            base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==')
        );

        foreach ([$text, $svg, $gif] as $file) {
            $this->assertNull($this->get_generator()->get_image_data($file), $file->get_filename());
            $this->assertNull($this->get_generator()->get_variant($file, 0, '', 480), $file->get_filename());
        }
    }

    /**
     * A variant is generated once, with the requested width and the format of the variants, and then reused.
     */
    public function test_get_variant(): void {
        $this->resetAfterTest();
        $source = $this->create_image(2000, 1000, 'photo.jpg');
        $generator = $this->get_generator();

        $variant = $generator->get_variant($source, 1, '', 800);

        $this->assertInstanceOf(stored_file::class, $variant);
        $this->assertSame('block_slxdslider', $variant->get_component());
        $this->assertSame('testvariants', $variant->get_filearea());
        $this->assertSame(1, (int) $variant->get_itemid());
        $this->assertSame('/800/', $variant->get_filepath());
        $this->assertSame($source->get_contenthash() . '.' . responsive_image::get_extension(), $variant->get_filename());
        $this->assertSame(responsive_image::supports_webp() ? 'image/webp' : 'image/jpeg', $variant->get_mimetype());
        $info = getimagesizefromstring($variant->get_content());
        $this->assertSame([800, 400], [$info[0], $info[1]]);
        $this->assertLessThan($source->get_filesize(), $variant->get_filesize());

        // The second request reuses it.
        $this->assertSame((int) $variant->get_id(), (int) $generator->get_variant($source, 1, '', 800)->get_id());

        // Widths that are not those of the variants are refused (never wider than the original).
        $this->assertNull($generator->get_variant($source, 1, '', 801));
        $this->assertNull($generator->get_variant($this->create_image(600, 300, 'small.jpg'), 1, '', 800));
        $this->assertNotNull($generator->get_variant($this->create_image(600, 300, 'small2.jpg', 10), 1, '', 600));
    }

    /**
     * When the original changes, its new variant replaces the old one of the same key and width (and only that one).
     */
    public function test_get_variant_replaces_old_versions(): void {
        $this->resetAfterTest();
        $fs = get_file_storage();
        $generator = $this->get_generator();
        $old = $this->create_image(1000, 500, 'old.png', 10);
        $new = $this->create_image(1000, 500, 'new.png', 250);
        $contextid = $old->get_contextid();

        $generator->get_variant($old, 0, '', 480);
        $generator->get_variant($old, 0, '', 800);
        $generator->get_variant($old, 1, '', 480);
        $generator->get_variant($new, 0, '', 480);

        $files = $fs->get_area_files($contextid, 'block_slxdslider', 'testvariants', false, 'itemid, filepath, filename', false);
        $names = array_map(fn($file) => $file->get_itemid() . $file->get_filepath() . $file->get_filename(), array_values($files));
        $ext = responsive_image::get_extension();
        $this->assertSame([
            '0/480/' . $new->get_contenthash() . '.' . $ext,
            '0/800/' . $old->get_contenthash() . '.' . $ext,
            '1/480/' . $old->get_contenthash() . '.' . $ext,
        ], $names);

        $generator->delete_variants($contextid, 0);
        $this->assertCount(1, $fs->get_area_files($contextid, 'block_slxdslider', 'testvariants', false, 'id', false));
        $generator->delete_variants($contextid);
        $this->assertTrue($fs->is_area_empty($contextid, 'block_slxdslider', 'testvariants'));
    }

    /**
     * Transparent PNG images keep their transparency in WebP.
     */
    public function test_resize_keeps_transparency(): void {
        if (!responsive_image::supports_webp()) {
            $this->markTestSkipped('GD cannot write WebP.');
        }
        $this->resetAfterTest();
        $image = imagecreatetruecolor(1000, 500);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $source = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id, 'component' => 'block_slxdslider', 'filearea' => 'test',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'transparent.png'], ob_get_clean());

        $resized = imagecreatefromstring(responsive_image::resize($source, 480));

        $this->assertSame(480, imagesx($resized));
        $this->assertSame(240, imagesy($resized));
        $this->assertSame(127, imagecolorsforindex($resized, imagecolorat($resized, 10, 10))['alpha']);
    }
}
