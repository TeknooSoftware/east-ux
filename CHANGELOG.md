# Teknoo Software - East UX - Change Log

## [0.12.0] - 2026-12-16
### Alpha Release

#### Evolutions
- `ListWindow`: the prop `newFormRouteParameters`, the parameters of the route `newFormRoute` of the "New" button. A
  list can so open the form of a new object which belongs to another one. The component renderer accepts this prop, and
  refuses a route which can not be generated with these parameters.

## [0.11.0] - 2026-12-16
### Alpha Release

#### Evolutions
- The windows are resizable, by their edges, their corners and the resize button of the title bar, which did nothing
  before. The prop `resizable` is now `true` by default: set `resizable="0"` on a window which must keep its size.
- `window-resize`: new Stimulus controller, to commit in the `assets/controllers.json` of the application. Without it,
  the resize button has no effect.
- `form-window-dynamic-loader`: the values `resizable` and `resize-aria-label`, accepted by the component renderer.

## [0.10.0] - 2026-12-09
### Alpha Release

#### Evolutions
- `Object\DTO\Window`: the window opened in the page by the loader (`component`, `title`, `props`). `MenuWindow`
  extends it, with nothing added.
- `WindowMethodPublisherInterface::publish()` takes the optional `arguments` of the method, run by `window-reference`
  with `component.action(method, arguments)`. A publication without arguments is unchanged. A class that implements
  this interface must add the parameter.

## [0.9.0] - 2026-12-06
### Alpha Release

#### Evolutions
- System.css x Bootstrap theme updated: the Normandie palette (Norman red, gold, anthracite) for both styles, day and
  Night. The theme is now built for Bootstrap 5.3.9.
- Theme preference: a palette (`neutral`, `normandie`), with the key `theme.palette`, kept like the style and the mode.
  The `theme` controller also sends `palette` to the endpoint of the choice.
- `theme` controller: the action `togglePalette` and the target `switch`, a checkbox following the applied value.

## [0.8.0] - 2026-12-04
### Alpha Release

#### Evolutions
- `window-dynamic-loader`: the value `auto-open` opens the window of a link when the link connects, so a server render
  can open a window which a worker or a tool asked for. A failure never leaves the page.
- `window-dynamic-loader`: the value `state` gives LiveProp values to the window at each opening, also when it is
  already in the page, for the names in its attribute `data-east-ux-state-writable`.
- `delete-item`: the value `auto-open` shows the confirmation when the element connects, for an action which the server
  asks the user to confirm. It dispatches `delete-item:deleted`, cancelable, and `delete-item:cancelled`.

## [0.7.1] - 2026-11-26
### Alpha Release

#### Fixes
- `window-dynamic-loader`: an `ObjectWindow` or a `ListWindow` opened again takes the title of the link, such as the
  new name of a renamed object. Their prop `title` is now a writable LiveProp.

## [0.7.0] - 2026-11-25
### Alpha Release

#### Evolutions
- `DesktopIcons`: a grid of icons built by the menu generators for the new `Location::Desktop`. An icon opens its
  window in the page like an entry of the menu bar. `MenuBar` and `DesktopIcons` extend the new `AbstractMenu`.
- A generator that handles every location other than `Location::TopLeft` as the right of the menu bar also fills the
  desktop: test `Location::TopRight` instead.
- System.css x Bootstrap theme: style of the desktop icons, classic and modern.

## [0.6.1] - 2026-11-19
### Alpha Release

#### Fixes
- `MenuBar`: the menus of the right sections open on the end of their button (`dropdown-menu-end`), the last one no
  longer goes out of the window.

## [0.6.0] - 2026-11-13
### Alpha Release

#### Evolutions
- `ObjectWindow`: a Live window showing one object of the recipe of its page, through the component named by its prop
  `contentComponent`. A row of a list opens it over the page with `window-dynamic-loader`.
- Component renderer: `ObjectWindowPropsValidator` validates the props of a floating `ObjectWindow`.
- Configuration `teknoo_east_ux.component_rendering.object_window.content_components`: the components allowed as
  content of an `ObjectWindow` loaded by the component renderer. Empty by default: such a window is refused.

