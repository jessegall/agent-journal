<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Exceptions;

use App\Deprecated\Models\Support\Enums\ChildChange;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use PhpOption\Option;

/**
 * A child row was made or deleted outside its parent's generated relation API.
 *
 * @deprecated
 */
final class ChildChangedOutsideParent extends LogicException
{
    /**
     * @param  Option<string>  $callSite
     */
    public static function by(Option $callSite, Model $child, ChildChange $change): self
    {
        $class = $child::class;
        $file = $callSite->getOrElse('A call PHP made');

        return new self("{$file} {$change->value} {$class}. Make and delete it through its parent, such as createMessage().");
    }
}
