<?php

declare(strict_types=1);

namespace App\Http\Screens\Exceptions;

use LogicException;

/**
 * A domain registered a page that cannot be the child of another page.
 */
final class ChildScreenRefused extends LogicException
{
    /**
     * The child extends no page, so it has no place to show.
     */
    public static function withoutParent(string $child): self
    {
        return new self("{$child} is registered as a child page but extends no page it belongs to.");
    }

    /**
     * The child is not a page with a key, a label, a route and a position.
     */
    public static function notChildScreen(string $child): self
    {
        return new self("{$child} is registered as a child page but does not implement ChildPage.");
    }
}
