import { Controller } from '@hotwired/stimulus';

/*
 * Theme controller, set on <html> by `east_ux_theme_attributes()`: switches the style (legacy, modern), the mode
 * (light, dark, auto) and the palette (neutral, normandie) of the System.css x Bootstrap theme without reloading the
 * page, with the rules of East UX's `ThemeService`:
 * - the class `system-modern` on <html> for the modern style,
 * - the class `system-normandie` on <html> for the Normandie palette,
 * - `data-bs-theme="dark"` for the dark mode, and for the auto mode when the browser prefers a dark color scheme,
 *   `data-bs-theme="light"` for the light modern theme, no attribute for the light legacy theme.
 *
 * The choice is kept in the localStorage with the `browser` storage, and sent as JSON to the `url` value when it is
 * set (the endpoint of East UX with the `session` storage, or an endpoint of the application). The event
 * `theme:changed` is dispatched on <html> after each change, with the style, the mode and the palette in its detail.
 *
 * The `option` targets are the buttons of the switchers, with the `style`, `mode` or `palette` param of their `select`
 * action: they get the class `active` and `aria-pressed="true"` when their value is the current one. The `menuOption`
 * targets are the entries of a menu (`role="menuitemradio"`, added to the menu bar by `ThemeMenuGenerator`): they get
 * `aria-checked="true"`, drawn as a check mark by `east-ux.css`. The `switch` targets are checkboxes used as on/off
 * switches, with the param of the value which puts them on, bound to `toggleStyle`, `toggleMode` or `togglePalette`:
 * they are checked when this value is applied, for `dark` the current appearance, also in the auto mode.
 */
const STYLES = ['legacy', 'modern'];
const MODES = ['light', 'dark', 'auto'];
const PALETTES = ['neutral', 'normandie'];

export default class extends Controller {
    static targets = ['option', 'menuOption', 'switch'];

    static values = {
        style: { type: String, default: 'legacy' },
        mode: { type: String, default: 'auto' },
        palette: { type: String, default: 'neutral' },
        storage: { type: String, default: 'session' },
        storageKey: { type: String, default: 'east-ux-theme' },
        url: String,
        modernClass: { type: String, default: 'system-modern' },
        normandieClass: { type: String, default: 'system-normandie' },
        switchingClass: { type: String, default: 'east-ux-theme-switching' },
    };

    connect() {
        this.media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
        this.boundMediaChanged = this.mediaChanged.bind(this);
        this.media?.addEventListener('change', this.boundMediaChanged);

        if (this.isBrowserStorage()) {
            this.readStorage();
            this.boundStorageChanged = this.storageChanged.bind(this);
            window.addEventListener('storage', this.boundStorageChanged);
        }

        this.apply(false);
    }

    disconnect() {
        this.media?.removeEventListener('change', this.boundMediaChanged);

        if (this.boundStorageChanged) {
            window.removeEventListener('storage', this.boundStorageChanged);
            this.boundStorageChanged = null;
        }
    }

    // Options rendered after the connection (a dropdown or a Live Component re-rendered) are updated too
    optionTargetConnected(option) {
        this.updateOption(option);
    }

    menuOptionTargetConnected(option) {
        this.updateMenuOption(option);
    }

    switchTargetConnected(input) {
        this.updateSwitch(input);
    }

    select(event) {
        const { style, mode, palette } = event.params;

        let chosenPalette = this.paletteValue;
        if (PALETTES.includes(palette)) {
            chosenPalette = palette;
        }

        this.change(
            STYLES.includes(style) ? style : this.styleValue,
            MODES.includes(mode) ? mode : this.modeValue,
            chosenPalette,
        );
    }

    toggleStyle() {
        this.change('modern' === this.styleValue ? 'legacy' : 'modern', this.modeValue);
    }

    // From the auto mode, switches to the opposite of the current appearance
    toggleMode() {
        this.change(this.styleValue, this.isDark() ? 'light' : 'dark');
    }

    togglePalette() {
        let palette = 'normandie';
        if ('normandie' === this.paletteValue) {
            palette = 'neutral';
        }

        this.change(this.styleValue, this.modeValue, palette);
    }

