<?php

/*
 * East UX.
 *
 * LICENSE
 *
 * This source file is subject to the 3-Clause BSD license
 * it is available in LICENSE file at the root of this package
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to richard@teknoo.software so we can send you a copy immediately.
 *
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 *
 * @link        https://teknoo.software/east-collection/ux Project website
 *
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */

declare(strict_types=1);

namespace Teknoo\Tests\East\UX\Behat;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Teknoo\Tests\East\UX\Support\Fixtures\Form\Type\ItemType;
use Teknoo\East\UXBundle\Mercure\WindowMethodPublisher;
use Teknoo\Recipe\Promise\Promise;
use Teknoo\Tests\East\UX\Support\Fixtures\Kernel;
use Teknoo\Tests\East\UX\Support\Fixtures\Mercure\RecordingHub;
use Teknoo\Tests\East\UX\Support\Fixtures\Object\Item;
use Teknoo\Tests\East\UX\Support\Fixtures\Repository\ItemRepository;

use function array_map;
use function array_unique;
use function base64_decode;
use function explode;
use function is_array;
use function is_numeric;
use function json_decode;
use function json_encode;
use function parse_url;
use function rawurlencode;
use function str_contains;
use function str_replace;
use function strtr;
use function trim;

use const JSON_THROW_ON_ERROR;
use const PHP_URL_PATH;
use const PHP_URL_QUERY;

