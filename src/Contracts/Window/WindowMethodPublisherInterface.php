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

namespace Teknoo\East\UX\Contracts\Window;

use Teknoo\East\UX\Object\DTO\Window\WindowReference;

/**
 * To ask an opened window to run one of the methods of its reference. Only the name of the method and its arguments
 * are sent, never business data: the window reads what it needs itself. A method missing from the reference is refused.
 *
 * @copyright   Copyright (c) EIRL Richard Déloge (https://deloge.io - richard@deloge.io)
 * @copyright   Copyright (c) SASU Teknoo Software (https://teknoo.software - contact@teknoo.software)
 * @license     http://teknoo.software/license/bsd-3         3-Clause BSD License
 * @author      Richard Déloge <richard@teknoo.software>
 */
interface WindowMethodPublisherInterface
{
    /**
     * @param array<string, mixed> $arguments the arguments of the Live action, JSON-serialisable, sent in the body of
     *     its Live request, where the recipe of the window reads them
     */
    public function publish(
        WindowReference $windowReference,
        string $method,
        array $arguments = [],
    ): WindowMethodPublisherInterface;
}
