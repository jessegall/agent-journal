<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use LogicException;

/**
 * A child model was read on its own instead of through its root.
 */
final class ChildModelReadRefused extends LogicException
{
    public static function for(string $child): self
    {
        return new self("{$child} is a child: read it through its root's relation, never on its own.");
    }
}