/**
 * Behat context of East UX: drives the test application (`Teknoo\Tests\East\UX\Support\Fixtures\Kernel`, also booted
 * by the kernel test) with HTTP requests, as a browser and the Stimulus controllers of East UX do: pages rendered by
 * East Common's recipes, Live Component re-renders (`POST /_components/<Name>` with the props of the rendered
 * component, re-routed by East Foundation to the recipe of `originalPath`) and requests to the component renderer
 * (`POST /component/render`), and the theme chosen by the visitor (`POST /east-ux/theme`, as the `theme` controller).
 *
 * A scenario uses one kernel, so the items it creates are kept between its requests, and the cookies of the
 * responses are sent back with the next requests, as a browser does (the session holds the theme of the visitor).
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
class FeatureContext implements Context
{
    private const string BASE_URL = 'https://localhost';

    /**
     * Passwords of the in-memory users of the test application
     */
    private const array PASSWORDS = [
        'user' => 'user-password',
        'admin' => 'admin-password',
    ];

    /**
     * Short names usable in the features for the form types
     */
    private const array FORM_TYPES = [
        'ItemType' => ItemType::class,
        'TextType' => TextType::class,
    ];

    private ?Kernel $kernel = null;

    /**
     * @var array<string, string>
     */
    private array $credentials = [];

    private ?Response $response = null;

    /**
     * @var array<string, string>
     */
    private array $cookies = [];

    /**
     * Props of the last rendered component, per component name, as `live_controller.js` reads them from the HTML
     *
     * @var array<string, array<string, mixed>>
     */
    private array $liveProps = [];

    private ?string $rememberedReferenceId = null;

    #[BeforeScenario]
    public function clean(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
        $this->credentials = [];
        $this->response = null;
        $this->cookies = [];
        $this->liveProps = [];
        $this->rememberedReferenceId = null;
    }

    #[AfterScenario]
    public function shutdownKernel(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    private function getKernel(): Kernel
    {
        Assert::assertInstanceOf(Kernel::class, $this->kernel, 'The application is not started');

        return $this->kernel;
    }

    private function getResponse(): Response
    {
        Assert::assertInstanceOf(Response::class, $this->response, 'No request was sent');

        return $this->response;
    }

    private function getCrawler(): Crawler
    {
        return new Crawler((string) $this->getResponse()->getContent());
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, string> $server
     */
    private function sendRequest(
        string $method,
        string $path,
        array $parameters = [],
        array $server = [],
        ?string $content = null,
    ): void {
        $request = Request::create(
            uri: self::BASE_URL . $path,
            method: $method,
            parameters: $parameters,
            cookies: $this->cookies,
            server: $this->credentials + $server,
            content: $content,
        );

        $kernel = $this->getKernel();
        $this->response = $kernel->handle($request);
        $kernel->terminate($request, $this->response);

        foreach ($this->response->headers->getCookies() as $cookie) {
            $this->cookies[$cookie->getName()] = (string) $cookie->getValue();
        }

        $this->rememberLiveProps();
    }

    private function rememberLiveProps(): void
    {
        $this->getCrawler()->filter('[data-live-name-value]')->each(
            function (Crawler $node): void {
                $props = json_decode((string) $node->attr('data-live-props-value'), true);
                if (is_array($props)) {
                    /** @var array<string, mixed> $props */
                    $this->liveProps[(string) $node->attr('data-live-name-value')] = $props;
                }
            }
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function getLiveProps(string $componentName): array
    {
        Assert::assertArrayHasKey(
            $componentName,
            $this->liveProps,
            "No live component $componentName was rendered",
        );

        return $this->liveProps[$componentName];
    }

    /**
     * Sends the request of `live_controller.js` for a re-render: a `POST` to the Live Component endpoint with the
     * props of the rendered component (checksum included) and the updated props, in the form field `data`.
     *
     * @param array<string, mixed> $updated
     */
    private function reRender(string $componentName, array $updated = []): void
    {
        $this->sendRequest(
            method: 'POST',
            path: '/_components/' . $componentName,
            parameters: [
                'data' => json_encode(
                    ['props' => $this->getLiveProps($componentName), 'updated' => (object) $updated],
                    JSON_THROW_ON_ERROR,
                ),
            ],
            server: [
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
                'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            ],
        );
    }

    /**
     * Sends the request of a loader of windows (the `form-window-dynamic-loader` Stimulus controller, ...) to the
     * component renderer.
     */
    private function callComponentRenderer(string $body): void
    {
        $this->sendRequest(
            method: 'POST',
            path: '/component/render',
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
            content: $body,
        );
    }

    private function convertPropValue(string $value): bool|int|string
    {
        return match (true) {
            'true' === $value => true,
            'false' === $value => false,
            is_numeric($value) => (int) $value,
            isset(self::FORM_TYPES[$value]) => self::FORM_TYPES[$value],
            default => $value,
        };
    }

    /**
     * @return list<string>
     */
    private function splitList(string $list): array
    {
        if ('' === trim($list)) {
            return [];
        }

        return array_map(trim(...), explode(',', $list));
    }

    private function findFormWindow(string $windowId): Crawler
    {
        $window = $this->getCrawler()->filter('div.window.form-window[data-form-window="' . $windowId . '"]');
        Assert::assertCount(1, $window, "The form window $windowId is not rendered");

        return $window;
    }

    private function findForm(string $name): Crawler
    {
        $form = $this->getCrawler()->filter('form[name="' . $name . '"]');
        Assert::assertCount(1, $form, "The form $name is not rendered once");

        return $form;
    }

    private function findFloatingListWindow(string $windowId): Crawler
    {
        $window = $this->getCrawler()->filter(
            'div.window.window-floating[data-live-name-value="ListWindow"][data-form-window="' . $windowId . '"]',
        );
        Assert::assertCount(1, $window, "The floating list window $windowId is not rendered");

        return $window;
    }

    /**
     * Props of a floating list window of the items, as a menu entry opening a window sends them to the component
     * renderer: the window props, the list props, `originalPath` (the route of the list recipe) and `hidden`
     *
     * @return array<string, mixed>
     */
    private function buildListWindowProps(string $windowId, string $title, string $path): array
    {
        return [
            'windowId' => $windowId,
            'originalPath' => $path,
            'itemComponent' => 'ItemRow',
            'floating' => true,
            'hidden' => true,
            'title' => $title,
            'closable' => true,
            'draggable' => true,
            'tableHeaders' => ['fixtures.items.name', 'fixtures.items.actions'],
            'newFormRoute' => 'fixtures_item_new',
            'newFormName' => ItemType::class,
            'newButtonLabel' => 'fixtures.items.new',
        ];
    }

    /**
     * The link of an entry of a section of the menu bar of the current page
     */
    private function findMenuEntry(string $section, string $entry): Crawler
    {
        $sections = $this->getCrawler()->filter('nav.navbar li.nav-item.dropdown')->reduce(
            static fn (Crawler $item): bool => $item->filter('a.dropdown-toggle')->text() === $section,
        );
        Assert::assertCount(1, $sections, "The section $section is not rendered once");

        $link = $sections->filter('ul.dropdown-menu > li > a.dropdown-item')->reduce(
            static fn (Crawler $link): bool => $link->text() === $entry,
        );
        Assert::assertCount(1, $link, "The entry $entry of the section $section is not a link rendered once");

        return $link;
    }

    /**
     * The link of an icon of the desktop of the current page, found by its label
     */
    private function findDesktopIcon(string $icon): Crawler
    {
        $link = $this->getCrawler()->filter('nav.desktop-icons li.desktop-icons-cell > a.desktop-icon')->reduce(
            static fn (Crawler $link): bool => $link->filter('.desktop-icon-label')->text() === $icon,
        );
        Assert::assertCount(1, $link, "The icon $icon is not a link rendered once on the desktop");

        return $link;
    }

    /**
     * @param array<string, mixed> $props
     */
    private function callComponentRendererForAListWindow(array $props): void
    {
        $this->callComponentRenderer(
            (string) json_encode(['component' => 'ListWindow', 'props' => $props], JSON_THROW_ON_ERROR),
        );
    }

    #[Given('a Symfony application with East UX')]
    public function aSymfonyApplicationWithEastUx(): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();
    }

    #[Given(':count items in the application')]
    public function itemsInTheApplication(int $count): void
    {
        $repository = $this->getKernel()->getContainer()->get(ItemRepository::class);
        Assert::assertInstanceOf(ItemRepository::class, $repository);

        for ($index = 1; $index <= $count; ++$index) {
            $repository->add(new Item(name: "Item $index"));
        }
    }

    #[Given('I am authenticated as :username')]
    public function iAmAuthenticatedAs(string $username): void
    {
        Assert::assertArrayHasKey($username, self::PASSWORDS);

        $this->credentials = [
            'PHP_AUTH_USER' => $username,
            'PHP_AUTH_PW' => self::PASSWORDS[$username],
        ];
    }

    #[Given('I am not authenticated')]
    public function iAmNotAuthenticated(): void
    {
        $this->credentials = [];
    }

    #[When('I open the page :path')]
    public function iOpenThePage(string $path): void
    {
        $this->sendRequest('GET', $path);
    }

    #[When('I submit the form of the page :path with the name :name')]
    public function iSubmitTheFormOfThePageWithTheName(string $path, string $name): void
    {
        $this->sendRequest('POST', $path, ['item' => ['name' => $name]]);
    }

    /**
     * A valid name and a field unknown to the form: only the form itself is refused (no field error)
     */
    #[When('I submit the form of the page :path with an unknown field')]
    public function iSubmitTheFormOfThePageWithAnUnknownField(string $path): void
    {
        $this->sendRequest('POST', $path, ['item' => ['name' => 'Named item', 'unknown' => 'A value']]);
    }

    #[When('the list window is re-rendered on the page :page')]
    public function theListWindowIsReRenderedOnThePage(int $page): void
    {
        $this->reRender('ListWindow', ['page' => $page]);
    }

    #[When('the form window is opened')]
    public function theFormWindowIsOpened(): void
    {
        // `form-window#open` re-renders the window (`component.render()`) before showing it
        $this->reRender('FormWindow');
    }

    #[When('the list window is opened')]
    public function theListWindowIsOpened(): void
    {
        // `list-window-refresh#open` sets `hidden` to false (`component.set()`), then re-renders the window
        $this->reRender('ListWindow', ['hidden' => false]);
    }

    #[When('the list window is opened again with the title :title')]
    public function theListWindowIsOpenedAgainWithTheTitle(string $title): void
    {
        // `list-window-refresh#open` also sets the title carried by `window:open`, then re-renders the window
        $this->reRender('ListWindow', ['title' => $title, 'hidden' => false]);
    }

    #[When('the component renderer is asked for a :component with the props:')]
    public function theComponentRendererIsAskedForAWithTheProps(string $component, TableNode $props): void
    {
        $values = [];
        foreach ($props->getRowsHash() as $name => $value) {
            Assert::assertIsString($value, "The prop $name must have one value");
            $values[(string) $name] = $this->convertPropValue($value);
        }

        $this->callComponentRenderer(
            (string) json_encode(['component' => $component, 'props' => $values], JSON_THROW_ON_ERROR),
        );
    }

    #[When('the component renderer is asked for a :component with the form :form on the path :path')]
    public function theComponentRendererIsAskedForAWithTheFormOnThePath(
        string $component,
        string $form,
        string $path,
    ): void {
        $this->callComponentRenderer(
            (string) json_encode(
                [
                    'component' => $component,
                    'props' => [
                        'windowId' => 'dynamic-window',
                        'formPath' => $path,
                        'formName' => self::FORM_TYPES[$form] ?? $form,
                        'title' => 'Dynamic window',
                        'hidden' => true,
                    ],
                ],
                JSON_THROW_ON_ERROR,
            ),
        );
    }

    #[When('the component renderer is asked for the list window :windowId titled :title of the path :path')]
    public function theComponentRendererIsAskedForTheListWindowTitledOfThePath(
        string $windowId,
        string $title,
        string $path,
    ): void {
        $this->callComponentRendererForAListWindow($this->buildListWindowProps($windowId, $title, $path));
    }

    #[When(
        'the component renderer is asked for the list window :windowId titled :title of the path :path with the prop '
        . ':prop set to :value'
    )]
    public function theComponentRendererIsAskedForTheListWindowTitledOfThePathWithThePropSetTo(
        string $windowId,
        string $title,
        string $path,
        string $prop,
        string $value,
    ): void {
        $props = $this->buildListWindowProps($windowId, $title, $path);
        $props[$prop] = $this->convertPropValue($value);

        $this->callComponentRendererForAListWindow($props);
    }

    #[When(
        'the component renderer is asked for the list window :windowId titled :title of the path :path with a new form '
        . 'on the route :route and the parameters:'
    )]
    public function theComponentRendererIsAskedForTheListWindowTitledOfThePathWithANewFormOnTheRoute(
        string $windowId,
        string $title,
        string $path,
        string $route,
        TableNode $parameters,
    ): void {
        $props = $this->buildListWindowProps($windowId, $title, $path);
        $props['newFormRoute'] = $route;
        $props['newFormRouteParameters'] = $parameters->getRowsHash();

        $this->callComponentRendererForAListWindow($props);
    }

    #[When(
        'the component renderer is asked for the list window :windowId titled :title of the path :path without the '
        . 'prop :prop'
    )]
    public function theComponentRendererIsAskedForTheListWindowTitledOfThePathWithoutTheProp(
        string $windowId,
        string $title,
        string $path,
        string $prop,
    ): void {
        $props = $this->buildListWindowProps($windowId, $title, $path);
        unset($props[$prop]);

        $this->callComponentRendererForAListWindow($props);
    }

    /**
     * Sends the request of the `window-dynamic-loader` Stimulus controller of an entry of the menu bar of the current
     * page: the props of the link, `originalPath` (the path and the query of its href), `hidden` and its title
     */
    #[When('the component renderer is asked for the window of the entry :entry of the section :section')]
    public function theComponentRendererIsAskedForTheWindowOfTheEntryOfTheSection(string $entry, string $section): void
    {
        $this->askTheComponentRendererForTheWindowOfTheLink($this->findMenuEntry($section, $entry), $entry);
    }

    /**
     * The same request for an icon of the desktop of the current page: it carries the same attributes as an entry
     */
    #[When('the component renderer is asked for the window of the icon :icon of the desktop')]
    public function theComponentRendererIsAskedForTheWindowOfTheIconOfTheDesktop(string $icon): void
    {
        $this->askTheComponentRendererForTheWindowOfTheLink($this->findDesktopIcon($icon), $icon);
    }

    private function askTheComponentRendererForTheWindowOfTheLink(Crawler $link, string $entry): void
    {
        $props = json_decode(
            (string) $link->attr('data-window-dynamic-loader-props-value'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        Assert::assertIsArray($props, "The props of the entry $entry must be a JSON object");

        $href = (string) $link->attr('href');
        $originalPath = (string) parse_url($href, PHP_URL_PATH);
        $query = (string) parse_url($href, PHP_URL_QUERY);
        if ('' !== $query) {
            $originalPath .= '?' . $query;
        }

        $props['originalPath'] = $originalPath;
        $props['hidden'] = true;

        $title = (string) $link->attr('data-window-dynamic-loader-title-value');
        if ('' !== $title) {
            $props['title'] = $title;
        }

        $this->callComponentRenderer(
            (string) json_encode(
                [
                    'component' => (string) $link->attr('data-window-dynamic-loader-component-value'),
                    'props' => $props,
                ],
                JSON_THROW_ON_ERROR,
            ),
        );
    }

    #[When('the component renderer receives the body :body')]
    public function theComponentRendererReceivesTheBody(string $body): void
    {
        $this->callComponentRenderer($body);
    }

    #[Then('the response status must be :status')]
    public function theResponseStatusMustBe(int $status): void
    {
        Assert::assertSame($status, $this->getResponse()->getStatusCode());
    }

    #[Then('the client must be redirected to :path')]
    public function theClientMustBeRedirectedTo(string $path): void
    {
        $response = $this->getResponse();
        Assert::assertSame(302, $response->getStatusCode());
        Assert::assertSame($path, parse_url((string) $response->headers->get('location'), PHP_URL_PATH));
    }

    #[Then('the list window must show the items :names')]
    public function theListWindowMustShowTheItems(string $names): void
    {
        $listWindow = $this->getCrawler()->filter('div.window[data-live-name-value="ListWindow"]');
        Assert::assertCount(1, $listWindow);

        Assert::assertSame(
            $this->splitList($names),
            $listWindow->filter('tr.item-row .item-name')->each(static fn (Crawler $cell): string => $cell->text()),
        );
    }

    #[Then('the list window must be on the page :page of :pageCount')]
    public function theListWindowMustBeOnThePageOf(int $page, int $pageCount): void
    {
        $crawler = $this->getCrawler();

        Assert::assertSame((string) $page, $crawler->filter('li.page-item.active button')->attr('data-value'));
        // Buttons of the page numbers, without the previous and next buttons
        Assert::assertCount(
            $pageCount,
            $crawler->filter('li.page-item button[data-model="page"]')->reduce(
                static fn (Crawler $button): bool => $button->text() === $button->attr('data-value'),
            ),
        );
        Assert::assertSame($page, $this->getLiveProps('ListWindow')['page'] ?? null);
    }

    /**
     * The window props of the list window come back with the re-rendered HTML only when they are LiveProps
     */
    #[Then('the list window :windowId must be titled :title')]
    public function theListWindowMustBeTitled(string $windowId, string $title): void
    {
        $listWindow = $this->getCrawler()->filter('div.window[data-live-name-value="ListWindow"]');
        Assert::assertCount(1, $listWindow);

        Assert::assertSame($windowId, $listWindow->attr('data-form-window'));
        Assert::assertSame($title, $listWindow->filter('.title-bar h1.title')->text());
    }

    #[Then('the close button of the list window :windowId must be labelled :label')]
    public function theCloseButtonOfTheListWindowMustBeLabelled(string $windowId, string $label): void
    {
        $listWindow = $this->getCrawler()->filter('div.window[data-live-name-value="ListWindow"]');
        Assert::assertCount(1, $listWindow);

        Assert::assertSame($windowId, $listWindow->attr('data-form-window'));
        Assert::assertSame($label, $listWindow->filter('.title-bar button.close')->attr('aria-label'));
    }

    #[Then('the window :windowId must be resizable')]
    public function theWindowMustBeResizable(string $windowId): void
    {
        $window = $this->getCrawler()->filter('div.window[data-form-window="' . $windowId . '"]');
        Assert::assertCount(1, $window);

        Assert::assertCount(1, $window->filter('.title-bar button.resize:not(.hidden)'));
        // The controller of the button and of the handles, one handle for each edge and each corner
        Assert::assertCount(1, $window->children('[data-controller="window-resize"]'));
        Assert::assertCount(8, $window->children('.window-resize')->children('[data-window-resize-edges]'));
    }

    #[Then('the window :windowId must not be resizable')]
    public function theWindowMustNotBeResizable(string $windowId): void
    {
        $window = $this->getCrawler()->filter('div.window[data-form-window="' . $windowId . '"]');
        Assert::assertCount(1, $window);

        Assert::assertCount(1, $window->filter('.title-bar button.resize.hidden'));
        Assert::assertCount(0, $window->filter('[data-controller~="window-resize"]'));
    }

    #[Then('the list window :windowId must be hidden and floating')]
    public function theListWindowMustBeHiddenAndFloating(string $windowId): void
    {
        $window = $this->findFloatingListWindow($windowId);

        Assert::assertStringContainsString('d-none', (string) $window->attr('class'));
        // `list-window-refresh` opens the window on `window:open`
        Assert::assertSame('list-window-refresh window-close window-drag live', $window->attr('data-controller'));
        Assert::assertTrue($this->getLiveProps('ListWindow')['floating'] ?? null);
        Assert::assertTrue($this->getLiveProps('ListWindow')['hidden'] ?? null);
    }

    #[Then('the list window :windowId must be shown and floating')]
    public function theListWindowMustBeShownAndFloating(string $windowId): void
    {
        $window = $this->findFloatingListWindow($windowId);

        Assert::assertStringNotContainsString('d-none', (string) $window->attr('class'));
        Assert::assertTrue($this->getLiveProps('ListWindow')['floating'] ?? null);
        Assert::assertFalse($this->getLiveProps('ListWindow')['hidden'] ?? null);
    }

    /**
     * The page of a floating list window is not mapped in the URL of the page holding it (`modifyPage()`)
     */
    #[Then('the page of the list window must not be bound to the URL')]
    public function thePageOfTheListWindowMustNotBeBoundToTheUrl(): void
    {
        $listWindow = $this->getCrawler()->filter('div.window[data-live-name-value="ListWindow"]');
        Assert::assertCount(1, $listWindow);

        Assert::assertNull($listWindow->attr('data-live-query-mapping-value'));
    }

    #[Then('the :component must be re-rendered by the route :path')]
    public function theMustBeReRenderedByTheRoute(string $component, string $path): void
    {
        $props = $this->getLiveProps($component);

        Assert::assertSame($path, $props['originalPath'] ?? null);
        Assert::assertArrayHasKey('@checksum', $props);
    }

    #[Then('the list window must provide the delete confirmation modal')]
    public function theListWindowMustProvideTheDeleteConfirmationModal(): void
    {
        Assert::assertCount(1, $this->getCrawler()->filter('#delete-confirm-modal [data-confirm-button]'));
    }

    #[Then('the list window must provide a button opening the form window of :path')]
    public function theListWindowMustProvideAButtonOpeningTheFormWindowOf(string $path): void
    {
        $button = $this->getCrawler()->filter(
            'button[data-controller="form-window-dynamic-loader"][data-form-window-dynamic-loader-form-path-value="'
            . $path . '"]',
        );

        Assert::assertCount(1, $button);
        Assert::assertSame('/component/render', $button->attr('data-form-window-dynamic-loader-url-value'));
        Assert::assertSame('click->form-window-dynamic-loader#open', $button->attr('data-action'));
    }

    #[Then('the list window must provide a button opening the form window :windowId of :path')]
    public function theListWindowMustProvideAButtonOpeningTheFormWindowIdOf(string $windowId, string $path): void
    {
        $button = $this->getCrawler()->filter(
            'button[data-controller="form-window-dynamic-loader"][data-form-window-dynamic-loader-form-path-value="'
            . $path . '"]',
        );

        Assert::assertCount(1, $button);
        Assert::assertSame($windowId, $button->attr('data-form-window-dynamic-loader-window-id-value'));
    }

    #[Then('the form window :windowId must be hidden and without form')]
    public function theFormWindowMustBeHiddenAndWithoutForm(string $windowId): void
    {
        $window = $this->findFormWindow($windowId);

        Assert::assertStringContainsString('d-none', (string) $window->attr('class'));
        Assert::assertCount(0, $window->filter('form'));
    }

    #[Then('the form window :windowId must be live')]
    public function theFormWindowMustBeLive(string $windowId): void
    {
        $window = $this->findFormWindow($windowId);

        Assert::assertSame('form-window live', $window->attr('data-controller'));
        Assert::assertSame('/_components/FormWindow', $window->attr('data-live-url-value'));
        Assert::assertTrue($this->getLiveProps('FormWindow')['isLive'] ?? null);
    }

    #[Then('the form window :windowId must contain the field :field with the value :value posted to :action')]
    public function theFormWindowMustContainTheFieldWithTheValuePostedTo(
        string $windowId,
        string $field,
        string $value,
        string $action,
    ): void {
        $form = $this->findFormWindow($windowId)->filter('form');
        Assert::assertCount(1, $form);
        Assert::assertSame($action, $form->attr('action'));
        Assert::assertSame('submit->form-window#submit', $form->attr('data-action'));

        $input = $form->filter('input[name="' . $field . '"]');
        Assert::assertCount(1, $input);
        Assert::assertSame($value, (string) $input->attr('value'));
    }

    /**
     * The marker read by `form-window` on the page returned to its `fetch()`
     */
    #[Then('the form :name of the page must be marked invalid')]
    public function theFormOfThePageMustBeMarkedInvalid(string $name): void
    {
        Assert::assertSame('', $this->findForm($name)->attr('data-form-window-invalid'));
    }

    #[Then('the form :name of the page must not be marked invalid')]
    public function theFormOfThePageMustNotBeMarkedInvalid(string $name): void
    {
        Assert::assertNull($this->findForm($name)->attr('data-form-window-invalid'));
    }

    #[Then('the field :field of the form :name must be marked invalid')]
    public function theFieldOfTheFormMustBeMarkedInvalid(string $field, string $name): void
    {
        $input = $this->findForm($name)->filter('[name="' . $field . '"]');

        Assert::assertCount(1, $input);
        Assert::assertSame('true', $input->attr('aria-invalid'));
    }

    #[Then('the menu bar must link its brand to :path')]
    public function theMenuBarMustLinkItsBrandTo(string $path): void
    {
        Assert::assertSame($path, $this->getCrawler()->filter('nav.navbar a.navbar-brand')->attr('href'));
    }

    /**
     * The `leave-confirm` controller of the menu bar and its modal, rendered after the `<nav>`. The confirmation itself
     * is JavaScript, not run here
     */
    #[Then('the menu bar must carry the confirmation :title before leaving the page')]
    public function theMenuBarMustCarryTheConfirmationBeforeLeavingThePage(string $title): void
    {
        $menuBar = $this->getCrawler()->filter('nav.navbar');
        Assert::assertSame('leave-confirm', $menuBar->attr('data-controller'));
        Assert::assertSame('click->leave-confirm#confirm', $menuBar->attr('data-action'));

        $modal = $this->getCrawler()->filter(
            'nav.navbar + #' . $menuBar->attr('data-leave-confirm-modal-id-value') . '.modal',
        );
        Assert::assertCount(1, $modal);
        Assert::assertSame($title, $modal->filter('.title-bar h1.title')->text());
        Assert::assertCount(1, $modal->filter('[data-confirm-button]'));
    }

    #[Then('the menu bar must show on the :side the sections :sections')]
    public function theMenuBarMustShowOnTheTheSections(string $side, string $sections): void
    {
        $list = match ($side) {
            'left' => 'ul.navbar-nav.me-auto',
            'right' => 'ul.navbar-nav.ms-auto',
            default => Assert::fail("Unknown side $side"),
        };

        Assert::assertSame(
            $this->splitList($sections),
            $this->getCrawler()->filter($list . ' > li > a.dropdown-toggle')->each(
                static fn (Crawler $link): string => $link->text(),
            ),
        );
    }

    #[Then('the section :section of the menu bar must contain the entries :entries')]
    public function theSectionOfTheMenuBarMustContainTheEntries(string $section, string $entries): void
    {
        $sections = $this->getCrawler()->filter('nav.navbar li.nav-item.dropdown')->reduce(
            static fn (Crawler $item): bool => $item->filter('a.dropdown-toggle')->text() === $section,
        );
        Assert::assertCount(1, $sections, "The section $section is not rendered once");

        // A divider is written `---`, a button (an entry handled by a Stimulus controller) `<label> (button)`
        Assert::assertSame(
            $this->splitList($entries),
            $sections->filter('ul.dropdown-menu > li')->each(
                static fn (Crawler $entry): string => match (true) {
                    $entry->filter('hr.dropdown-divider')->count() > 0 => '---',
                    $entry->filter('button')->count() > 0 => $entry->text() . ' (button)',
                    default => $entry->text() . ' (' . $entry->filter('a')->attr('href') . ')',
                },
            ),
        );
    }

    /**
     * The link keeps its href (the fallback) and carries the `window-dynamic-loader` controller and its values
     */
    #[Then('the entry :entry of the section :section must open a :component window titled :title')]
    public function theEntryOfTheSectionMustOpenAWindowTitled(
        string $entry,
        string $section,
        string $component,
        string $title,
    ): void {
        $link = $this->findMenuEntry($section, $entry);

        Assert::assertNotEmpty($link->attr('href'));
        Assert::assertSame('window-dynamic-loader', $link->attr('data-controller'));
        Assert::assertSame('click->window-dynamic-loader#open', $link->attr('data-action'));
        Assert::assertSame('/component/render', $link->attr('data-window-dynamic-loader-url-value'));
        Assert::assertSame($component, $link->attr('data-window-dynamic-loader-component-value'));
        Assert::assertSame($title, $link->attr('data-window-dynamic-loader-title-value'));
        Assert::assertIsArray(
            json_decode((string) $link->attr('data-window-dynamic-loader-props-value'), true),
        );
    }

    #[Then('the entry :entry of the section :section must be a plain link')]
    public function theEntryOfTheSectionMustBeAPlainLink(string $entry, string $section): void
    {
        $link = $this->findMenuEntry($section, $entry);

        Assert::assertNotEmpty($link->attr('href'));
        Assert::assertNull($link->attr('data-controller'));
        Assert::assertNull($link->attr('data-action'));
    }

    /**
     * A button (an icon handled by a Stimulus controller) is written `<label> (button)`
     */
    #[Then('the desktop must show the icons :icons')]
    public function theDesktopMustShowTheIcons(string $icons): void
    {
        Assert::assertSame(
            $this->splitList($icons),
            $this->getCrawler()->filter('nav.desktop-icons li.desktop-icons-cell > .desktop-icon')->each(
                static fn (Crawler $icon): string => match ($icon->nodeName()) {
                    'button' => $icon->text() . ' (button)',
                    default => $icon->text() . ' (' . $icon->attr('href') . ')',
                },
            ),
        );
    }

    /**
     * The link keeps its href (the fallback) and carries the `window-dynamic-loader` controller and its values, as an
     * entry of the menu bar
     */
    #[Then('the icon :icon of the desktop must open a :component window titled :title')]
    public function theIconOfTheDesktopMustOpenAWindowTitled(string $icon, string $component, string $title): void
    {
        $link = $this->findDesktopIcon($icon);

        Assert::assertNotEmpty($link->attr('href'));
        Assert::assertSame('window-dynamic-loader', $link->attr('data-controller'));
        Assert::assertSame('click->window-dynamic-loader#open', $link->attr('data-action'));
        Assert::assertSame('/component/render', $link->attr('data-window-dynamic-loader-url-value'));
        Assert::assertSame($component, $link->attr('data-window-dynamic-loader-component-value'));
        Assert::assertSame($title, $link->attr('data-window-dynamic-loader-title-value'));
        Assert::assertIsArray(
            json_decode((string) $link->attr('data-window-dynamic-loader-props-value'), true),
        );
    }

    #[Then('the desktop must carry the confirmation of the modal of the menu bar before leaving the page')]
    public function theDesktopMustCarryTheConfirmationOfTheModalOfTheMenuBarBeforeLeavingThePage(): void
    {
        $desktop = $this->getCrawler()->filter('nav.desktop-icons');
        Assert::assertCount(1, $desktop);
        Assert::assertSame('leave-confirm', $desktop->attr('data-controller'));
        Assert::assertSame('click->leave-confirm#confirm', $desktop->attr('data-action'));

        // The modal is the one rendered after the menu bar
        $modalId = (string) $desktop->attr('data-leave-confirm-modal-id-value');
        Assert::assertCount(1, $this->getCrawler()->filter('nav.navbar + #' . $modalId . '.modal'));
    }

    #[When('I choose the theme :body')]
    public function iChooseTheTheme(string $body): void
    {
        $this->iSendTheThemeAs($body, 'application/json');
    }

    /**
     * Sends the request of the `theme` Stimulus controller, with another content type to check the refusals
     */
    #[When('I send the theme :body as :contentType')]
    public function iSendTheThemeAs(string $body, string $contentType): void
    {
        $this->sendRequest(
            method: 'POST',
            path: '/east-ux/theme',
            server: ['CONTENT_TYPE' => $contentType, 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'],
            content: $body,
        );
    }

    #[Then('the page must be rendered with the style :style and the mode :mode')]
    public function thePageMustBeRenderedWithTheStyleAndTheMode(string $style, string $mode): void
    {
        $html = $this->getCrawler()->filter('html');

        Assert::assertSame('theme', $html->attr('data-controller'));
        Assert::assertSame($style, $html->attr('data-theme-style-value'));
        Assert::assertSame($mode, $html->attr('data-theme-mode-value'));
    }

    /**
     * An empty Bootstrap theme means no `data-bs-theme` attribute (set by the browser in the auto mode)
     */
    #[Then('the page must have the classes :classes and the Bootstrap theme :theme')]
    public function thePageMustHaveTheClassesAndTheBootstrapTheme(string $classes, string $theme): void
    {
        $html = $this->getCrawler()->filter('html');

        Assert::assertSame($classes, trim((string) $html->attr('class')));
        Assert::assertSame('' === $theme ? null : $theme, $html->attr('data-bs-theme'));
    }

    #[Then('the choice of the theme must be sent to :url')]
    public function theChoiceOfTheThemeMustBeSentTo(string $url): void
    {
        Assert::assertSame($url, $this->getCrawler()->filter('html')->attr('data-theme-url-value'));
    }

    #[Then('the theme switcher must press the buttons :labels')]
    public function theThemeSwitcherMustPressTheButtons(string $labels): void
    {
        Assert::assertSame(
            $this->splitList($labels),
            $this->getCrawler()->filter('#theme-switcher button[aria-pressed="true"]')->each(
                static fn (Crawler $button): string => $button->text(),
            ),
        );
    }

    #[Then('the menu bar must escape the label :label')]
    public function theMenuBarMustEscapeTheLabel(string $label): void
    {
        $escaped = str_replace(['<', '>'], ['&lt;', '&gt;'], $label);

        Assert::assertStringContainsString($escaped, (string) $this->getCrawler()->filter('nav.navbar')->html());
    }

    /**
     * Sends the request of `live_controller.js` for an action: the same request as a re-render, on the path of the
     * action. `component.action()` is what the `window-reference` controller calls for a message of the hub.
     */
    private function callLiveAction(string $componentName, string $action): void
    {
        $this->sendRequest(
            method: 'POST',
            path: '/_components/' . $componentName . '/' . $action,
            parameters: [
                'data' => json_encode(
                    ['props' => $this->getLiveProps($componentName), 'updated' => (object) []],
                    JSON_THROW_ON_ERROR,
                ),
            ],
            server: [
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
                'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            ],
        );
    }

    private function getReferenceId(string $componentName): string
    {
        $reference = $this->getLiveProps($componentName)['windowReference'] ?? null;
        Assert::assertIsArray($reference);
        Assert::assertIsString($reference['id'] ?? null);

        return $reference['id'];
    }

    private function findLiveComponent(string $componentName): Crawler
    {
        $component = $this->getCrawler()->filter('[data-live-name-value="' . $componentName . '"]');
        Assert::assertCount(1, $component);

        return $component;
    }

    private function getRecordingHub(): RecordingHub
    {
        $hub = $this->getKernel()->getContainer()->get(RecordingHub::class);
        Assert::assertInstanceOf(RecordingHub::class, $hub);

        return $hub;
    }

    #[When('the item :name is added to the application')]
    public function theItemIsAddedToTheApplication(string $name): void
    {
        $repository = $this->getKernel()->getContainer()->get(ItemRepository::class);
        Assert::assertInstanceOf(ItemRepository::class, $repository);

        $repository->add(new Item(name: $name));
    }

    #[When('I remember the reference of the :component')]
    public function iRememberTheReferenceOfThe(string $component): void
    {
        $this->rememberedReferenceId = $this->getReferenceId($component);
    }

    #[When('the method :method of the :component is called')]
    public function theMethodOfTheIsCalled(string $method, string $component): void
    {
        $this->callLiveAction($component, $method);
    }

    #[When('the method :method is published on the reference of the :component')]
    public function theMethodIsPublishedOnTheReferenceOfThe(string $method, string $component): void
    {
        $this->sendRequest(
            method: 'GET',
            path: '/items/followed/publish/' . $this->getReferenceId($component) . '/' . $method,
        );
    }

    #[Then('the :component must subscribe to its Mercure topic')]
    public function theMustSubscribeToItsMercureTopic(string $component): void
    {
        $window = $this->findLiveComponent($component);

        Assert::assertContains('window-reference', explode(' ', (string) $window->attr('data-controller')));
        Assert::assertSame(
            'https://localhost/.well-known/mercure?match='
                . rawurlencode(WindowMethodPublisher::TOPIC_PREFIX . $this->getReferenceId($component)),
            $window->attr('data-window-reference-url-value'),
        );
    }

    #[Then('the :component must not subscribe to a Mercure topic')]
    public function theMustNotSubscribeToAMercureTopic(string $component): void
    {
        $window = $this->findLiveComponent($component);

        Assert::assertNotContains('window-reference', explode(' ', (string) $window->attr('data-controller')));
        Assert::assertNull($window->attr('data-window-reference-url-value'));
    }

    #[Then('the response must grant the topics of all the windows')]
    public function theResponseMustGrantTheTopicsOfAllTheWindows(): void
    {
        $value = null;
        foreach ($this->getResponse()->headers->getCookies() as $cookie) {
            if (str_contains($cookie->getName(), 'mercure')) {
                $value = (string) $cookie->getValue();
            }
        }

        Assert::assertIsString($value);

        $token = explode('.', $value);
        Assert::assertCount(3, $token);

        $claims = json_decode(
            (string) base64_decode(strtr($token[1], '-_', '+/')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        Assert::assertIsArray($claims);

        Assert::assertSame(
            [
                [
                    'type' => 'https://mercure.rocks/authorization-detail',
                    'actions' => ['subscribe'],
                    'topics' => [
                        ['match' => WindowMethodPublisher::TOPIC_PATTERN, 'match_type' => 'urlpattern'],
                    ],
                ],
            ],
            $claims['authorization_details'] ?? null,
        );
    }

    #[Then('the reference of the :component must not have changed')]
    public function theReferenceOfTheMustNotHaveChanged(string $component): void
    {
        Assert::assertNotNull($this->rememberedReferenceId);
        Assert::assertSame($this->rememberedReferenceId, $this->getReferenceId($component));
    }

    #[Then('the :component must be hidden')]
    public function theMustBeHidden(string $component): void
    {
        Assert::assertContains('d-none', explode(' ', (string) $this->findLiveComponent($component)->attr('class')));
    }

    #[Then('the :count windows of the page must have different Mercure topics')]
    public function theWindowsOfThePageMustHaveDifferentMercureTopics(int $count): void
    {
        $urls = $this->getCrawler()->filter('[data-window-reference-url-value]')->each(
            static fn (Crawler $window): string => (string) $window->attr('data-window-reference-url-value'),
        );

        Assert::assertCount($count, $urls);
        Assert::assertCount($count, array_unique($urls));
    }

    #[Then('the hub must have received the private method :method for the :component')]
    public function theHubMustHaveReceivedThePrivateMethodForThe(string $method, string $component): void
    {
        $updates = $this->getRecordingHub()->updates;
        Assert::assertCount(1, $updates);

        Assert::assertSame([WindowMethodPublisher::TOPIC_PREFIX . $this->getReferenceId($component)], $updates[0]->getTopics());
        Assert::assertSame($method, $updates[0]->getData());
        Assert::assertTrue($updates[0]->isPrivate());
    }

    #[Then('the hub must have received nothing')]
    public function theHubMustHaveReceivedNothing(): void
    {
        Assert::assertSame([], $this->getRecordingHub()->updates);
    }

    private function findObjectWindow(string $windowId): Crawler
    {
        $window = $this->getCrawler()->filter(
            'div.window[data-live-name-value="ObjectWindow"][data-form-window="' . $windowId . '"]',
        );
        Assert::assertCount(1, $window, "The object window $windowId is not rendered");

        return $window;
    }

    /**
     * The id of the item of this name, kept in memory by the test application
     */
    private function findItemId(string $name): string
    {
        $repository = $this->getKernel()->getContainer()->get(ItemRepository::class);
        Assert::assertInstanceOf(ItemRepository::class, $repository);

        $ids = [];
        /** @var Promise<iterable<Item>, mixed, mixed> $promise */
        $promise = new Promise(
            static function (iterable $items) use ($name, &$ids): void {
                foreach ($items as $item) {
                    if ($item instanceof Item && $name === $item->getName()) {
                        $ids[] = $item->getId();
                    }
                }
            },
        );
        $repository->findAll($promise);

        Assert::assertCount(1, $ids, "The item $name is not in the application once");

        return $ids[0];
    }

    /**
     * Props of a floating object window, as a link opening it sends them to the component renderer: the window props,
     * `originalPath` (the route of the recipe loading the object), `contentComponent` and `hidden`
     *
     * @return array<string, mixed>
     */
    private function buildObjectWindowProps(string $windowId, string $path): array
    {
        return [
            'windowId' => $windowId,
            'originalPath' => $path,
            'contentComponent' => 'ItemView',
            'floating' => true,
            'hidden' => true,
            'title' => 'View item',
            'closable' => true,
            'draggable' => true,
        ];
    }

    /**
     * @param array<string, mixed> $props
     */
    private function callComponentRendererForAnObjectWindow(array $props): void
    {
        $this->callComponentRenderer(
            (string) json_encode(['component' => 'ObjectWindow', 'props' => $props], JSON_THROW_ON_ERROR),
        );
    }

    #[When('the component renderer is asked for the object window :windowId of the item :name')]
    public function theComponentRendererIsAskedForTheObjectWindowOfTheItem(string $windowId, string $name): void
    {
        $this->callComponentRendererForAnObjectWindow(
            $this->buildObjectWindowProps($windowId, '/items/view/' . $this->findItemId($name)),
        );
    }

    #[When(
        'the component renderer is asked for the object window :windowId of the item :name with the prop :prop set to '
        . ':value'
    )]
    public function theComponentRendererIsAskedForTheObjectWindowOfTheItemWithThePropSetTo(
        string $windowId,
        string $name,
        string $prop,
        string $value,
    ): void {
        $props = $this->buildObjectWindowProps($windowId, '/items/view/' . $this->findItemId($name));
        $props[$prop] = $this->convertPropValue($value);

        $this->callComponentRendererForAnObjectWindow($props);
    }

    #[When('the component renderer is asked for the object window :windowId of the item :name without the prop :prop')]
    public function theComponentRendererIsAskedForTheObjectWindowOfTheItemWithoutTheProp(
        string $windowId,
        string $name,
        string $prop,
    ): void {
        $props = $this->buildObjectWindowProps($windowId, '/items/view/' . $this->findItemId($name));
        unset($props[$prop]);

        $this->callComponentRendererForAnObjectWindow($props);
    }

    #[When('the component renderer is asked for the object window :windowId of the path :path')]
    public function theComponentRendererIsAskedForTheObjectWindowOfThePath(string $windowId, string $path): void
    {
        $this->callComponentRendererForAnObjectWindow($this->buildObjectWindowProps($windowId, $path));
    }

    #[When('the object window is opened')]
    public function theObjectWindowIsOpened(): void
    {
        // `list-window-refresh#open` sets `hidden` to false (`component.set()`), then re-renders the window
        $this->reRender('ObjectWindow', ['hidden' => false]);
    }

    #[When('the object window is opened again with the title :title')]
    public function theObjectWindowIsOpenedAgainWithTheTitle(string $title): void
    {
        // `list-window-refresh#open` also sets the title carried by `window:open`, then re-renders the window
        $this->reRender('ObjectWindow', ['title' => $title, 'hidden' => false]);
    }

    #[Then('the object window :windowId must be titled :title')]
    public function theObjectWindowMustBeTitled(string $windowId, string $title): void
    {
        Assert::assertSame($title, $this->findObjectWindow($windowId)->filter('.title-bar h1.title')->text());
    }

    #[Then('the object window :windowId must be hidden and floating')]
    public function theObjectWindowMustBeHiddenAndFloating(string $windowId): void
    {
        $window = $this->findObjectWindow($windowId);

        $classes = explode(' ', (string) $window->attr('class'));
        Assert::assertContains('window-floating', $classes);
        Assert::assertContains('d-none', $classes);
        // `list-window-refresh` opens the window on `window:open`
        Assert::assertSame('list-window-refresh window-close window-drag live', $window->attr('data-controller'));
        Assert::assertTrue($this->getLiveProps('ObjectWindow')['floating'] ?? null);
        Assert::assertTrue($this->getLiveProps('ObjectWindow')['hidden'] ?? null);
    }

    #[Then('the object window :windowId must be shown and floating')]
    public function theObjectWindowMustBeShownAndFloating(string $windowId): void
    {
        $window = $this->findObjectWindow($windowId);

        $classes = explode(' ', (string) $window->attr('class'));
        Assert::assertContains('window-floating', $classes);
        Assert::assertNotContains('d-none', $classes);
        Assert::assertTrue($this->getLiveProps('ObjectWindow')['floating'] ?? null);
        Assert::assertFalse($this->getLiveProps('ObjectWindow')['hidden'] ?? null);
    }

    #[Then('the object window :windowId must be shown in the page')]
    public function theObjectWindowMustBeShownInThePage(string $windowId): void
    {
        $window = $this->findObjectWindow($windowId);

        $classes = explode(' ', (string) $window->attr('class'));
        Assert::assertContains('h-100', $classes);
        Assert::assertNotContains('window-floating', $classes);
        Assert::assertNotContains('d-none', $classes);
        Assert::assertFalse($this->getLiveProps('ObjectWindow')['floating'] ?? null);
        Assert::assertFalse($this->getLiveProps('ObjectWindow')['hidden'] ?? null);
    }

    /**
     * The content of the window is the content component, given the object loaded by the recipe
     */
    #[Then('the object window :windowId must show :text')]
    public function theObjectWindowMustShow(string $windowId, string $text): void
    {
        $pane = $this->findObjectWindow($windowId)->filter('.window-pane');
        Assert::assertCount(1, $pane);

        Assert::assertSame($text, $pane->text());
    }

    /**
     * No object without the recipe of `originalPath`: the window has no content
     */
    #[Then('the object window :windowId must be empty')]
    public function theObjectWindowMustBeEmpty(string $windowId): void
    {
        $pane = $this->findObjectWindow($windowId)->filter('.window-pane');
        Assert::assertCount(1, $pane);

        Assert::assertCount(0, $pane->children());
        Assert::assertSame('', $pane->text());
    }
}
