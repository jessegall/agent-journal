<?php

declare(strict_types=1);

namespace App\Http\Layouts\Exceptions;

use LogicException;

/**
 * A list page lists a record that does not say how it shows as an item.
 */
final class ListItemMissing extends LogicException
{
    /**
     * Refuses a record class without ShowsAsListItem, on a page that does not list it its own way.
     */
    public static function of(string $class): self
    {
        return new self("{$class} does not implement ShowsAsListItem, and its list page does not override itemOf().");
    }
}
