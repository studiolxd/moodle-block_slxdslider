# block_slxdslider — Accessible slider

Español: [README.es.md](README.es.md)

Moodle block (4.5 to 5.3, alpha version 0.3.0) by Studio LXD that shows a slider (carousel) of slides with an
**image, title, description and link**, all optional. It is generic: it contains no data from any organisation; colours
and look come from the theme, through CSS custom properties or by overriding the templates.

## What it does

- **Multi-instance block**: several sliders can be placed on the same page.
- **1 to n slides** per block, each with an image (one per slide, in the block's `slides` file area), alternative text,
  title, description and link. In the block settings, slides are **added** ("Add another slide"), **removed** ("Remove
  this slide") and **reordered** ("Position" field: they are sorted by that number on saving). Empty slides are
  discarded on saving.
- **Options of each instance**:
  - **Advance automatically** yes/no and **Seconds per slide** (default: yes, 6 s; between 3 and 30).
  - **Display mode**: *Simple* (one slide across the whole width) or *With neighbouring slides* (the current slide in
    the centre, with the previous and next ones peeking at the sides, dimmed).
  - **Show caption**: title and description in a bar over the bottom of the image. Slides without an image always show
    their text over the accent colour. If the caption is hidden, the text remains available to screen readers.
  - **Size**: aspect ratio 16:9 (default), 21:9, 3:1, 4:3 or 1:1, or a fixed height in pixels.
  - **Maximum height (pixels)** (only with an aspect ratio): a cap in pixels so the slider does not get too tall on wide
    screens; 0 (default) means no limit.
  - Optional **Block title**; if empty, the block is shown without a header.
- **Controls**: previous/next arrows, dots (indicators) and a pause/play button, visible only when slides advance
  automatically. With a single slide no controls are shown.
- **Where it can be added**: the site home page (`site-index`) and courses (`course-view-*`). It takes the full width
  of the region it is placed in (on the site home page, the theme may offer a region spanning the full window width).
- **It cannot be added to the Dashboard**: there, any user could upload images to a block in their user context, and
  those images would become personal data; this way the plugin stores no personal data and its privacy provider is
  `null_provider`. That is why there is no `block/slxdslider:myaddinstance` capability.

## Responsive images (performance)

- Each image is served with **downscaled variants** 480, 800, 1200 and 1600 px wide (never wider than the original: if
  it is less than 1600 px wide, the last variant is the original's own width), in **WebP** if PHP's GD extension supports
  it (`imagewebp`) and Moodle knows the WebP type (from 5.0), otherwise in JPEG; quality 80. No external dependencies.
- They are generated **the first time they are requested** and stored in the file storage, in the `slidevariants` area
  of the block context: `itemid` = slide number, path `/{width}/` and name `{contenthash of the original}.webp` (or
  `.jpg` when served as JPEG). Later requests are served from there (they are not regenerated). They are served through
  the block's `pluginfile` with the same access rules as the original images and a one-year browser cache
  (`immutable`): the URL contains the hash of the original.
- **Invalidation**: changing a slide's image changes its hash, and so its URL; the new variant replaces the old one of
  the same width when it is generated. Saving the settings deletes the variants of slides that no longer exist, and
  deleting the block deletes all of them. Variants are not included in backups (they are regenerated).
- The templates include `srcset`, `sizes` (100vw in Simple mode; 86vw/76vw with neighbouring slides; with a fixed
  height, at least the width that covers that height), the original's `width`/`height` to reserve the space,
  `fetchpriority="high"` on the first slide (no lazy loading) and `loading="lazy"` + `decoding="async"` on the others.
  The alternative text does not change. Images that cannot be downscaled (SVG, GIF, over 40 megapixels) are served as
  they are.
- The `block_slxdslider\local\responsive_image` class is generic (component and variants area in the constructor) and
  can be reused for other images of the block.

## Accessibility (WCAG 2.1 AA)

It follows the [WAI-ARIA carousel pattern](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/):

- **Pause (2.2.2)**: a button to stop and resume automatic advance ("Stop automatic slide show" / "Start automatic
  slide show"). In addition, automatic advance stops while the pointer or the keyboard focus is inside the slider
  (unless the visitor has explicitly pressed the button to resume it).
- **`prefers-reduced-motion`**: if the system asks for reduced motion, there is no automatic advance (and no pause
  button) and no transitions.
- **Full keyboard support**: all controls are native buttons (Tab, Enter, Space); with focus on the slider, ←/→
  change slide and Home/End go to the first and last slide; from the dots, focus follows the active dot. Visible focus
  with a double ring (light and dark) on any background.
- **Semantics**: a `<section aria-roledescription="carousel">` region with an accessible name (the block title or
  "Slider"); each slide is a `role="group"` with `aria-roledescription="slide"` and the label "X of N"; slides that
  are not visible have `aria-hidden` and `inert` (their links cannot be tabbed to); the active dot has
  `aria-current="true"`.
- **Announcements**: the slides container is `aria-live="polite"` only during manual navigation, and `off` while
  automatic advance is running.
- **Alternative text required** when there is an image, unless it is marked as **decorative** ("Decorative image (no
  alternative text needed)", `alt=""`). A link requires a title, a description or an image with alternative text, so
  that it has an accessible name.
- **Caption contrast**: solid or semi-transparent dark background (by default `rgba(0, 0, 0, 0.78)` with white text,
  > 7:1 even over a white image). The controls have their own background to stand out over the image.

## Overridable templates

All output is in Mustache templates (output class `\block_slxdslider\output\slider`, *renderable* and
*named_templatable*), which the theme can override in `theme/<theme>/templates/block_slxdslider/`:

| Template | Content |
|---|---|
| `block_slxdslider/slider` | Container (slider region), stage and initialisation of the AMD module. |
| `block_slxdslider/slide` | One slide (image, caption, link). |
| `block_slxdslider/controls` | Pause/play button and arrows. |
| `block_slxdslider/indicators` | Dots (one button per slide). |
| `block_slxdslider/empty` | Notice for editors when the block has no slides yet. |

When overriding them, keep the `data-region` and `data-action` attributes, which are used by the
`block_slxdslider/slider` module (dependency-free JavaScript).

## CSS custom properties

They can be set on `:root`, on the block (`.block_slxdslider`) or on the slider (`.slxdslider`):

| Property | Default | Use |
|---|---|---|
| `--slxdslider-accent` | `#0f6cbf` | Active dot and background of slides without an image. |
| `--slxdslider-caption-bg` | `rgba(0, 0, 0, 0.78)` | Caption background (keep the contrast with the text). |
| `--slxdslider-caption-color` | `#fff` | Caption text. |
| `--slxdslider-control-bg` | `rgba(0, 0, 0, 0.6)` | Background of the arrows and the pause button. |
| `--slxdslider-control-bg-hover` | `rgba(0, 0, 0, 0.8)` | Background of the controls on hover. |
| `--slxdslider-control-color` | `#fff` | Icon of the arrows and the pause button. |
| `--slxdslider-dot-color` | `#6a737b` | Inactive dots. |
| `--slxdslider-focus-color` | `#fff` | Inner focus ring. |
| `--slxdslider-focus-shadow` | `#000` | Outer focus ring. |
| `--slxdslider-peek-width` | `76%` | Width of the central slide with neighbouring slides (`--slxdslider-peek-width-small`, 86%, on mobile). |
| `--slxdslider-gap` | `0px` | Gap between slides. |
| `--slxdslider-neighbour-opacity` | `0.5` | Opacity of the neighbouring slides. |
| `--slxdslider-duration` | `0.5s` | Transition duration. |
| `--slxdslider-radius` | `0` | Corner radius of the slides. |

The size is set by each instance with `--slxdslider-ratio` (e.g. `16 / 9`) or `--slxdslider-height`. With an aspect
ratio, the instance's "Maximum height (pixels)" option (0 = no limit, default) adds `--slxdslider-max-height`: the
slider keeps the aspect ratio while it is narrow and stops growing in height when it reaches that value (the images are
cropped with `object-fit: cover`).

## Capabilities

- `block/slxdslider:addinstance` ("Add a new Slider block"): *manager* and *editingteacher* archetypes (cloned from
  `moodle/site:manageblocks`). On the site home page it is added by administrators and managers; in courses, by
  teachers with editing rights.

## Backup and privacy

- The settings travel in `configdata` and the images in the `slides` area, which is included in backups and restores
  (and when the block is duplicated). The responsive variants (`slidevariants`) are not copied: they are regenerated.
- Privacy: `null_provider`; the block only stores settings and images uploaded by editors.

## Requirements and installation

- Moodle 4.5 to 5.3 (`requires = 2024100700`, `supported = [405, 503]`). No dependencies.
- Copy the folder to `blocks/slxdslider` (on Moodle 5.1 or later, `public/blocks/slxdslider`) and run
  `admin/cli/upgrade.php`.

## Development

- JavaScript in `amd/src/slider.js`; build with `grunt amd --root=public/blocks/slxdslider`.
- Tests: PHPUnit (`tests/slider_test.php`, `tests/local/responsive_image_test.php`, `tests/privacy/provider_test.php`)
  and Behat (`tests/behat/slider.feature`).

## Licence

GNU GPL v3 or later. © 2026 Studio LXD.
