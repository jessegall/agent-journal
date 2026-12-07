<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Exceptions;

use App\Support\Eloquent\Enums\ChildChange;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A child row was made or deleted by a class other than its parent model.
 */
final class ChildChangedOutsideParent extends LogicException
{
    public static function by(string $caller, Model $child, ChildChange $change): self
    {
        $class = $child::class;

        return new self("{$caller} {$change->value} {$class}. Make and delete a child through a method of its parent.");
    }
}
