# Components

East UX ships eleven Symfony UX components. Their classes are in `infrastructures/symfony/Components/`
(namespace `Teknoo\East\UXBundle\Components\`), their templates in `infrastructures/symfony/templates/components/`
(Twig namespace `@TeknooEastUX`).

The bundle prepends `twig_component.defaults` with `Teknoo\East\UXBundle\Components\` mapped to
`@TeknooEastUX/components/`, so a component keeps its short name: `<twig:FormWindow ... />`,
`{{ component('FormWindow', {...}) }}`, and `FormWindow` renders `@TeknooEastUX/components/FormWindow.html.twig`.

Since the templates are in the `components/` directory of a bundle, Symfony UX also discovers them as anonymous
components: `bin/console debug:twig-component` lists `TeknooEastUX:FormWindow`, `TeknooEastUX:ListWindow`, ... next
to the class-based components. Never use these prefixed names: they render the template without its class (no
methods of `this`, no default values of the props, no live behaviour). Always use the short names.

| Component      | Kind | Class                         | Purpose                                                            |
|----------------|------|-------------------------------|--------------------------------------------------------------------|
| `Window`       | Twig | `Window` (`AbstractWindow`)   | Generic window: title bar, separator, pane; base of the other windows' templates |
| `FormWindow`   | Live | `FormWindow` (`AbstractWindow`, `LiveTrait`) | Window holding a Symfony form, as a modal (live) or as a full page |
| `ListWindow`   | Live | `ListWindow` (`AbstractWindow`, `LiveTrait`, `DefaultActionTrait`, `ComponentWithFormTrait`) | Paginated list of objects, optional search form, "New" button |
| `ObjectWindow` | Live | `ObjectWindow` (`AbstractWindow`, `LiveTrait`, `DefaultActionTrait`) | Window of one object |
| `LoginWindow`  | Twig | `LoginWindow` (`AbstractWindow`) | Login form of Symfony's `form_login`                            |
| `MenuBar`      | Twig | `MenuBar`                     | Navigation bar built by the menu service ([menu.md](menu.md))      |
| `ObjectList`   | Twig | `ObjectList`                  | Table of objects, one item component (or block) per row            |
| `Pagination`   | Twig | `Pagination`                  | Page buttons driving the `page` prop of the enclosing Live Component |
| `ConfirmModal` | Twig | `ConfirmModal`                | Bootstrap confirmation modal styled as a window                     |
| `Card`         | Twig | `Card`                        | Bootstrap card with a title, a content and up to two links         |
| `ThemeSwitcher` | Twig | `ThemeSwitcher`              | Buttons choosing the style and the mode of the System.css x Bootstrap theme ([theme.md](theme.md)) |

`AbstractWindow` is not a component: it holds the props shared by the windows, the helpers `isClosable()`,
`isResizable()`, `isDraggable()` and `isFixed()` (draggable **and** closable), and the static method
`createReference()`, which creates the reference of a Live window
([live-components.md](live-components.md#references-of-the-windows)).

The Live Components are re-rendered through the East recipe of their page: see [live-components.md](live-components.md).
Their Stimulus controllers are described in [stimulus.md](stimulus.md), the stylesheet, the form themes, the
translations and the template overrides in [theming.md](theming.md).

## Convention: public properties for the view parameters of the recipes

East Common's `LiveComponentBuilder` copies every view parameter of the recipe whose name matches a property of the
component (`objectInstance`, `objectsCollection`, `pageCount`, `page`, `formView`, `searchForm`, ...) by a direct
assignment from outside the class; since East Common 4.8, it ignores the properties that are not public and writable
from outside (private, protected, static, read-only, `private(set)`). A component therefore declares public and not
read-only the properties that receive a view parameter of the East recipes. The tests of each component check it.

In `ListWindow`, Symfony UX's `ComponentWithFormTrait` declares the private properties `form` and `formView`: East
Common leaves them alone, so a `ListWindow` may also be placed in a page rendered by `RenderForm`.

## Window props (`AbstractWindow`)

| Prop               | Type     | Default    | Use                                                                      |
|--------------------|----------|------------|--------------------------------------------------------------------------|
| `title`            | `string` | `''`       | Title of the title bar (displayed as given, not translated)              |
| `closable`         | `bool`   | `false`    | Shows the close button of the title bar                                   |
| `resizable`        | `bool`   | `true`     | The user can resize the window: handles on its edges, resize button of the title bar (see below) |
| `draggable`        | `bool`   | `false`    | Adds the class `draggable` and the `window-drag` controller on the title bar |
| `windowId`         | `string` | `''`       | Rendered as `data-form-window`, the identifier the Stimulus controllers look for |
| `closeRedirectUrl` | `string` | `''`       | Where `window-close` navigates when the window is closed (hidden when empty) |
| `closeAriaLabel`   | `string` | `'Close'`  | `aria-label` of the close button                                         |
| `resizeAriaLabel`  | `string` | `'Resize'` | `aria-label` of the resize button                                        |
| `windowReference`  | `?WindowReference` | `null` | Reference of a Live window, kept for all its re-renders: only a first value is accepted |

The labels are props, so the application passes them already translated:
`closeAriaLabel="{{ 'app.aria.close'|trans }}"`. The props of a window opened by a menu entry are the exception: they
hold translation keys, which the `MenuBar` translates ([menu.md](menu.md#entries-opening-a-window)).

A window is resizable unless `resizable` is false. A floating window is resized by its edges and its corners, a window
in the flow of the page by its bottom right corner. The resize button gives to the window all the space under the menu
bar, a second click gives back its previous size. All of it is in the block `window_resize` and its controller
([stimulus.md](stimulus.md#window-resize)): a window of the application whose template extends `Window.html.twig` has
nothing to add. With `resizable="0"`, the window has no handle and its resize button is hidden.

## Window

```twig
<twig:Window title="{{ 'app.title.token'|trans }}" closable="1" closeRedirectUrl="{{ path('app_home') }}">
    <p>Content of the window</p>
</twig:Window>
```

The content given between the tags becomes the `content` block. Without content, the pane is empty. The root
element gets `data-controller="window-close[ window-drag]"`, `data-form-window` and
`data-window-close-redirect-url-value`.

Blocks of `Window.html.twig`, overridden by the templates extending it (`{% extends
'@TeknooEastUX/components/Window.html.twig' %}`): `window`, `window_classes`, `window_attributes`, `title_bar`,
`title_bar_classes`, `title_bar_attributes`, `closeAction` (the `data-action` of the close button), `separator`,
`separator_classes`, `separator_attributes`, `window_pane`, `window_pane_classes`, `window_pane_attributes`,
`content`, `window_modals` (after the pane, inside the window), `window_resize` (the handles of a resizable window).

## FormWindow

A window holding a Symfony form, in two modes:

- `isLive` true (default): a modal driven by the `form-window` Stimulus controller, opened and closed in the page,
  saved with `fetch()`, re-rendered by its East recipe. This is the window that the "New" and "Edit" buttons load
  through the component renderer ([live-components.md](live-components.md#dynamic-windows)).
- `isLive` false: a full page (the `new` and `edit` pages of a CRUD), closed by `window-close`, which navigates to
  `closeRedirectUrl`.

```twig
{# Template of an East Common creation or edition route: `formView` and `objectInstance` are its view parameters #}
<twig:FormWindow
    title="{{ 'app.item.title.edit'|trans }}"
    windowId="item-{{ objectInstance.id }}"
    closable="1"
    hidden="0"
    isLive="0"
    formView="{{ formView }}"
    objectInstance="{{ objectInstance }}"
    formName="App\\Form\\Type\\ItemType"
    formPath="{{ path('app_item_edit', {'id': objectInstance.id}) }}"
    closeRedirectUrl="{{ path('app_item_list') }}"
/>
```

| Prop                 | Type                     | Live | Default                         | Use                                                            |
|----------------------|--------------------------|------|---------------------------------|----------------------------------------------------------------|
| window props         |                          | yes  |                                 | All the props of `AbstractWindow`, redeclared as LiveProps      |
| `objectId`           | `?string`                | yes  | `null`                          | Identifier of the edited object, not written in the page URL   |
| `formName`           | `?class-string`          | yes  | `null`                          | Form type, used to build the form when `formView` is not given |
| `formPath`           | `string`                 | yes  | `''`                            | `action` of the form, and the `originalPath` of the re-renders |
| `hidden`             | `bool`                   | yes (writable) | `true`                | Adds `d-none`; set `hidden="0"` on a full page                 |
| `isLive`             | `bool`                   | yes  | `true`                          | Modal driven by Stimulus, or full page                         |
| `formTheme`          | `?string`                | yes  | `teknoo_east_ux.form_theme`     | Form theme applied to the form; none when empty                |
| `originalPath`       | `?string`                | yes  | `formPath`                      | From East Foundation's `LiveTrait`, always derived from `formPath` |
| `formView`           | `?FormView`              | no   | `null`                          | View parameter of `RenderForm`, copied by the East bridge      |
| `objectInstance`     | `object\|string\|null`   | no   | `null`                          | View parameter of the recipes, copied by the East bridge       |

- `#[PostMount] postMount()` builds `formView` from `formName` and `objectInstance` when `formView` is null and
  `objectInstance` is set, and copies `formPath` into `originalPath`. `__invoke()`, the default action, calls it again
  on each live render.
- `#[LiveAction] close()` sets `hidden`, `#[LiveAction] refresh()` calls `postMount()`, because a Live action replaces
  `__invoke()`. `hasSubForms()` tells whether a child of the form is compound.
- Rendering: compound children (embedded form types) each get a `<fieldset class="east-ux-fieldset">` titled with
  their label (translated in the default domain), the simple children are grouped in a first fieldset titled
  `teknoo.east.ux.form_window.fieldset.main`, hidden fields go to `form_rest()`, and the errors of the form itself
  are rendered above the fieldsets. Without compound child, the form is rendered with `form_widget()`. The window
  gets `form-window-wide` when it has sub-forms, `form-fixed` when it is draggable and closable, `d-none` while
  hidden.
- The `<form>` has `data-form-window-target="form"`, `data-action="submit->form-window#submit"` and
  `data-skip-morph` (its values are replaced, not morphed, on a re-render); validation errors returned by the server
  in a 400 or a 422 are written in the `data-form-window-target="errors"` element.
- A form refused by the server (`formView.vars.submitted` true and `formView.vars.valid` false) gets the marker
  `data-form-window-invalid`, also for the errors of the form itself (an unknown field, a CSRF token), which put no
  `aria-invalid` on a field. East Common answers 200 with the page of `formPath` after an edition and when it refuses
  the form: `form-window` reads this marker on the returned page to keep the window open with the errors
  ([stimulus.md](stimulus.md#form-window)). So the page of `formPath` must give `formView="{{ formView }}"` to its
  `FormWindow`: without it, `postMount()` builds a new form, not submitted, and the errors are lost.

## ListWindow

```twig
{# Template of an East Common list route: `objectsCollection`, `pageCount` and `page` are its view parameters #}
<twig:ListWindow
    title="{{ 'app.item.title.list'|trans }}"
    objectsCollection="{{ objectsCollection }}"
    pageCount="{{ pageCount }}"
    page="{{ page }}"
    itemComponent="ItemRow"
    tableHeaders="{{ ['app.item.table.name', 'app.item.table.actions'] }}"
    searchFormName="App\\Form\\Type\\ItemSearchType"
    newFormRoute="app_item_new"
    newFormName="App\\Form\\Type\\ItemType"
    newButtonLabel="app.item.action.new"
    closeAriaLabel="{{ 'app.aria.close'|trans }}"
/>
```

| Prop                | Type             | Live | Default | Use                                                                         |
|---------------------|------------------|------|---------|-----------------------------------------------------------------------------|
| window props        |                  | yes  |         | All the props of `AbstractWindow`, redeclared as LiveProps |
| `title`             | `string`         | yes (writable) | `''` | A window opened again takes the title of the link that opens it |
| `objectsCollection` | `iterable<object>` | no | `[]`    | View parameter of `RenderList`, copied by the East bridge                   |
| `pageCount`         | `int`            | no   | `0`     | View parameter of `RenderList`; the pagination is rendered when it is above 1 |
| `page`              | `int`            | yes (writable, `url: true`) | `1` | Current page, updated by the `Pagination` buttons; bound to the URL (`?page=`) only when the window is not floating |
| `floating`          | `bool`           | yes  | `false` | The window floats over the page (`window-floating`), for a window loaded by the component renderer |
| `hidden`            | `bool`           | yes (writable) | `false` | The window is rendered hidden (`d-none`) until it is opened by `window:open` |
| `itemComponent`     | `string`         | yes  | `''`    | Component rendering a row, given `object` (usually an anonymous component)  |
| `tableHeaders`      | `array<string>`  | yes  | `[]`    | Translation keys of the headers, translated in the default domain          |
| `searchFormName`    | `?class-string`  | yes  | `null`  | Form type of the search form; no search form when empty                    |
| `newFormRoute`      | `string`         | yes  | `''`    | Route of the creation recipe; the "New" button is rendered only when set    |
| `newFormRouteParameters` | `array<string, string\|int>` | yes | `[]` | Parameters of `newFormRoute`, for a list whose new object belongs to another one |
| `newFormName`       | `string`         | yes  | `''`    | Form type of the window opened by the "New" button |
| `newButtonLabel`    | `string`         | yes  | `''`    | Translation key (default domain) of the "New" button; `teknoo.east.ux.list_window.action.new` when empty |
| `newFormTitle`      | `string`         | yes  | `''`    | Translation key (default domain) of the title of the opened window; the button label when empty |
| `originalPath`      | `?string`        | yes  | current path | From `LiveTrait`: the route whose recipe re-renders the list           |

- The search form is built by `ComponentWithFormTrait` (`instantiateForm()`), rendered with the Bootstrap 5 form theme
  and submitted with `data-action="live#action:prevent"` and `data-live-action-param="save"`: the trait resubmits it
  on the re-render, and East Common's `SearchFormLoader` replays it from the live payload in the recipe. Without
  `searchFormName`, the trait still needs a form: an empty one is used and never rendered (`hasSearchForm()`). A
  `searchFormName` that is not a class throws a `LogicException`.
- The "New" button carries the `form-window-dynamic-loader` controller with the URL of the component renderer
  (`path('_teknoo_east_ux_component_render')`: the application must import the bundle's routes), the window id
  `<windowId>-new-object-form` (`new-object-form` when `windowId` is empty), `formPath` =
  `path(newFormRoute, newFormRouteParameters)` and `formName` = `newFormName`; the opened window gets the
  `closeAriaLabel` of the list. Two list windows of a page
  with their own `windowId` open two distinct windows.
- The window renders the `ConfirmModal` `delete-confirm-modal` used by the `delete-item` controller of the rows, which
  looks for it first in its own window: each list window of a page uses its own modal.
- The root element gets `data-controller="list-window-refresh window-close[ window-drag]"` (merged with `live`),
  `data-form-window` and `data-window-close-redirect-url-value`, as `Window`, plus `data-east-ux-title-writable`:
  `list-window-refresh` re-renders the list on the `list-window:refresh` event and opens the window on `window:open`,
  with the title that the event carries, `window-close` handles the close button, `window-drag` the title bar of a
  draggable window.
- A window in a page fills the height of its container (`h-100`). A floating window (`floating`) gets the class
  `window-floating` instead: it is fixed over the page, under the menu bar, and brought to the front by `window-drag`
  ([theming.md](theming.md#floating-windows)), so it should be `draggable`. Its page is not bound to the URL: the
  `modifyPage()` modifier of the LiveProp `page` removes its URL mapping, so its pagination never changes the URL of
  the page holding it (`modifyPage()` returns the modified LiveProp, a contract of Symfony UX).
- A hidden window (`hidden`) gets the class `d-none`. `window:open` shows it: `list-window-refresh` sets `hidden` to
  `false` and re-renders the window, which loads its list from the recipe of `originalPath`
  ([stimulus.md](stimulus.md#list-window-refresh)).
- A floating window is loadable by the component renderer, which validates its props with
  `ListWindowPropsValidator`: `windowId`, `originalPath` (the path of the list recipe), `itemComponent` and `floating`
  (`true`) are required; `closeRedirectUrl`, the view parameters of the recipes (`objectsCollection`, `pageCount`,
  ...) and the LiveProps of the search form (`formValues`, ...) are refused; `searchFormName` is accepted, see the
  Security part of [live-components.md](live-components.md#dynamic-windows).
- Helpers: `hasObjects()`, `hasPagination()`, `hasSearchForm()`, `getCurrentRequest()`.
- Blocks: `search_form`, `search_form_container_classes`, `objects_list`, `pagination`, `confirm_modals` (in
  `window_modals`), plus those of `Window`.

## ObjectWindow

A window showing one object, through the component named by `contentComponent`, which gets the object in its prop
`object` (usually an anonymous component of the application). It is the window of the page of an object, and the
floating window that the links of the rows of a list open over the page, loaded by the component renderer.

```twig
{# Template of the route of the page of an object: `objectInstance` is its view parameter #}
<twig:ObjectWindow
    title="{{ 'app.item.title.view'|trans }}"
    windowId="item-view-{{ objectInstance.id }}"
    closable="1"
    contentComponent="ItemView"
    objectInstance="{{ objectInstance }}"
    closeRedirectUrl="{{ path('app_item_list') }}"
/>
```

| Prop               | Type      | Live           | Default      | Use                                                 |
|--------------------|-----------|----------------|--------------|-----------------------------------------------------|
| window props       |           | yes            |              | `AbstractWindow` props, redeclared as LiveProps     |
| `title`            | `string`  | yes (writable) | `''`         | Takes the title of the link opening the window again |
| `hidden`           | `bool`    | yes (writable) | `false`      | Adds `d-none` until `window:open` opens the window  |
| `floating`         | `bool`    | yes            | `false`      | Floats over the page (`window-floating`)            |
| `contentComponent` | `string`  | yes            | `''`         | Component showing the object, given `object`        |
| `originalPath`     | `?string` | yes            | current path | From `LiveTrait`: the route loading the object      |
| `objectInstance`   | `?object` | no             | `null`       | View parameter, copied by the East bridge           |

- The object is loaded by the recipe of the route of `originalPath`, behind its access rules: East Common's
  `LiveComponentBuilder` copies it into the public property `objectInstance`, which is not a LiveProp. The template
  renders `component(contentComponent, {'object': objectInstance})` only when it is not null: it is null in a window
  loaded by the component renderer, and after a refusal, so the window is empty.
- The routes of the pages of an object answer `GET` and `POST`: the Live re-render of the window runs the recipe of
  the route of `originalPath` from a `POST`.
- `#[LiveAction] refresh()` does nothing (the recipe has already run again), `#[LiveAction] close()` sets `hidden`.
- The root element gets the classes and the controllers of a `ListWindow`: `window-floating` (or `h-100`), `d-none`
  while hidden, `data-controller="list-window-refresh window-close[ window-drag]"`, `data-form-window`,
  `data-east-ux-title-writable` and `data-window-close-redirect-url-value`. It has no Stimulus controller of its own:
  `list-window-refresh` opens it on `window:open` and re-renders it on `list-window:refresh`
  ([stimulus.md](stimulus.md#list-window-refresh)).
- The page of the object is the fallback of the links of the rows: it renders the same window, with the same
  `windowId`, in the page (`floating` false), closable towards its list with `closeRedirectUrl`.

A row of a list opens its object in a floating window with a link to the page of the object, carrying
`window-dynamic-loader` ([stimulus.md](stimulus.md#window-dynamic-loader)). Its `windowId` holds the id of the object:
with a fixed id, every row would open the first window again.

```twig
{# In the row of an object (`ItemRow`): one window for each object, named after its id #}
{% set props = {'windowId': 'item-view-' ~ object.id, 'floating': true, 'closable': true, 'draggable': true,
    'contentComponent': 'ItemView'} %}
<a href="{{ path('app_item_view', {'id': object.id}) }}"
   data-controller="window-dynamic-loader"
   data-window-dynamic-loader-url-value="{{ path('_teknoo_east_ux_component_render') }}"
   data-window-dynamic-loader-component-value="ObjectWindow"
   data-window-dynamic-loader-title-value="{{ 'app.item.title.view'|trans }}"
   data-window-dynamic-loader-props-value="{{ props|json_encode }}"
   data-action="click->window-dynamic-loader#open">{{ 'app.action.view'|trans }}</a>
```

The component renderer validates its props with `ObjectWindowPropsValidator`. No prop may be `null`, and invalid
props get a 400:

| Props                                          | Rule                                                             |
|------------------------------------------------|------------------------------------------------------------------|
| `windowId`, `originalPath`                     | Required, non-empty strings                                      |
| `contentComponent`                             | Required, one of the components of the configuration below       |
| `floating`                                     | Required, `true`: a window loaded by the renderer floats         |
| `title`, `closeAriaLabel`, `resizeAriaLabel`   | Optional strings                                                 |
| `closable`, `resizable`, `draggable`, `hidden` | Optional booleans                                                |
| Any other prop                                 | Refused: `objectInstance`, `windowReference`, `closeRedirectUrl` |

The components allowed in `contentComponent` are a whitelist, the key
`teknoo_east_ux.component_rendering.object_window.content_components`, empty by default: until the application fills
it, every `ObjectWindow` sent to the component renderer is refused. Accepting any known component would allow to nest a
window in the window, and end in an error of the server.

```yaml
# config/packages/teknoo_east_ux.yaml
teknoo_east_ux:
    component_rendering:
        object_window:
            content_components: ['ItemView']
```

## LoginWindow

```twig
<twig:LoginWindow title="{{ 'app.title.login'|trans }}" actionPath="{{ path('app_login_check') }}" />
```

| Prop          | Type     | Default          | Use                                                                  |
|---------------|----------|------------------|----------------------------------------------------------------------|
| window props  |          |                  |                                                                      |
| `actionPath`  | `string` | `''`             | `action` of the form (the `check_path` of `form_login`)              |
| `rememberMe`  | `bool`   | `true`           | Renders the `_remember_me` checkbox                                  |
| `csrfTokenId` | `string` | `'authenticate'` | Token id of the `_csrf_token` field; no field when empty             |

The form posts `_username`, `_password`, `_remember_me` and `_csrf_token`, the field names of Symfony's
`form_login`. The last username and the last authentication error come from Symfony's `AuthenticationUtils`; the error
is translated from its message key and data in the `security` domain, in `<div id="login-error" class="alert
alert-danger" role="alert">`: the id is a stable hook for the tests of the applications.

## MenuBar

```twig
<twig:MenuBar :user="app.user ? app.user.wrappedUser : null">
    <twig:block name="brand">
        <span class="app-logo"></span> {{ 'app.name'|trans }}
    </twig:block>
</twig:MenuBar>
```

- Prop `user`: an East Common user (`Teknoo\East\Common\Contracts\User\UserInterface`), or null: without user, no
  section is rendered. With East Common's Symfony users, it is the `wrappedUser` of the security user.
- The brand links to the route `teknoo_east_ux.home_route`, or to `/` when it is not configured. Its block `brand`
  renders `teknoo.east.ux.menu_bar.brand.title` by default.
- The `Location::TopLeft` sections are rendered on the left (block `left_sections`), the `Location::TopRight` ones on
  the right (block `right_sections`), as Bootstrap dropdowns. See [menu.md](menu.md) for the generators, the
  dividers, the buttons and the labels that are not translation keys.
- An entry with a route and a `MenuWindow` keeps its link (the fallback) and gets the `window-dynamic-loader`
  controller, merged with its own `data-controller` and `data-action`, and its values: the URL of the component
  renderer (`path('_teknoo_east_ux_component_render')`: the application must import the bundle's routes), the
  component, the title translated in the domain of the entry and the props in JSON (`{}` when empty). A click opens
  the window in the page ([menu.md](menu.md#entries-opening-a-window)).
- The `<nav>` carries the `leave-confirm` controller, merged with a `data-controller` and a `data-action` given to
  `<twig:MenuBar>`, and the component renders after it the `ConfirmModal` `leave-confirm-modal`: a link that does not
  open a window asks it before leaving a page where floating windows are shown ([menu.md](menu.md#rendering)). Render
  `<twig:MenuBar>` as a child of `<body>`, outside an element creating a stacking context.

## ObjectList

```twig
<twig:ObjectList objectsCollection="{{ objects }}" itemComponent="ItemRow" tableHeaders="{{ ['app.name'] }}" />

{# or with a block, which receives `object` #}
<twig:ObjectList objectsCollection="{{ objects }}">
    <twig:block name="list_item"><tr><td>{{ object.name }}</td></tr></twig:block>
</twig:ObjectList>
```

| Prop                | Type               | Default | Use                                                       |
|---------------------|--------------------|---------|-----------------------------------------------------------|
| `objectsCollection` | `iterable<object>` | `[]`    | Objects to list                                           |
| `itemComponent`     | `string`           | `''`    | Component rendered for each object, with the prop `object` |
| `tableHeaders`      | `array<string>`    | `[]`    | Translation keys of the headers (default domain); the last one is right-aligned |

When the collection is empty, an information alert renders `teknoo.east.ux.object_list.text.no_results`. Blocks:
`table_classes`, `table_attributes`, `table_header`, `tbody_attributes`, `list_items`, `list_item`,
`no_results_classes`, `no_results_attributes`.

An item component is usually an anonymous component of the application (`templates/components/anonymous/`), for
example:

```twig
{# templates/components/anonymous/ItemRow.html.twig #}
{% props object %}
<tr>
    <td>{{ object.name }}</td>
    <td class="text-end">
        <button type="button" class="btn btn-sm"
                data-controller="form-window-dynamic-loader"
                data-form-window-dynamic-loader-url-value="{{ path('_teknoo_east_ux_component_render') }}"
                data-form-window-dynamic-loader-window-id-value="item-{{ object.id }}"
                data-form-window-dynamic-loader-form-path-value="{{ path('app_item_edit', {'id': object.id}) }}"
                data-form-window-dynamic-loader-form-name-value="App\Form\Type\ItemType"
                data-form-window-dynamic-loader-object-id-value="{{ object.id }}"
                data-form-window-dynamic-loader-title-value="{{ object.name }}"
                data-action="click->form-window-dynamic-loader#open">{{ 'app.action.edit'|trans }}</button>
        <button type="button" class="btn btn-sm btn-danger"
                data-controller="delete-item"
                data-delete-item-url-value="{{ path('app_item_delete', {'id': object.id}) }}"
                data-delete-item-csrf-token-value="{{ csrf_token('app_delete_item') }}"
                data-delete-item-modal-id-value="delete-confirm-modal"
                data-action="click->delete-item#delete">{{ 'app.action.delete'|trans }}</button>
    </td>
</tr>
```

## Pagination

| Prop        | Type  | Default | Use                 |
|-------------|-------|---------|---------------------|
| `pageCount` | `int` | `0`     | Number of pages; nothing is rendered below 2 |
| `page`      | `int` | `1`     | Current page        |

The buttons use `data-model="page"` and `data-action="live#update"` with `data-value`: they update the `page` prop of
the enclosing Live Component (`ListWindow`), which is re-rendered by its recipe. `buildUrl(int $page)` returns the
query string of the current request with another page, for templates that prefer links. Blocks: `nav_classes`,
`nav_attributes`, `ul_classes`, `ul_attributes`.

## ConfirmModal

| Prop           | Type     | Default           |
|----------------|----------|-------------------|
| `modalId`      | `string` | `''`              |
| `title`        | `string` | `'Confirm'`       |
| `message`      | `string` | `'Are you sure?'` |
| `confirmText`  | `string` | `'Confirm'`       |
| `cancelText`   | `string` | `'Cancel'`        |
| `confirmClass` | `string` | `'btn-danger'`    |

A Bootstrap modal (`data-bs-backdrop="static"`) whose content is a window. Texts are props, already translated by the
caller. The confirm button carries `data-confirm-button`, which the `delete-item` and `leave-confirm` controllers
listen to.

## Card

| Prop              | Type     | Default | Use                                                       |
|-------------------|----------|---------|-----------------------------------------------------------|
| `title`           | `string` | `''`    |                                                           |
| `content`         | `string` | `''`    | Escaped, line breaks converted to `<br />`                |
| `contentIsHtml`   | `bool`   | `false` | Renders `content` as HTML (line breaks still converted): only for a trusted content |
| `leftActionPath`  | `string` | `''`    | Left link, rendered with `leftActionText` when both are set |
| `leftActionText`  | `string` | `''`    |                                                           |
| `rightActionPath` | `string` | `''`    | Right link, rendered with `rightActionText` when both are set |
| `rightActionText` | `string` | `''`    |                                                           |

## ThemeSwitcher

```twig
<twig:ThemeSwitcher class="ms-lg-3" />
```

| Prop        | Type   | Default | Use                                                     |
|-------------|--------|---------|---------------------------------------------------------|
| `showMode`  | `bool` | `true`  | Renders the buttons of the modes (Day, Night, Automatic) |
| `showStyle` | `bool` | `true`  | Renders the buttons of the styles (Classic, Modern)     |

Two groups of buttons handled by the `theme` Stimulus controller, which `east_ux_theme_attributes()` sets on `<html>`.
The buttons of the preference of the visitor (`ThemeService`) are pressed (`active`, `aria-pressed="true"`). The labels
are keys of the `east_ux` domain. It is rendered for anonymous visitors too. See [theme.md](theme.md).
