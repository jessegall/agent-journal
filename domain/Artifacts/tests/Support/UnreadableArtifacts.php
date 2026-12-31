<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Models\Artifact;

/**
 * A policy under which a person may use an artifact and may not read it.
 */
#[DecidesForUsers]
final readonly class UnreadableArtifacts
{
    /**
     * Nobody reads it.
     */
    public function view(Actor $actor, Artifact $artifact): bool
    {
        return false;
    }

    /**
     * Everyone may use it, so only reading refuses.
     */
    public function use(Actor $actor, Artifact $artifact): bool
    {
        return true;
    }
}
