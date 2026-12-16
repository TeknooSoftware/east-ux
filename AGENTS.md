# AGENTS.md - Project Knowledge Base

## Project Overview

`teknoo/east-ux` is a Symfony bundle built following the **#East programming philosophy**, on
`teknoo/east-foundation` and `teknoo/east-common`. It provides the application-level UI pieces of an East
application:

- Symfony UX Twig and Live Components (`Window`, `FormWindow`, `ListWindow`, `ObjectWindow`, `LoginWindow`, `MenuBar`,
  `DesktopIcons`, `ObjectList`, `Pagination`, `ConfirmModal`, `Card`, `ThemeSwitcher`) and their templates
- Twelve Stimulus controllers and a structural stylesheet, served by AssetMapper
- A component renderer endpoint (`POST /render`) rendering the component and the props of its JSON body, used to load a
  `FormWindow`, a floating `ListWindow` or a floating `ObjectWindow` dynamically; the props are validated by the
  validator of the component (tag `teknoo.east.ux.component_rendering.validation`), a component without validator is
  refused by default
- A menu service fed by the menu generators of the application, rendered by the menu bar (`MenuBar`) and by a grid of
  icons (`DesktopIcons`), two menus extending `AbstractMenu`
- The references of the Live windows (`WindowReference`): a worker or another window asks an opened window to run one of
  its methods, through Mercure, which only carries the name of the method and its arguments
- The System.css x Bootstrap theme (stylesheet, fonts), its Twig functions (`east_ux_theme_*`, class and attributes of
  `<html>`, pre-paint script), the `theme` Stimulus controller and the storage of the choice of the visitor (session
  through `POST /theme`, replaceable by a storage of the application, or browser)

**Boundary rule**: East UX holds only these application-level pieces. The router logic and `LiveTrait` stay in East
Foundation, the `LiveComponentBuilder` and the recipe steps of the pages in East Common: East UX depends on them and
never re-implements them. Its only step, `CreateWindowReference`, creates the reference of its own windows.

## Technical Stack

- **Language**: PHP 8.4+
- **Framework**: Symfony 7.4+ or 8.1+ (FrameworkBundle, Form, Security HTTP; SecurityBundle in the application)
- **UI**: Symfony UX TwigComponent 3 and LiveComponent 3, Twig 3, Bootstrap 5 classes
- **Front-end**: Stimulus controllers as hand-written ES modules (no build step), AssetMapper and StimulusBundle
  (optional), `assets/package.json` read by Symfony Flex. No Node.js, no npm
- **Dependency Injection**: Symfony Dependency Injection (`services.yaml`); PHP-DI files (`di.php`, `twig.php`) are
  empty today
- **Core Principles**: universal code (`src/`) separated from the Symfony implementation (`infrastructures/symfony/`);
  components never load objects, East recipes do and hand them over through the East bridge

## Project Structure

