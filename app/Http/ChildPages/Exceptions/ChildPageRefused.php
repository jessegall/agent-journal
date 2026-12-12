<?php

declare(strict_types=1);

namespace App\Http\ChildPages\Exceptions;

use LogicException;

/**
 * A domain registered a child page that cannot be a child of the page it names.
 */
final class ChildPageRefused extends LogicException
{
    /**
     * The child does not extend the page it is registered for.
     */
    public static function notExtending(string $child, string $parent): self
    {
        return new self("{$child} is registered as a child of {$parent} but does not extend it.");
    }

    /**
     * The child is not a page with a key, a label, a route and a position.
     */
    public static function notChildPage(string $child): self
    {
        return new self("{$child} is registered as a child page but does not implement ChildPage.");
    }
}
