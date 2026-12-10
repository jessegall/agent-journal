<?php

declare(strict_types=1);

namespace App\Skills\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use InvalidArgumentException;

/**
 * A title, abstract or body over its limit.
 *
 * @deprecated
 */
final class ContentTooLarge extends InvalidArgumentException implements CommandRefusal
{
    public static function field(string $field, string $limit): self
    {
        return new self("The {$field} is longer than {$limit}; shorten it.");
    }
}
