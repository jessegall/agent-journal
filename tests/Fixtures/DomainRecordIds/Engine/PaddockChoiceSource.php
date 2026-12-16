<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * A contract of the journal that names a paddock's id, which a domain that fills it in may hold.
 */
interface PaddockChoiceSource
{
    /**
     * Whether the actor can choose the paddock.
     */
    public function offers(Actor $actor, string $paddockId): bool;
}
