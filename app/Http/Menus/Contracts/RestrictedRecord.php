<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A record only some actors may see, such as one only its members see.
 */
interface RestrictedRecord
{
    /**
     * The records of this kind the actor may see.
     *
     * @param  Actor  $actor
     * @return Builder<covariant Model>
     */
    public static function visibleTo(Actor $actor): Builder;
}
