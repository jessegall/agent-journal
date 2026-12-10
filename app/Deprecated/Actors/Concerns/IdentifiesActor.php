<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Concerns;

use App\Deprecated\Actors\Contracts\ActorIdentity;
use App\Deprecated\Models\Support\Contracts\Identifiable;

/**
 * @phpstan-require-implements ActorIdentity
 * @phpstan-require-implements Identifiable
 *
 * @deprecated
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
