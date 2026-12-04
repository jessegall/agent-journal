<?php

declare(strict_types=1);

namespace App\Actors\Concerns;

use App\Actors\Contracts\ActorIdentity;
use App\Support\Eloquent\Contracts\Identifiable;

/**
 * @phpstan-require-implements ActorIdentity
 * @phpstan-require-implements Identifiable
 */
trait IdentifiesActor
{
    public function identityType(): string
    {
        return $this->actorType();
    }

    public function identityId(): string
    {
        return $this->actorId();
    }
}
