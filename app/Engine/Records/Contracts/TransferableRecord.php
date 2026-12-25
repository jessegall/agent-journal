<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;

/**
 * A record that can go from the actor it belongs to, to another one.
 */
interface TransferableRecord
{
    /**
     * The actor it belongs to, if any.
     *
     * @return Option<string>
     */
    public function ownerActorId(): Option;

    /**
     * Has it belong to the receiver from now on.
     */
    public function handTo(Actor $receiver): void;
}