- `src/`: universal code, namespace `Teknoo\East\UX\`:
    - menu: `Contracts/Menu/` (`MenuGeneratorInterface`), `Contracts/Enum/Menu/` (`Location`, `Sorting`),
      `Object/DTO/Menu/` (`MenuSection`, `MenuItem`, `MenuWindow`), `Service/MenuService`,
      `Service/Menu/ThemeMenuGenerator`;
    - theme: `Contracts/Enum/Theme/` (`Style`, `Mode`, `Palette`), `Contracts/Theme/ThemePreferenceStorageInterface`,
      `Object/DTO/Theme/ThemePreference`, `Service/ThemeService`;
    - windows: `Object/DTO/Window` (the window opened by the loader, `MenuWindow` extends it);
    - window references: `Object/DTO/Window/WindowReference`, `Contracts/Window/WindowMethodPublisherInterface`,
      `Contracts/Recipe/Step/CreateWindowReferenceInterface`.
- `infrastructures/symfony/`: the bundle, namespace `Teknoo\East\UXBundle\`.
    - `TeknooEastUXBundle.php`, `DependencyInjection/` (configuration `teknoo_east_ux`, prepends of `twig_component`
      and AssetMapper).
    - `Components/`: the component classes.
    - `Controller/`: the component renderer and the theme updater (`ThemePreferenceUpdater`).
    - `Theme/`: `SessionThemePreferenceStorage`; `Twig/`: `ThemeExtension` (the `east_ux_theme_*` functions).
    - `Mercure/`: `WindowMethodPublisher`, `WindowReferenceAttributesSubscriber`; `Hydration/`:
      `WindowReferenceHydrationExtension`; `Recipe/Step/`: `CreateWindowReference`.
    - `ComponentRendering/`, `Contracts/ComponentRendering/`: the validation of the props of the rendered components
      (`PropsValidatorInterface`, `PropsValidatorRegistry`, `FormWindowPropsValidator`, `ListWindowPropsValidator`,
      `ObjectWindowPropsValidator`, the exceptions).
    - `config/`: `services.yaml`, `routes.yaml` (component renderer), `theme_routes.yaml` (theme updater, public),
      `di.php`, `twig.php`.
    - `templates/`: Twig namespace `@TeknooEastUX` (`components/<Name>.html.twig`, `component_renderer.html.twig`,
      `window_resize.html.twig`: the handles of a resizable window).
    - `translations/`: catalogue of the `east_ux` domain.
- `assets/`: Symfony UX package `@teknoo/east-ux` (`package.json`, `dist/controllers/*.js`, `dist/wait_cursor.js`
  (the wait cursor shared by the two loaders, imported relatively), `dist/styles/east-ux.css`, `dist/system-theme/`
  copied from the theme repository by `make system-theme`, never edited here), mapped in AssetMapper as
  `@teknoo/east-ux`.
- `documentation/`: components, Live Components and the East bridge, Stimulus, menu, theming, System.css theme.
- `features/`: Behat features (components rendered by East recipes, dynamic form, list and object windows, menu, theme,
  window references).
- `tests/`: test suites:
    - `universal/`: menu, theme and window reference tests (`Teknoo\Tests\East\UX\`).
    - `infrastructures/symfony/`: components, controller, bundle, DI, kernel, Mercure, hydration and recipe step tests
      (`Teknoo\Tests\East\UXBundle\`).
    - `behat/`: Behat `FeatureContext` (`Teknoo\Tests\East\UX\Behat\`).
    - `support/Fixtures/`: the test application shared by the kernel test and Behat (`Kernel`, configuration,
      templates, in-memory items, menu generators).
    - `var/`: cache and logs of the test application (ignored by git).

## Testing and Validation

All verification must be performed via the provided `Makefile`.

| Command           | Action                                                                      |
|-------------------|-----------------------------------------------------------------------------|
| `make depend`     | Install/update dependencies using Composer (`DEPENDENCIES=lowest` for the lowest versions). |
| `make test`       | Run unit tests (PHPUnit, with coverage) and behavior tests (Behat).          |
| `make qa`         | Run full quality assurance suite (Linting, PHPStan, PHPCS, Composer Audit). |
| `make qa-offline` | Run QA suite excluding security audit.                                      |
| `make clean`      | Remove `vendor/` and test cache directories.                                |
| `make system-theme` | Copy the System.css x Bootstrap theme from `SYSTEM_THEME_DIR` into `assets/dist/system-theme/`. |

### Validation Details

- **Static Analysis**: PHPStan at level `max` on `src/` and `infrastructures/`.
- **Code Style**: PHPCS is used (PSR-12 standard).
- **Unit Testing**: PHPUnit; deprecations, notices, warnings and risky tests fail the suite.
- **Behavioral Testing**: Behat, on the test application of `tests/support/Fixtures/` (East Foundation, East Common,
  Symfony UX, AssetMapper, SecurityBundle, MercureBundle and East UX), driven with HTTP requests.

## Development Conventions

- **Namespaces**:
    - Core: `Teknoo\East\UX\`
    - Infrastructure: `Teknoo\East\UXBundle\` (Symfony)
    - Tests: `Teknoo\Tests\East\UX\`, `Teknoo\Tests\East\UXBundle\`, `Teknoo\Tests\East\UX\Behat\`,
      `Teknoo\Tests\East\UX\Support\Fixtures\`
- **Coding Standard**: PSR-12, `declare(strict_types=1)` in every file, the East UX file header.
- **PHP Version**: Minimum requirement is PHP 8.4.
- **Components**: no non-public property named like a view parameter of the East recipes (`objectInstance`,
  `objectsCollection`, `pageCount`, `formView`, ...), except the private `form` and `formView` that `ListWindow`
  inherits from Symfony UX's `ComponentWithFormTrait`: East Common's `LiveComponentBuilder` (4.8) writes only the
  public properties, so a `ListWindow` may also be placed in a page rendered by `RenderForm`, see
  [components.md](documentation/components.md#convention-public-properties-for-the-view-parameters-of-the-recipes);
  LiveProps only on serializable values.
- **Window references**: `windowReference` is a LiveProp of `AbstractWindow`, declared once, with a `set` hook keeping the
  first value. The hook must never throw, Symfony UX writes each LiveProp twice. `refresh()` and `close()` stay in the
  Live windows, so `Window::createReference()` fails. Mercure is optional: a template never calls `mercure()`.
- **Translations**: keys `teknoo.east.ux.<component>.<group>.<id>` in the `east_ux` domain, always passed explicitly to
  the `trans` filter; labels supplied by the application keep its default domain.
- **Stimulus**: user-facing texts and protocol names are values with an English default; identifiers are the short
  names declared in `assets/package.json`. The selector of the shown floating windows is written in
  `window_dynamic_loader_controller.js` and `leave_confirm_controller.js`: change the two together.
- **Theme**: the rendering of a preference on `<html>` (classes `system-modern` and `system-normandie`,
  `data-bs-theme`) is written three times, in `ThemeService`, in the inline script of `ThemeExtension` and in `theme_controller.js`: change the three
  together. The keys `teknoo.east.ux.theme_switcher.*` used by `ThemeMenuGenerator` must stay in
  `ThemeSwitcher.html.twig`, since the kernel test matches the catalogue with the keys of the templates.