## [0.5.0] - 2026-11-06
### Alpha Release

#### Fixes
- `form-window`: a window opened in the page sets its prop `hidden` to false, its next re-render no longer hides it.

#### Evolutions
- Window references: a Live window given a `WindowReference` subscribes to its Mercure topic and runs the methods sent
  there, `refresh` and `close` by default. Applications add `window-reference` to their `assets/controllers.json`.
- `WindowMethodPublisherInterface`: sends a method to a window. Mercure only carries its name, never business data.
- Step `CreateWindowReferenceInterface`: creates the reference of a Live window for the workplan and the view.
- `AbstractWindow`: prop `windowReference`, set only once, and static method `createReference()`. `FormWindow` and
  `ListWindow` get the Live actions `refresh` and `close`, which need East Common 4.10.
- `symfony/mercure` 0.10 and `symfony/mercure-bundle` are optional. A page writing its own Mercure cookie must add the
  grant of the windows, `WindowMethodPublisher::TOPIC_PATTERN`.

## [0.4.0] - 2026-11-04
### Alpha Release

#### Fixes
- `window-dynamic-loader`: the entry of a window already in the page that is not live (a `FormWindow` with `isLive`
  false still carries the `live` controller) leaves the click to the browser, which follows the link as documented; it
  got `window:open` and the click did nothing.

#### Evolutions
- `window-dynamic-loader`, `form-window-dynamic-loader`: the `wait` cursor is shown from the click until the window
  is shown (`html[data-east-ux-waiting]`, module `wait_cursor.js`, added to the importmap by AssetMapper);
  `form-window` and `list-window-refresh` dispatch `window:opened` on the window when they show it.
- `MenuBar`: while floating windows are shown, a link of the menu bar that does not open a window asks a confirmation
  before leaving the page: its `<nav>` carries the Stimulus controller `leave-confirm` and it renders the
  `ConfirmModal` `#leave-confirm-modal` after it. Applications add `leave-confirm` to their `assets/controllers.json`.

## [0.3.1] - 2026-11-04
### Alpha Release

#### Fixes
- `FormWindow`: the re-render of an "Edit" window no longer writes `?objectId=<id>` in the URL of the page; nothing
  read it there (`objectId` is no longer `url: true`).
- `window-drag`: a window moved by a drag stays in the viewport when its content grows (a re-render, a longer page);
  a short list moved to the bottom of the screen went past it.
- Component renderer: a `null` prop of `FormWindow` or `ListWindow` whose property is not nullable (`title`,
  `closable`, `page`, ...) gets a 400 instead of a 500.
- `MenuBar`: the props `closeAriaLabel` and `resizeAriaLabel` of the window of a menu entry are translation keys,
  translated in the domain of the entry as its title; they were sent as they were.

#### Documentation
- `AGENTS.md`: a `ListWindow` may be placed in a page rendered by `RenderForm` (East Common 4.8); the entry of 0.3.0
  lists two more behaviours of the windows opened in the page.

## [0.3.0] - 2026-11-03
### Alpha Release

#### Fixes
- `FormWindow`: a form refused by the server (East Common answers 200 with the page) stays open with its errors, also
  the errors of the form itself when it has sub-forms; it closes and refreshes the lists only after a save. The page
  of `formPath` must give `formView` to its `FormWindow`.
- `ListWindow`: a Live re-render keeps its window props (title, ...), and the window carries `window-close` and
  `window-drag` like `Window`; its "New" button opens `<windowId>-new-object-form` (`new-object-form` without
  `windowId`), and `delete-item` looks for its modal in its own window first.
- `east-ux.css`: no margin on the floating windows. With the System.css theme (`.window { margin: 1rem }`), a fixed
  `FormWindow` was shifted by 1rem and jumped by 1rem on its first drag.

