<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ChildPages\Exceptions;

use LogicException;

/**
 * A page was registered as the child of a page it does not extend, so it cannot fill that page's slot.
 *
 * @deprecated
 */
final class ChildPageRefused extends LogicException
{
    public static function notExtending(string $child, string $parent): self
    {
        return new self(sprintf('%s is registered as a child of %s but does not extend it.', $child, $parent));
    }
}
