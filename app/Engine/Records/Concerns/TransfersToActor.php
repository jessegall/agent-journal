<?php

declare(strict_types=1);

namespace App\Engine\Records\Concerns;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;

/**
 * Hands a record that belongs to one actor to another.
 */
trait TransfersToActor
{
    use BelongsToOneActor;

    /**
     * Has the record belong to the receiver from now on.
     */
    public function handTo(Actor $receiver): void
    {
        $this->setActor($receiver);

        $this->save();
    }
}