#### Evolutions
- `ListWindow`: prop `floating`, a window floating over the page whose page is not bound to the URL, and writable prop
  `hidden`: the window stays hidden until `window:open` loads its list. `form-window` also opens on `window:open`, and
  the Live windows keep their `style` (position, offset, order) across their re-renders. A window never shown whose
  first render fails or is redirected (a session ended, ...) opens its page (`list-window-refresh`, `form-window`).
- `east-ux.css`: floating windows under the menu bar (`--east-ux-window-top`, `--east-ux-window-offset`), brought to the
  front by `window-drag`; a modal nested in a floating window goes above its backdrop. BC: the fixed `FormWindow` is
  at z-index 1001-1029 instead of 9999, under the menu bar and the modals, and its top under the menu bar.
- `ListWindow` loadable by the component renderer (`ListWindowPropsValidator`): `windowId`, `originalPath`,
  `itemComponent` (a known component) and `floating` (`true`) required, the window and list props optional; any other
  prop (`closeRedirectUrl`, the view parameters of the recipes, ...) is refused (400).
- Stimulus controller `window-dynamic-loader`: a link loads its window through the component renderer, reuses the
  window already open with the same `windowId`, and follows its `href` on a modifier click, a failure, or when the
  window with the same `windowId` is not a Live window. Applications add it to their `assets/controllers.json`.
- `MenuItem::$window` (`MenuWindow`: component, title key, props): the entry opens its window in the page through
  `window-dynamic-loader`, its link stays the fallback. Requires the routes of the bundle.

## [0.2.2] - 2026-10-24
### Alpha Release

- System.css theme (`assets/dist/system-theme/css/`, copied by `make system-theme`): in the modern style, no
  `backdrop-filter` on a `.window` while a modal or an offcanvas nested in it is shown (`aria-modal="true"`). The blur
  made the window the containing block of the `ConfirmModal` of `ListWindow`: the modal stayed under the
  `.modal-backdrop`, not clickable.
- Documentation: AssetMapper is the only way to serve the assets of the library; the npm instructions are removed
  (`README.md`, `documentation/stimulus.md`, `documentation/theming.md`, `documentation/theme.md`, `AGENTS.md`).
  `documentation/theme.md`: preload of the legacy font with its AssetMapper path.
- `assets/package.json`: version `0.2.2`, read by Symfony Flex and StimulusBundle.

## [0.2.1] - 2026-10-24
### Alpha Release

- `east-ux.css`: the neutral shadows of `FormWindow` and `ConfirmModal` without specificity (`:where()`): the shadow of
  a theme wins, the contour of the modern windows of the System.css theme included (`.modal .window.confirm-modal`
  hid it).
- `documentation/theming.md`: with the System.css theme, the offset shadow of the application only on the classic
  windows (`:root:not(.system-modern)`, in the ink of the palette); `documentation/theme.md`: the `ThemeSwitcher` in
  the `MenuBar` for the anonymous visitors.
- `assets/package.json`: version `0.2.1`.

## [0.2.0] - 2026-10-23
### Alpha Release

