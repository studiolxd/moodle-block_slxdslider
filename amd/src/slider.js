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
 * Accessible slider (WAI-ARIA carousel pattern), vanilla JS.
 *
 * - Automatic advance with a pause/resume button (WCAG 2.2.2), stopped while the pointer or the focus is
 *   inside the slider and never started when the user prefers reduced motion.
 * - Previous/next arrows, indicators, arrow keys, Home/End and swipe.
 * - Changes are announced (aria-live="polite") only on manual navigation.
 *
 * @module     block_slxdslider/slider
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SELECTORS = {
    slides: '[data-region="slides"]',
    slide: '[data-region="slide"]',
    pause: '[data-action="pause"]',
    previous: '[data-action="previous"]',
    next: '[data-action="next"]',
    dot: '[data-action="goto"]',
};

/** Minimum horizontal distance, in pixels, of a swipe. */
const SWIPE_THRESHOLD = 40;

/**
 * Media query of the reduced motion preference.
 *
 * @returns {MediaQueryList|null}
 */
const reducedMotionQuery = () => (window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null);

/**
 * One slider instance.
 */
class Slider {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Slider container.
     */
    constructor(root) {
        this.root = root;
        this.slides = Array.from(root.querySelectorAll(SELECTORS.slide));
        this.total = this.slides.length;
        this.current = 0;
        this.liveRegion = root.querySelector(SELECTORS.slides);
        this.pauseButton = root.querySelector(SELECTORS.pause);
        this.dots = Array.from(root.querySelectorAll(SELECTORS.dot));
        this.interval = parseInt(root.dataset.interval, 10) || 6000;
        this.configuredAutoplay = root.dataset.autoplay === '1' && this.total > 1;
        this.motionQuery = reducedMotionQuery();
        this.autoplay = this.configuredAutoplay && !(this.motionQuery && this.motionQuery.matches);
        this.userPaused = false;
        this.forcePlay = false;
        this.hovered = false;
        this.focused = false;
        this.timer = null;
        this.positions = [];

        this.registerEvents();
        this.updateAutoplayAvailability();
        this.render();
        root.classList.add('is-ready');
        this.schedule();
    }

