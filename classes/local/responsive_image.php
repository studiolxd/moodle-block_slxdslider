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

use moodle_url;
use stored_file;
use stored_file_creation_exception;

/**
 * Responsive variants of a stored image: copies reduced to several widths, generated on demand and cached.
 *
 * The variants live in a file area of the plugin, in the context of the original image:
 * itemid = a key chosen by the caller (e.g. the slide index), filepath = /{subdir/}{width}/ and
 * filename = {contenthash of the original}.{webp|jpg}. The URL of a variant is its pluginfile URL, so it
 * changes when the original changes (its content hash) and can be cached by browsers for a long time. When a
 * variant is created, the older variants of the same key and width (other content hashes) are deleted.
 *
 * The variants are WebP when GD supports it, JPEG otherwise. They are never wider than the original.
 *
 * @package    block_slxdslider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class responsive_image {
    /** @var int[] Widths of the variants, in pixels. */
    const WIDTHS = [480, 800, 1200, 1600];

    /** @var int Width of the variant used as "src" (for browsers without srcset). */
    const DEFAULT_WIDTH = 800;

    /** @var int Quality of the WebP and JPEG variants (0-100). */
    const QUALITY = 80;

    /** @var int Largest original that is resized, in pixels (bigger ones would need too much memory). */
    const MAX_PIXELS = 40000000;

    /** @var int Browser cache lifetime of the variants, in seconds (their URLs change with the original). */
    const LIFETIME = YEARSECS;

    /** @var string[] Mime types of the originals that can be resized. */
    const MIMETYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Constructor.
     *
     * @param string $component Component of the variants file area (the plugin).
     * @param string $filearea File area of the variants.
     */
    public function __construct(
        /** @var string Component of the variants file area. */
        protected string $component,
        /** @var string File area of the variants. */
        protected string $filearea,
    ) {
    }

    /**
     * Whether WebP variants can be made and served: GD must write WebP and Moodle must know its MIME type.
     *
     * Moodle 4.5 has no WebP file type (added in 5.0): there, a WebP variant would be served as document/unknown.
     *
     * @return bool
     */
    public static function supports_webp(): bool {
        return function_exists('imagewebp') && function_exists('gd_info') && !empty(gd_info()['WebP Support'])
            && mimeinfo('type', 'variant.webp') === 'image/webp';
    }

    /**
     * Extension of the variants: webp, or jpg when GD cannot write WebP.
     *
     * @return string
     */
    public static function get_extension(): string {
        return self::supports_webp() ? 'webp' : 'jpg';
    }

    /**
     * Widths of the variants of an image: those of WIDTHS narrower than the original, plus the original width
     * when it is not wider than the largest of WIDTHS (images are never enlarged).
     *
     * @param int $sourcewidth Width of the original.
     * @return int[] Ascending widths.
     */
    public static function get_widths(int $sourcewidth): array {
        if ($sourcewidth <= 0) {
            return [];
        }
        $widths = array_values(array_filter(self::WIDTHS, fn($width) => $width < $sourcewidth));
        if ($sourcewidth <= max(self::WIDTHS)) {
            $widths[] = $sourcewidth;
        }
        return $widths;
    }

    /**
     * Size of an original that can be resized.
     *
     * @param stored_file $source The original.
     * @return array|null ['width' => int, 'height' => int], or null if it cannot be resized (SVG, GIF, too big...).
     */
    public static function get_source_size(stored_file $source): ?array {
        if (!in_array($source->get_mimetype(), self::MIMETYPES, true) || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $info = $source->get_imageinfo();
        if (empty($info['width']) || empty($info['height']) || $info['mimetype'] !== $source->get_mimetype()) {
            return null;
        }
        if ($info['width'] * $info['height'] > self::MAX_PIXELS) {
            return null;
        }
        // The EXIF orientations 5 to 8 turn the photo 90 degrees: the variants are rotated.
        if ($source->get_mimetype() === 'image/jpeg' && self::get_exif_orientation($source) >= 5) {
            return ['width' => (int) $info['height'], 'height' => (int) $info['width']];
        }
        return ['width' => (int) $info['width'], 'height' => (int) $info['height']];
    }

    /**
     * EXIF orientation of a JPEG photo (1 when it has none or it cannot be read).
     *
     * @param stored_file $source The original.
     * @return int From 1 to 8.
     */
    public static function get_exif_orientation(stored_file $source): int {
        static $orientations = [];
        $hash = $source->get_contenthash();
        if (!isset($orientations[$hash])) {
            $orientation = 1;
            if (function_exists('exif_read_data')) {
                $handle = $source->get_content_file_handle();
                $exif = $handle ? @exif_read_data($handle) : false;
                if ($handle) {
                    fclose($handle);
                }
                $orientation = (int) ($exif['Orientation'] ?? 1);
            }
            $orientations[$hash] = ($orientation >= 1 && $orientation <= 8) ? $orientation : 1;
        }
        return $orientations[$hash];
    }

    /**
     * File path of the variants of a width.
     *
     * @param string $subdir Optional subdirectory of the key ('' for none; several levels separated by "/").
     * @param int $width Width.
     * @return string
     */
    public static function get_filepath(string $subdir, int $width): string {
        $subdir = trim($subdir, '/');
        return '/' . ($subdir !== '' ? $subdir . '/' : '') . $width . '/';
    }

    /**
     * File record of a variant.
     *
     * @param stored_file $source The original.
     * @param int $itemid Key of the original chosen by the caller.
     * @param string $subdir Optional subdirectory of the key.
     * @param int $width Width.
     * @return array
     */
    public function get_file_record(stored_file $source, int $itemid, string $subdir, int $width): array {
        return [
            'contextid' => $source->get_contextid(),
            'component' => $this->component,
            'filearea' => $this->filearea,
            'itemid' => $itemid,
            'filepath' => self::get_filepath($subdir, $width),
            'filename' => $source->get_contenthash() . '.' . self::get_extension(),
        ];
    }

    /**
     * URL of a variant (it is generated when requested, if it does not exist yet).
     *
     * @param stored_file $source The original.
     * @param int $itemid Key of the original.
     * @param string $subdir Optional subdirectory of the key.
     * @param int $width Width.
     * @return moodle_url
     */
    public function get_url(stored_file $source, int $itemid, string $subdir, int $width): moodle_url {
        $record = $this->get_file_record($source, $itemid, $subdir, $width);
        return moodle_url::make_pluginfile_url(
            $record['contextid'],
            $record['component'],
            $record['filearea'],
            $record['itemid'],
            $record['filepath'],
            $record['filename']
        );
    }

    /**
     * Data of the responsive image of an original, for the templates.
     *
     * @param stored_file $source The original.
     * @param int $itemid Key of the original.
     * @param string $subdir Optional subdirectory of the key.
     * @return array|null ['src', 'srcset', 'width', 'height'], or null if the original cannot be resized
     *     (use its own URL then).
     */
    public function get_image_data(stored_file $source, int $itemid = 0, string $subdir = ''): ?array {
        $size = self::get_source_size($source);
        if ($size === null) {
            return null;
        }
        $widths = self::get_widths($size['width']);
        $candidates = [];
        foreach ($widths as $width) {
            $candidates[] = $this->get_url($source, $itemid, $subdir, $width)->out(false) . ' ' . $width . 'w';
        }
        $smaller = array_filter($widths, fn($width) => $width <= self::DEFAULT_WIDTH);
        $srcwidth = $smaller ? max($smaller) : min($widths);
        return [
            'src' => $this->get_url($source, $itemid, $subdir, $srcwidth)->out(false),
            'srcset' => implode(', ', $candidates),
            'width' => $size['width'],
            'height' => $size['height'],
        ];
    }

    /**
     * Parses the path of a variant request (the pluginfile arguments after the file area).
     *
     * @param array $args Arguments: itemid, subdirectories (if any), width and file name.
     * @return array|null ['itemid' => int, 'subdir' => string, 'width' => int, 'contenthash' => string,
     *     'extension' => string], or null if the path is not the one of a variant.
     */
    public static function parse_request(array $args): ?array {
        if (count($args) < 3) {
            return null;
        }
        $itemid = array_shift($args);
        $filename = array_pop($args);
        $width = array_pop($args);
        if (!ctype_digit((string) $itemid) || !ctype_digit((string) $width)) {
            return null;
        }
        if (!preg_match('/^([0-9a-f]{40})\.(webp|jpg)$/', (string) $filename, $matches)) {
            return null;
        }
        return [
            'itemid' => (int) $itemid,
            'subdir' => implode('/', $args),
            'width' => (int) $width,
            'contenthash' => $matches[1],
            'extension' => $matches[2],
        ];
    }

    /**
     * Returns a variant, generating and storing it if it does not exist yet.
     *
     * @param stored_file $source The original.
     * @param int $itemid Key of the original.
     * @param string $subdir Optional subdirectory of the key.
     * @param int $width Width (one of get_widths()).
     * @return stored_file|null The variant, or null if the original cannot be resized to that width.
     */
    public function get_variant(stored_file $source, int $itemid, string $subdir, int $width): ?stored_file {
        $size = self::get_source_size($source);
        if ($size === null || !in_array($width, self::get_widths($size['width']), true)) {
            return null;
        }
        $fs = get_file_storage();
        $record = $this->get_file_record($source, $itemid, $subdir, $width);
        $variant = $fs->get_file(...array_values($record));
        if ($variant) {
            return $variant;
        }

        $content = self::resize($source, $width);
        if ($content === null) {
            return null;
        }
        // Older variants of the same key and width belong to a previous version of the original.
        [$contextid, $component, $filearea, $itemid, $filepath] = [$record['contextid'], $record['component'],
            $record['filearea'], $record['itemid'], $record['filepath']];
        $olds = $fs->get_directory_files($contextid, $component, $filearea, $itemid, $filepath, false, false);
        foreach ($olds as $old) {
            $old->delete();
        }
        try {
            return $fs->create_file_from_string($record, $content);
        } catch (stored_file_creation_exception $e) {
            // Another request has just created it.
            return $fs->get_file(...array_values($record)) ?: null;
        }
    }

    /**
     * Sends a requested variant of an original, with a long browser cache. Does nothing if the request does not
     * match the current version of the original (the caller then reports "not found").
     *
     * @param stored_file $source The original.
     * @param array $request Parsed request (see parse_request()).
     * @param array $options Options of send_stored_file() (e.g. cacheability).
     */
    public function send(stored_file $source, array $request, array $options = []): void {
        if ($request['contenthash'] !== $source->get_contenthash() || $request['extension'] !== self::get_extension()) {
            return;
        }
        $variant = $this->get_variant($source, $request['itemid'], $request['subdir'], $request['width']);
        if (!$variant) {
            return;
        }
        \core\session\manager::write_close();
        send_stored_file($variant, self::LIFETIME, 0, false, ['immutable' => true] + $options);
    }

    /**
     * Deletes the variants of a context (all of them, or those of a key).
     *
     * @param int $contextid Context id.
     * @param int|false $itemid Key, or false for all.
     */
    public function delete_variants(int $contextid, $itemid = false): void {
        get_file_storage()->delete_area_files($contextid, $this->component, $this->filearea, $itemid);
    }

    /**
     * Resizes an original to a width, with GD.
     *
     * The EXIF orientation of JPEG photos is applied (the variants have no EXIF data). Transparent PNG and WebP
     * originals keep their transparency in WebP; in JPEG they get a white background.
     *
     * @param stored_file $source The original.
     * @param int $width Width (not wider than the original).
     * @return string|null Content of the variant, or null if GD cannot read the original.
     */
    public static function resize(stored_file $source, int $width): ?string {
        raise_memory_limit(MEMORY_EXTRA);
        \core_php_time_limit::raise(60);

        $image = @imagecreatefromstring($source->get_content());
        if (!$image) {
            return null;
        }
        if ($source->get_mimetype() === 'image/jpeg') {
            $image = self::apply_exif_orientation($image, $source);
        }

        $sourcewidth = imagesx($image);
        $sourceheight = imagesy($image);
        $width = min($width, $sourcewidth);
        $height = max(1, (int) round($sourceheight * $width / $sourcewidth));

        $webp = self::supports_webp();
        $resized = imagecreatetruecolor($width, $height);
        if ($webp) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        } else {
            imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
        }
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $width, $height, $sourcewidth, $sourceheight);
        unset($image);

        ob_start();
        $written = $webp ? imagewebp($resized, null, self::QUALITY) : imagejpeg($resized, null, self::QUALITY);
        $content = ob_get_clean();
        return ($written && $content !== '' && $content !== false) ? $content : null;
    }

    /**
     * Rotates and flips a JPEG image as its EXIF orientation says.
     *
     * @param \GdImage $image The image.
     * @param stored_file $source The original (for its EXIF data).
     * @return \GdImage
     */
    protected static function apply_exif_orientation(\GdImage $image, stored_file $source): \GdImage {
        $orientation = self::get_exif_orientation($source);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        $angles = [3 => 180, 4 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90];
        if (isset($angles[$orientation])) {
            $rotated = imagerotate($image, $angles[$orientation], 0);
            if ($rotated) {
                $image = $rotated;
            }
        }
        return $image;
    }
}
