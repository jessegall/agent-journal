<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Support\Eloquent\Contracts\Identifiable;

interface ActorIdentity extends Identifiable
{
    /**
     * The type of the actor this identity names, such as agent or user.
     */
    public function actorType(): string;

    /**
     * The id of the actor this identity names.
     */
    public function actorId(): string;
}
