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

namespace Teknoo\East\UXBundle\Components;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Teknoo\East\UX\Contracts\Enum\Menu\Location;
use Teknoo\East\UX\Object\DTO\Menu\MenuItem;

/**
 * Twig component rendering a grid of icons, one cell for each item of the `Location::Desktop` sections that
 * `MenuService` builds from the menu generators of the application for the `user` prop. An icon is a menu item, so it
 * opens its window in the page like an entry of the menu bar (same `MenuWindow`, same `window-dynamic-loader`
 * controller). The sections only order the icons, their names are not rendered, and a divider is skipped. Without user,
 * no icon is rendered. Its `<nav>` carries the `leave-confirm` Stimulus controller, which uses the `ConfirmModal`
 * rendered by `MenuBar`, and follows the link without it.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
#[AsTwigComponent]
class DesktopIcons extends AbstractMenu
{
    /**
     * @return array<int, MenuItem>
     */
    public function getIcons(): array
    {
        $icons = [];
        foreach ($this->getItems(Location::Desktop) as $section) {
            foreach ($section->getItems() as $item) {
                if ($item->divider) {
                    continue;
                }

                $icons[] = $item;
            }
        }

        return $icons;
    }
}
