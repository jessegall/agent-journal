<?php

declare(strict_types=1);

namespace App\Http\Screens\Exceptions;

use LogicException;

/**
 * Thrown while the journal boots when a listed page has no address to open at.
 */
final class ScreenRefused extends LogicException
{
    /**
     * The page declares no route, and no layout it extends names the page it opens beside.
     */
    public static function withoutRoute(string $page): self
    {
        return new self(
            "{$page} is listed as a screen but has no Route, and no layout it extends names its ParentPage.",
        );
    }
}
