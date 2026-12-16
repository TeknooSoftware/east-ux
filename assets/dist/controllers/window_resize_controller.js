import { Controller } from '@hotwired/stimulus';

// The smallest size given to a window, unless the `min-width` of its CSS is larger
const MIN_WIDTH = 240;
const MIN_HEIGHT = 120;

// The properties of the `style` of the window written by the resize button, set back by its next click
const BUTTON_PROPERTIES = [
    'position', 'z-index', 'margin', 'transform', 'left', 'top', 'width', 'max-width', 'height', 'max-height',
];

const clamp = (value, min, max) => Math.max(min, Math.min(value, max));

// Set on the element of the handles, inside the window: a window whose template writes its own list of controllers on
// its root element has it too. The size is only written in the `style` of the window, as the position of
// `window-drag`: the Live windows keep it across their renders
export default class extends Controller {
    connect() {
        this.resizing = null;
        this.previousStyle = null;

        this.window = this.element.closest('.window');
        this.boundToggle = this.toggle.bind(this);
        this.window.addEventListener('click', this.boundToggle);
    }

    disconnect() {
        this.window.removeEventListener('click', this.boundToggle);
    }

    // On a handle: `data-window-resize-edges` names the edges it moves (n, e, s, w). The default action is not
    // prevented, the browser would not send the `mousedown` which brings the window to the front (`window-drag`)
    start(event) {
        const edges = event.target.dataset.windowResizeEdges;
        if (!edges || 0 !== event.button || this.resizing) {
            return;
        }

        // The handle receives all the moves of the pointer, also over an iframe or out of the page
        event.target.setPointerCapture(event.pointerId);

        const rect = this.window.getBoundingClientRect();
        this.resizing = {
            edges: edges,
            x: event.clientX,
            y: event.clientY,
            left: Math.round(rect.left),
            top: Math.round(rect.top),
            right: Math.round(rect.right),
            bottom: Math.round(rect.bottom),
            minWidth: Math.max(MIN_WIDTH, parseFloat(getComputedStyle(this.window).minWidth) || 0),
            minTop: this.readMinTop(),
            fixed: this.isFixed(),
        };
    }

    resize(event) {
        if (!this.resizing) {
            return;
        }

        const { edges, minWidth, minTop, fixed } = this.resizing;
        const moveX = event.clientX - this.resizing.x;
        const moveY = event.clientY - this.resizing.y;
        let { left, top, right, bottom } = this.resizing;

        // The edges stay in the viewport, the top one under the menu bar: `window-drag` has nothing to correct
        if (edges.includes('w')) {
            left = clamp(left + moveX, 0, right - minWidth);
        }
        if (edges.includes('e')) {
            right = clamp(right + moveX, left + minWidth, document.documentElement.clientWidth);
        }
        if (edges.includes('n')) {
            top = clamp(top + moveY, minTop, bottom - MIN_HEIGHT);
        }
        if (edges.includes('s')) {
            bottom = clamp(bottom + moveY, top + MIN_HEIGHT, document.documentElement.clientHeight);
        }

        // A floating window is centred, or set from any edge, by its CSS: its position becomes absolute, as on a drag
        if (fixed) {
            this.write('left', left + 'px');
            this.write('top', top + 'px');
            this.write('transform', 'none');
        }

        // Only the sizes which change: the height of a window made wider still follows its content
        if (edges.includes('w') || edges.includes('e')) {
            this.write('width', (right - left) + 'px');
            this.write('max-width', '100%');
        }
        if (edges.includes('n') || edges.includes('s')) {
            this.write('height', (bottom - top) + 'px');
            this.write('max-height', '100%');
        }
    }

    stop() {
        this.resizing = null;
    }

    // Click on the resize button of the title bar: the window takes all the space under the menu bar, then takes back
    // its previous size and position
    toggle(event) {
        const button = event.target.closest('.title-bar button.resize');
        if (!button || button.closest('.window') !== this.window) {
            return;
        }

        if (this.previousStyle) {
            this.restore();

            return;
        }

        this.maximize();
    }

    maximize() {
        this.previousStyle = BUTTON_PROPERTIES.map((name) => [name, this.window.style.getPropertyValue(name)]);

        // A window in the flow of the page goes over it, under the floating windows
        if (!this.isFixed()) {
            this.write('position', 'fixed');
            this.write('z-index', '1000');
            this.write('margin', '0');
        }

        const top = this.readMinTop();
        this.write('transform', 'none');
        this.write('left', '0px');
        this.write('top', top + 'px');
        this.write('width', '100%');
        this.write('max-width', '100%');
        this.write('height', `calc(100% - ${top}px)`);
        this.write('max-height', '100%');

        // No handle while the window takes all the space
        this.element.hidden = true;
    }

    restore() {
        this.previousStyle.forEach(([name, value]) => this.write(name, value));
        this.previousStyle = null;
        this.element.hidden = false;
    }

    // Important, over the sizing classes of Bootstrap (`h-100`). An empty value removes the property
    write(name, value) {
        this.window.style.setProperty(name, value, 'important');
    }

    isFixed() {
        return 'fixed' === getComputedStyle(this.window).position;
    }

    // The title bar never goes under the fixed menu bar of the page
    readMinTop() {
        const menuBar = document.querySelector('.navbar.fixed-top');
        if (!menuBar) {
            return 0;
        }

        return Math.ceil(menuBar.getBoundingClientRect().bottom);
    }
}
