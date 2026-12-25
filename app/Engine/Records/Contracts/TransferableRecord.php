<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * A record that can go from the actor it belongs to, to another one.
 */
interface TransferableRecord extends OwnedRecord
{
    /**
     * Has it belong to the receiver from now on.
     */
    public function handTo(Actor $receiver): void;
}
