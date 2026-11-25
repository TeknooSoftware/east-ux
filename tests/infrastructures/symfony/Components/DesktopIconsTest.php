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

namespace Teknoo\Tests\East\UXBundle\Components;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Symfony\Bridge\Twig\Extension\RoutingExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\Twig\ComponentLexer;
use Teknoo\East\Common\Contracts\User\UserInterface;
use Teknoo\East\Common\Object\User;
use Teknoo\East\UX\Contracts\Menu\MenuGeneratorInterface;
use Teknoo\East\UX\Contracts\Enum\Menu\Location;
use Teknoo\East\UX\Object\DTO\Menu\MenuItem;
use Teknoo\East\UX\Object\DTO\Menu\MenuSection;
use Teknoo\East\UX\Object\DTO\Menu\MenuWindow;
use Teknoo\East\UX\Service\MenuService;
use Teknoo\East\UXBundle\Components\AbstractMenu;
use Teknoo\East\UXBundle\Components\DesktopIcons;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;

use function array_intersect;
use function array_map;
use function dirname;
use function get_object_vars;
use function preg_replace;
use function substr_count;
use function trim;

/**
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[CoversClass(DesktopIcons::class)]
#[CoversClass(AbstractMenu::class)]
class DesktopIconsTest extends TestCase
{
    /**
     * View parameters of the East recipes, assigned by East Common's `LiveComponentBuilder` to the component
     * properties of the same name.
     */
    private const array EAST_VIEW_PARAMETERS = [
        'error',
        'form',
        'formView',
        'isTranslatable',
        'objectInstance',
        'objectSaved',
        'objectsCollection',
        'objectViewKey',
        'page',
        'pageCount',
        'queryParams',
        'request',
        'searchForm',
    ];

    private function buildDesktopIcons(?MenuService $menuService = null): DesktopIcons
    {
        return new DesktopIcons($menuService ?? $this->createStub(MenuService::class));
    }

    /**
     * A menu service returning the sections for the desktop only
     *
     * @param array<int, MenuSection> $sections
     */
    private function buildMenuServiceWithSections(array $sections): MenuService
    {
        $menuService = $this->createStub(MenuService::class);
        $menuService->method('getMenuFor')->willReturnCallback(
            static fn (UserInterface $user, Location $location): array => match ($location) {
                Location::Desktop => $sections,
                default => [],
            }
        );

        return $menuService;
    }

    /**
     * Renders the template as Symfony UX does (`this`, `attributes` and the public props), with a translator
     * returning `<key>|<domain>` (`default` when no domain is passed). Spaces between tags are collapsed.
     */
    private function render(DesktopIcons $desktopIcons, ?UrlGeneratorInterface $urlGenerator = null): string
    {
        $filesystemLoader = new FilesystemLoader();
        $filesystemLoader->addPath(dirname(__DIR__, 4) . '/infrastructures/symfony/templates', 'TeknooEastUX');

        $twig = new Environment($filesystemLoader, ['strict_variables' => true, 'autoescape' => 'html']);
        $twig->setLexer(new ComponentLexer($twig));
        $escaper = $twig->getRuntime(EscaperRuntime::class);
        $escaper->addSafeClass(ComponentAttributes::class, ['html']);

        if (null === $urlGenerator) {
            $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
            $urlGenerator->method('generate')->willReturnCallback(
                static fn (string $name): string => '/' . $name
            );
        }

        $twig->addExtension(new RoutingExtension($urlGenerator));
        $twig->addExtension(
            new TranslationExtension(
                new class () implements TranslatorInterface {
                    /**
                     * @param array<string, mixed> $parameters
                     */
                    public function trans(
                        string $id,
                        array $parameters = [],
                        ?string $domain = null,
                        ?string $locale = null,
                    ): string {
                        return $id . '|' . ($domain ?? 'default');
                    }

                    public function getLocale(): string
                    {
                        return 'en';
                    }
                }
            )
        );

        $html = $twig->render(
            '@TeknooEastUX/components/DesktopIcons.html.twig',
            [
                'this' => $desktopIcons,
                'attributes' => new ComponentAttributes([], $escaper),
            ] + get_object_vars($desktopIcons),
        );

        return trim((string) preg_replace('/\s+/', ' ', $html));
    }

    public function testConstruct(): void
    {
        $this->assertInstanceOf(AbstractMenu::class, $this->buildDesktopIcons());
    }

    public function testIsAPlainTwigComponent(): void
    {
        $reflection = new ReflectionClass(DesktopIcons::class);

        $this->assertCount(1, $reflection->getAttributes(AsTwigComponent::class));
        $this->assertCount(0, $reflection->getAttributes(AsLiveComponent::class));
    }

    public function testDefaultUserIsNull(): void
    {
        $this->assertNull($this->buildDesktopIcons()->user);
    }

    public function testNoNonPublicPropertyIsNamedAsAnEastViewParameter(): void
    {
        $nonPublicProperties = array_map(
            static fn (ReflectionProperty $property): string => $property->getName(),
            (new ReflectionClass(DesktopIcons::class))->getProperties(
                ReflectionProperty::IS_PROTECTED | ReflectionProperty::IS_PRIVATE,
            ),
        );

        $this->assertSame([], array_intersect($nonPublicProperties, self::EAST_VIEW_PARAMETERS));
    }

    public function testGetIconsWithNullUser(): void
    {
        $menuService = $this->createMock(MenuService::class);
        $menuService->expects($this->never())->method('getMenuFor');

        $desktopIcons = $this->buildDesktopIcons($menuService);
        $desktopIcons->user = null;

        $this->assertSame([], $desktopIcons->getIcons());
    }

    public function testGetIconsAsksTheDesktopLocationOfTheUser(): void
    {
        $user = new User();

        $menuService = $this->createMock(MenuService::class);
        $menuService
            ->expects($this->once())
            ->method('getMenuFor')
            ->with($user, Location::Desktop)
            ->willReturn([]);

        $desktopIcons = $this->buildDesktopIcons($menuService);
        $desktopIcons->user = $user;

        $this->assertSame([], $desktopIcons->getIcons());
    }

    public function testGetIconsFollowsTheOrderOfTheSectionsAndSkipsTheDividers(): void
    {
        $first = new MenuItem(name: 'app.first', route: 'app_first');
        $second = new MenuItem(name: 'app.second', route: 'app_second');
        $third = new MenuItem(name: 'app.third', route: 'app_third');

        $one = new MenuSection(name: 'app.section.one', position: 1);
        $one->addItem($first);
        $one->addItem(new MenuItem(name: '', route: '', divider: true));
        $one->addItem($second);

        $two = new MenuSection(name: 'app.section.two', position: 2);
        $two->addItem($third);

        $desktopIcons = $this->buildDesktopIcons($this->buildMenuServiceWithSections([$one, $two]));
        $desktopIcons->user = new User();

        $this->assertSame([$first, $second, $third], $desktopIcons->getIcons());
    }

    public function testRenderWithoutUser(): void
    {
        $menuService = $this->createMock(MenuService::class);
        $menuService->expects($this->never())->method('getMenuFor');

        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects($this->never())->method('generate');

        $html = $this->render($this->buildDesktopIcons($menuService), $urlGenerator);

        $this->assertSame(
            '<nav class="desktop-icons" aria-label="teknoo.east.ux.desktop_icons.label|east_ux" '
            . 'data-controller="leave-confirm" data-action="click-&gt;leave-confirm#confirm" '
            . 'data-leave-confirm-modal-id-value="leave-confirm-modal"> <ul class="desktop-icons-grid"> </ul> </nav>',
            $html,
        );
    }

    public function testRenderLinksAndButtons(): void
    {
        $section = new MenuSection(name: 'app.section', position: 1);
        // A link with an icon, translated in the domain of the item, with the attributes of the item escaped
        $section->addItem(
            new MenuItem(
                name: 'app.users',
                route: 'app_users',
                icon: 'icon-users',
                attributes: ['title' => 'Users "all" <b>'],
                translationDomain: 'app_domain',
            )
        );
        // A raw label, without icon: the cell keeps its image to stay aligned with the others
        $section->addItem(new MenuItem(name: 'Notes <raw>', route: 'app_notes', rawLabel: true));
        // Without route, a button with its attributes
        $section->addItem(
            new MenuItem(name: 'app.theme', route: '', icon: 'icon-palette', attributes: ['data-action' => 'click->x#y'])
        );

        $desktopIcons = $this->buildDesktopIcons($this->buildMenuServiceWithSections([$section]));
        $desktopIcons->user = new User();

        $html = $this->render($desktopIcons);

        $this->assertStringContainsString(
            '<li class="desktop-icons-cell"><a class="desktop-icon" href="/app_users" '
            . 'title="Users &quot;all&quot; &lt;b&gt;">'
            . '<span class="menu-icon desktop-icon-image icon-users" aria-hidden="true"></span>'
            . '<span class="desktop-icon-label">app.users|app_domain</span></a></li>',
            $html,
        );
        $this->assertStringContainsString(
            '<li class="desktop-icons-cell"><a class="desktop-icon" href="/app_notes">'
            . '<span class="menu-icon desktop-icon-image" aria-hidden="true"></span>'
            . '<span class="desktop-icon-label">Notes &lt;raw&gt;</span></a></li>',
            $html,
        );
        $this->assertStringContainsString(
            '<li class="desktop-icons-cell"><button type="button" class="desktop-icon" data-action="click-&gt;x#y">'
            . '<span class="menu-icon desktop-icon-image icon-palette" aria-hidden="true"></span>'
            . '<span class="desktop-icon-label">app.theme|default</span></button></li>',
            $html,
        );
        $this->assertSame(3, substr_count($html, '<li class="desktop-icons-cell">'));
    }

    public function testRenderTheIconsOpeningAWindowLikeTheMenuBar(): void
    {
        $section = new MenuSection(name: 'app.section', position: 1);
        // A link with its own controller and action, a window translated in the domain of the item
        $section->addItem(
            new MenuItem(
                name: 'app.items',
                route: 'app_items',
                icon: 'icon-items',
                attributes: ['data-controller' => 'app-tracker', 'data-action' => 'click->app-tracker#track'],
                translationDomain: 'app_domain',
                window: new MenuWindow(
                    component: 'ListWindow',
                    title: 'app.item.title.list',
                    props: ['windowId' => 'items', 'floating' => true, 'closeAriaLabel' => 'app.close'],
                ),
            )
        );
        // A window without props
        $section->addItem(
            new MenuItem(
                name: 'app.settings',
                route: 'app_settings',
                window: new MenuWindow(component: 'FormWindow', title: 'app.settings'),
            )
        );
        // Without route, a window can not be opened: a button
        $section->addItem(
            new MenuItem(
                name: 'app.night',
                route: '',
                window: new MenuWindow(component: 'ListWindow', title: 'app.night', props: ['windowId' => 'x']),
            )
        );

        $desktopIcons = $this->buildDesktopIcons($this->buildMenuServiceWithSections([$section]));
        $desktopIcons->user = new User();

        $html = $this->render($desktopIcons);

        // The same attributes as an entry of the menu bar: the href stays the fallback, the controller and the action
        // are merged with those of the item, the ARIA label of the props is translated like the title
        $this->assertStringContainsString(
            '<a class="desktop-icon" href="/app_items" data-controller="app-tracker window-dynamic-loader" '
            . 'data-action="click-&gt;app-tracker#track click-&gt;window-dynamic-loader#open" '
            . 'data-window-dynamic-loader-url-value="/_teknoo_east_ux_component_render" '
            . 'data-window-dynamic-loader-component-value="ListWindow" '
            . 'data-window-dynamic-loader-title-value="app.item.title.list|app_domain" '
            . 'data-window-dynamic-loader-props-value="{&quot;windowId&quot;:&quot;items&quot;,'
            . '&quot;floating&quot;:true,&quot;closeAriaLabel&quot;:&quot;app.close|app_domain&quot;}">',
            $html,
        );
        // Empty props are an empty JSON object
        $this->assertStringContainsString(
            '<a class="desktop-icon" href="/app_settings" data-controller="window-dynamic-loader" '
            . 'data-action="click-&gt;window-dynamic-loader#open" '
            . 'data-window-dynamic-loader-url-value="/_teknoo_east_ux_component_render" '
            . 'data-window-dynamic-loader-component-value="FormWindow" '
            . 'data-window-dynamic-loader-title-value="app.settings|default" '
            . 'data-window-dynamic-loader-props-value="{}">',
            $html,
        );
        $this->assertStringContainsString('<button type="button" class="desktop-icon">', $html);

        // The `<nav>` (`leave-confirm`) and the two links opening a window
        $this->assertSame(3, substr_count($html, 'data-controller='));
        $this->assertSame(2, substr_count($html, 'data-window-dynamic-loader-url-value='));
    }

    public function testRenderWithMenuServiceAndGenerators(): void
    {
        $generator = $this->createStub(MenuGeneratorInterface::class);
        $generator->method('generate')->willReturnCallback(
            static function (MenuService $menuService, Location $location, UserInterface $user, array $roles): void {
                // A generator of the menu bar, which ignores the desktop
                if (Location::Desktop !== $location) {
                    $menuService->getSection(name: 'app.menu.tasks', location: $location)
                        ->addItem(new MenuItem(name: 'app.menu.word_count', route: 'app_word_count'));

                    return;
                }

                $menuService->getSection(name: 'app.desktop', location: $location)
                    ->addItem(new MenuItem(name: 'app.desktop.notes', route: 'app_notes', icon: 'icon-notes'));
            }
        );

        // The menu service identifies the user by its e-mail address
        $user = new User();
        $user->setFirstName('Jane');
        $user->setLastName('Doe');
        $user->setEmail('jane@example.com');

        $desktopIcons = $this->buildDesktopIcons(new MenuService([$generator]));
        $desktopIcons->user = $user;

        $html = $this->render($desktopIcons);

        $this->assertStringContainsString(
            '<li class="desktop-icons-cell"><a class="desktop-icon" href="/app_notes">'
            . '<span class="menu-icon desktop-icon-image icon-notes" aria-hidden="true"></span>'
            . '<span class="desktop-icon-label">app.desktop.notes|default</span></a></li>',
            $html,
        );
        $this->assertStringNotContainsString('app.menu.word_count', $html);
    }
}
