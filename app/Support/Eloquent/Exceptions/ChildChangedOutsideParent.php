<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Exceptions;

use App\Support\Eloquent\Enums\ChildChange;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A child row was made or deleted outside its parent's generated relation API.
 */
final class ChildChangedOutsideParent extends LogicException
{
    public static function by(string $callSite, Model $child, ChildChange $change): self
    {
        $class = $child::class;

        return new self("{$callSite} {$change->value} {$class}. Make and delete it through its parent, such as createMessage().");
    }
}
