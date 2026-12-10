<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use LogicException;

/**
 * A shareable record type declares a relation twice.
 *
 * @deprecated
 */
final class ShareRelationInvalid extends LogicException
{
    public static function repeated(string $alias, string $relation): self
    {
        return new self("{$alias} declares the share relation {$relation} twice.");
    }
}