    change(style, mode, palette = this.paletteValue) {
        if (style === this.styleValue && mode === this.modeValue && palette === this.paletteValue) {
            return;
        }

        this.styleValue = style;
        this.modeValue = mode;
        this.paletteValue = palette;

        this.apply(true);
        this.persist();
        this.dispatch('changed', { detail: { style, mode, palette } });
    }

    isBrowserStorage() {
        return 'browser' === this.storageValue;
    }

    isDark() {
        return 'dark' === this.modeValue || ('auto' === this.modeValue && !!this.media?.matches);
    }

    apply(switching) {
        const root = this.element;

        // No color fade while the theme changes (rule of `east-ux.css`)
        if (switching) {
            root.classList.add(this.switchingClassValue);
        }

        root.classList.toggle(this.modernClassValue, 'modern' === this.styleValue);
        root.classList.toggle(this.normandieClassValue, 'normandie' === this.paletteValue);
        if (this.isDark()) {
            root.setAttribute('data-bs-theme', 'dark');
        } else if ('modern' === this.styleValue) {
            root.setAttribute('data-bs-theme', 'light');
        } else {
            root.removeAttribute('data-bs-theme');
        }

        this.optionTargets.forEach((option) => this.updateOption(option));
        this.menuOptionTargets.forEach((option) => this.updateMenuOption(option));
        this.switchTargets.forEach((input) => this.updateSwitch(input));

        if (switching) {
            // Applies the new styles without transition before removing the class
            void root.offsetWidth;
            requestAnimationFrame(() => root.classList.remove(this.switchingClassValue));
        }
    }

    // An option is current when the value of its `style`, `mode` or `palette` param is the current one
    isCurrent(option) {
        const style = option.getAttribute(`data-${this.identifier}-style-param`);
        const mode = option.getAttribute(`data-${this.identifier}-mode-param`);
        const palette = option.getAttribute(`data-${this.identifier}-palette-param`);

        return (null !== style && style === this.styleValue)
            || (null !== mode && mode === this.modeValue)
            || (null !== palette && palette === this.paletteValue);
    }

    // A switch of the dark mode follows the appearance, the others the current value
    updateSwitch(input) {
        if ('dark' === input.getAttribute(`data-${this.identifier}-mode-param`)) {
            input.checked = this.isDark();

            return;
        }

        input.checked = this.isCurrent(input);
    }

    updateOption(option) {
        const active = this.isCurrent(option);

        option.classList.toggle('active', active);
        option.setAttribute('aria-pressed', String(active));
    }

    updateMenuOption(option) {
        option.setAttribute('aria-checked', String(this.isCurrent(option)));
    }

    persist() {
        if (this.isBrowserStorage()) {
            try {
                localStorage.setItem(`${this.storageKeyValue}:style`, this.styleValue);
                localStorage.setItem(`${this.storageKeyValue}:mode`, this.modeValue);
                localStorage.setItem(`${this.storageKeyValue}:palette`, this.paletteValue);
            } catch (error) {
                console.error('Failed to keep the theme: ', error);
            }
        }

        if (this.hasUrlValue && this.urlValue) {
            fetch(this.urlValue, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ style: this.styleValue, mode: this.modeValue, palette: this.paletteValue }),
            }).then((response) => {
                if (!response.ok) {
                    console.error('Failed to save the theme: HTTP ' + response.status);
                }
            }).catch((error) => {
                console.error('Failed to save the theme: ', error);
            });
        }
    }

    readStorage() {
        try {
            const style = localStorage.getItem(`${this.storageKeyValue}:style`);
            const mode = localStorage.getItem(`${this.storageKeyValue}:mode`);
            const palette = localStorage.getItem(`${this.storageKeyValue}:palette`);

            if (STYLES.includes(style)) {
                this.styleValue = style;
            }

            if (MODES.includes(mode)) {
                this.modeValue = mode;
            }

            if (PALETTES.includes(palette)) {
                this.paletteValue = palette;
            }
        } catch (error) {
            // localStorage unavailable (private browsing, disabled storage): the rendered theme is kept
        }
    }

    // Another tab of the application changed the theme
    storageChanged(event) {
        const keys = ['style', 'mode', 'palette'].map((name) => `${this.storageKeyValue}:${name}`);
        if (keys.includes(event.key)) {
            this.readStorage();
            this.apply(true);
        }
    }

    mediaChanged() {
        if ('auto' === this.modeValue) {
            this.apply(true);
        }
    }
}