    /**
     * Attach the event listeners.
     */
    registerEvents() {
        this.root.addEventListener('click', (e) => {
            const button = e.target.closest('[data-action]');
            if (!button || !this.root.contains(button)) {
                return;
            }
            switch (button.dataset.action) {
                case 'pause':
                    this.togglePause();
                    break;
                case 'previous':
                    this.goTo(this.current - 1, true);
                    break;
                case 'next':
                    this.goTo(this.current + 1, true);
                    break;
                case 'goto':
                    this.goTo(parseInt(button.dataset.index, 10), true);
                    break;
            }
        });

        this.root.addEventListener('keydown', (e) => this.handleKey(e));

        this.root.addEventListener('mouseenter', () => {
            this.hovered = true;
            this.schedule();
        });
        this.root.addEventListener('mouseleave', () => {
            this.hovered = false;
            this.schedule();
        });
        this.root.addEventListener('focusin', () => {
            this.focused = true;
            this.schedule();
        });
        this.root.addEventListener('focusout', (e) => {
            if (!e.relatedTarget || !this.root.contains(e.relatedTarget)) {
                this.focused = false;
                this.forcePlay = false;
                this.schedule();
            }
        });

        // Swipe on touch screens.
        let startX = null;
        let startY = null;
        this.root.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
        }, {passive: true});
        this.root.addEventListener('touchend', (e) => {
            if (startX === null) {
                return;
            }
            const dx = e.changedTouches[0].clientX - startX;
            const dy = e.changedTouches[0].clientY - startY;
            startX = null;
            if (Math.abs(dx) > SWIPE_THRESHOLD && Math.abs(dx) > Math.abs(dy)) {
                this.goTo(this.current + (dx < 0 ? 1 : -1), true);
            }
        }, {passive: true});

        if (this.motionQuery) {
            const onChange = () => {
                this.autoplay = this.configuredAutoplay && !this.motionQuery.matches;
                this.updateAutoplayAvailability();
                this.schedule();
            };
            if (this.motionQuery.addEventListener) {
                this.motionQuery.addEventListener('change', onChange);
            } else if (this.motionQuery.addListener) {
                this.motionQuery.addListener(onChange);
            }
        }
    }

    /**
     * Keyboard navigation: arrows, Home and End when the focus is on a control or a slide.
     *
     * @param {KeyboardEvent} e Event.
     */
    handleKey(e) {
        if (e.altKey || e.ctrlKey || e.metaKey || e.target.closest('input, textarea, select, [contenteditable]')) {
            return;
        }
        let index = null;
        switch (e.key) {
            case 'ArrowLeft':
                index = this.current - 1;
                break;
            case 'ArrowRight':
                index = this.current + 1;
                break;
            case 'Home':
                index = 0;
                break;
            case 'End':
                index = this.total - 1;
                break;
            default:
                return;
        }
        e.preventDefault();
        this.goTo(index, true);
        // Keep the focus on the indicators when navigating from them.
        if (e.target.matches(SELECTORS.dot) && this.dots[this.current]) {
            this.dots[this.current].focus();
        }
    }

    /**
     * Show or hide the pause button depending on whether automatic advance is possible.
     */
    updateAutoplayAvailability() {
        if (this.pauseButton) {
            this.pauseButton.hidden = !this.autoplay;
        }
        this.updatePauseButton();
        this.liveRegion.setAttribute('aria-live', this.isRotating() ? 'off' : 'polite');
    }

    /**
     * Whether the slides are advancing on their own right now.
     *
     * @returns {boolean}
     */
    isRotating() {
        return this.autoplay && !this.userPaused && (this.forcePlay || (!this.hovered && !this.focused));
    }

    /**
     * Toggle the pause button.
     */
    togglePause() {
        this.userPaused = !this.userPaused;
        // An explicit "play" keeps rotating even with the focus or the pointer inside the slider.
        this.forcePlay = !this.userPaused;
        this.updatePauseButton();
        this.schedule();
    }

    /**
     * Update the label and the state of the pause button.
     */
    updatePauseButton() {
        if (!this.pauseButton) {
            return;
        }
        const label = this.userPaused ? this.pauseButton.dataset.labelPlay : this.pauseButton.dataset.labelPause;
        this.pauseButton.setAttribute('aria-label', label);
        this.pauseButton.classList.toggle('is-paused', this.userPaused);
    }

    /**
     * (Re)start or stop the timer of the automatic advance.
     */
    schedule() {
        window.clearTimeout(this.timer);
        this.timer = null;
        const rotating = this.isRotating();
        this.liveRegion.setAttribute('aria-live', rotating ? 'off' : 'polite');
        if (rotating) {
            this.timer = window.setTimeout(() => {
                this.goTo(this.current + 1, false);
                this.schedule();
            }, this.interval);
        }
    }

    /**
     * Go to a slide.
     *
     * @param {number} index Slide index (wraps around).
     * @param {boolean} manual Whether the user asked for it (the change is then announced).
     */
    goTo(index, manual) {
        this.current = ((index % this.total) + this.total) % this.total;
        this.liveRegion.setAttribute('aria-live', manual ? 'polite' : 'off');
        this.render();
        if (manual) {
            this.schedule();
        }
    }

    /**
     * Place every slide relative to the current one and update states.
     */
    render() {
        this.slides.forEach((slide, i) => {
            let offset = i - this.current;
            if (offset > this.total / 2) {
                offset -= this.total;
            } else if (offset < -this.total / 2) {
                offset += this.total;
            }
            const previous = this.positions[i];
            // Slides that jump to the other side move without transition, so they do not cross the view.
            const jump = previous !== undefined && Math.abs(previous - offset) > 1;
            slide.classList.toggle('no-transition', jump);
            slide.style.setProperty('--slxdslider-pos', offset);
            this.positions[i] = offset;

            const active = offset === 0;
            slide.classList.toggle('is-active', active);
            slide.classList.toggle('is-neighbour', Math.abs(offset) === 1);
            if (active) {
                slide.removeAttribute('aria-hidden');
                slide.inert = false;
                slide.removeAttribute('inert');
                const image = slide.querySelector('img[loading="lazy"]');
                if (image) {
                    image.removeAttribute('loading');
                }
            } else {
                slide.setAttribute('aria-hidden', 'true');
                slide.inert = true;
            }
            if (jump) {
                // Force a reflow so that the transition is restored for the next move.
                slide.getBoundingClientRect();
                slide.classList.remove('no-transition');
            }
        });

        this.dots.forEach((dot, i) => {
            if (i === this.current) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });
    }
}

/**
 * Initialise a slider.
 *
 * @param {string} id Id of the slider container.
 */
export const init = (id) => {
    const root = document.getElementById(id);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = '1';
    new Slider(root);
};