The [System.css x Bootstrap](https://github.com/TeknooSoftware/system.css-x-bootstrap) theme, shipped with its fonts,
and the switch of its style (legacy, modern) and its mode (light, dark, auto) by the visitors, without reloading the
page.

#### Theme
- Stylesheet (`bootstrap-system-theme.css` and `.min.css`, from the commit `78388f9` of the theme), fonts (Chicago,
  Monaco, Chicago 12) and MIT license of the theme in `assets/dist/system-theme/`, mapped by AssetMapper as
  `@teknoo/east-ux/system-theme/`; importmap entry of the minified stylesheet. Bootstrap stays a peer dependency.
- `make system-theme` copies the theme from a clone of its repository (`SYSTEM_THEME_DIR`).
- Universal code: enums `Contracts\Enum\Theme\Style` and `Contracts\Enum\Theme\Mode`, DTO
  `Object\DTO\Theme\ThemePreference`, contract `Contracts\Theme\ThemePreferenceStorageInterface` (East oriented, a
  promise), and `Service\ThemeService` (preference of the visitor, cached until `kernel.reset`, and its rendering on
  `<html>`: the class `system-modern`, `data-bs-theme`).
- `SessionThemePreferenceStorage`: the choice of the visitor in the session, read only with an existing session. An
  application aliases `ThemePreferenceStorageInterface` to its own storage, for example in the account of the user.
- Twig functions `east_ux_theme()`, `east_ux_theme_class()`, `east_ux_theme_attributes()` and
  `east_ux_theme_script()` (inline script applying the `auto` mode and the choice kept by the browser before the first
  paint, with an optional CSP nonce). Their style and mode arguments render a choice kept by the application.
- Controller `ThemePreferenceUpdater`, route `_teknoo_east_ux_theme_update` (`POST /theme`, in `theme_routes.yaml`,
  imported with a public prefix such as `/east-ux`): JSON bodies only (415 otherwise), 400 for an invalid choice, 204.
- Twig Component `ThemeSwitcher` (props `showMode` and `showStyle`).
- Stimulus controller `theme` (actions `select`, `toggleStyle`, `toggleMode`, targets `option` (pressed buttons) and
  `menuOption` (checked menu entries), event `theme:changed`), set on `<html>`: switches the theme, follows `prefers-color-scheme` in the auto mode, sends the
  choice to its `url` value and/or keeps it in the localStorage (synchronised between tabs).
- `east-ux.css`: no transition while the theme switches (`html.east-ux-theme-switching`), check mark of the current
  theme entries of the menu bar.
- Translation keys `teknoo.east.ux.theme_switcher.*`.

#### Menu
- `ThemeMenuGenerator`: the switch of the theme in the menu bar (entries `role="menuitemradio"`, the current ones
  checked), in its own section once tagged
  `teknoo.east.ux.menu.generator`, or in a section of the application with `addItemsTo()`.
- `MenuItem`: new `attributes` (HTML attributes of the entry, escaped) and `translationDomain`; an entry without route
  (and not a divider) is rendered as a button.
- `MenuSection` and `MenuService::getSection()`: new `translationDomain`.

#### Configuration
- `teknoo_east_ux.theme`: `style` (`legacy`), `mode` (`auto`), `storage` (`session` or `browser`) and `update_route`
  (`_teknoo_east_ux_theme_update`), as the parameters `teknoo_east_ux.theme.*`.

#### Tests and documentation
- Unit tests of the theme and of the menu changes; kernel tests and Behat features (`theme.feature`) of the choice of
  the visitor kept in the session, the test application and the Behat context sending the cookies back.
- `documentation/theme.md`; components, menu, Stimulus, theming and README updated.
- `assets/package.json`: version aligned on the library (`0.2.0`).

## [0.1.0] - 2026-10-22
### Alpha Release

The application-level UI pieces of an East application, extracted from an application built on East Foundation and
East Common, into a Symfony bundle (`Teknoo\East\UXBundle\TeknooEastUXBundle`) and universal code (`Teknoo\East\UX\`).
Requires East Foundation 9.4 (the access rules of the route of `originalPath` checked on a Live re-render, a string
prop starting with `@` kept as is) and East Common 4.8 (the CSRF check of the delete routes, a `ListWindow` usable in
a page rendered by `RenderForm`).

#### Components
- Twig Components `Window`, `LoginWindow`, `MenuBar`, `ObjectList`, `Pagination`, `ConfirmModal` and `Card`, Live
  Components `FormWindow` and `ListWindow`, and their base class `AbstractWindow`, with their templates in the Twig
  namespace `@TeknooEastUX`. The bundle prepends `twig_component.defaults`, so the components keep their short names.
- Templates overridable in `templates/bundles/TeknooEastUXBundle/`.
- Translation keys `teknoo.east.ux.*` in the `east_ux` domain, with an English catalogue, the domain always passed
  explicitly; labels supplied by the application (menu entries, list headers, sub-form labels) keep its default
  domain.
- `FormWindow`: new `formTheme` prop, its default from the `form_theme` key of the bundle configuration (none: the
  global form themes apply).
- `ListWindow`: the search form is optional; new `newButtonLabel` and `newFormTitle` props; the "New" button is
  rendered only when `newFormRoute` is set, and gives the URL of the component renderer to its Stimulus controller.
- `LoginWindow`: new `rememberMe` and `csrfTokenId` props; authentication errors translated from their message key and
  data in the `security` domain, in an alert with the id `login-error`.
- `MenuBar`: a Twig Component taking an East Common user as `user` prop, an overridable `brand` block linked to the
  `home_route` of the bundle configuration, the `Location::TopLeft` sections on the left and the `Location::TopRight`
  sections on the right; every entry comes from the menu generators of the application.
- `Card`: `content` is escaped (line breaks still converted), unless the new `contentIsHtml` prop is set.
- `Window` declares `strict_types`, and renders without content.

#### Component renderer
- Controller `ComponentRenderer`, route `_teknoo_east_ux_component_render` (`POST /render`, imported with a prefix
  such as `/component`), rendering a component requested by the `form-window-dynamic-loader` Stimulus controller.
- The JSON body holds `component` and `props`: the component is rendered with these props; a body that is not a JSON
  object, or without `component` or `props`, gets a 400 `Missing component or props`.
- Validation of the props, East oriented (a promise, no returned value): `PropsValidatorInterface`, validators tagged
  `teknoo.east.ux.component_rendering.validation` with the class of their component (attribute `component`), gathered
  by `PropsValidatorRegistry`, which ignores a component without validator when
  `component_rendering.allow_unreferenced_components` is `true`. Invalid props get a 400 (`InvalidPropsException`), a
  component without validator a 403 (`UnreferencedComponentException`). `FormWindowPropsValidator` validates the
  props of `FormWindow`.

#### Menu
- `MenuGeneratorInterface`, `MenuService`, `MenuSection`, `MenuItem`, `Location` and `Sorting`; generators tagged
  `teknoo.east.ux.menu.generator`.
- `MenuService` keeps its cache in the instance and implements `ResetInterface` (tag `kernel.reset`): a menu is not
  kept between two requests of a worker, or between two tests.
- An appended section is positioned after the sections of its location (not after the number of locations).
- `MenuItem` gains a `divider` flag, `MenuSection` and `MenuItem` a `rawLabel` flag for labels that are not translation
  keys (still escaped).

#### Assets
- Stimulus controllers `form-window`, `form-window-dynamic-loader`, `list-window-refresh`, `window-close`,
  `window-drag`, `delete-item` and `clipboard`, as hand-written ES modules in `assets/dist/controllers/`.
- Every user-facing text and protocol name is a Stimulus value with an English default (error messages, clipboard
  texts and classes, CSRF header name); the URL of the component renderer is a value. The templates of `FormWindow`
  and `ListWindow` translate the messages of `form-window` and the loading error of the "New" button in the `east_ux`
  domain.
- `delete-item` removes the listeners of a confirmation when the modal is hidden: a cancelled confirmation no longer
  deletes its row on the next confirmation of another row.
- `delete-item` sends its CSRF token in the form field `csrf-field` (`_token` by default), read by East Common's
  `CheckCsrfToken` on a route declaring `csrfTokenId`, besides the header `csrf-header`.
- Structural stylesheet `assets/dist/styles/east-ux.css`, with a minimal neutral rendering of the windows.
- `assets/package.json` (`@teknoo/east-ux`) read by Symfony Flex and StimulusBundle, and valid for npm. The bundle maps
  `assets/dist` in AssetMapper as `@teknoo/east-ux`.

#### Configuration
- `teknoo_east_ux`: `home_route`, `form_theme`, `component_rendering.allow_unreferenced_components` (`false`).

#### Tests and documentation
- PHPUnit tests of the menu, the components, the renderer, the bundle and its configuration, and a kernel test booting
  a test application (East Foundation, East Common, Symfony UX, AssetMapper, SecurityBundle) that renders each
  component and checks the assets listed by `debug:asset-map`.
- Behat features: components rendered and re-rendered through East Common's recipes, form windows loaded through the
  component renderer, menu built from generators.
- Documentation of the components, the Live Components and the East bridge, the Stimulus controllers, the menu and
  the theming.
