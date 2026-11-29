<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Support\ActorReference;

/**
 * What every newly admitted actor is given, such as its own desk, in the transaction that admits it.
 */
interface PersonalInboxProvisioner
{
    /**
     * Gives a new actor what it needs to take part, under the label users see.
     */
    public function provision(ActorReference $actor, string $label): void;
}
