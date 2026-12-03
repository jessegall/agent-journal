<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

/**
 * What every newly admitted actor is given, its own default inbox, in the transaction that admits it.
 */
interface DefaultInboxProvisioner
{
    /**
     * Opens a plain inbox of the actor alone under the label users see, and names it as the actor's default.
     */
    public function provision(Actor&DefaultInboxHolder $actor, string $label): void;
}
