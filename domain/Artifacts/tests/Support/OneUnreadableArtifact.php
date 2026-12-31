<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Models\Artifact;

/**
 * A policy under which a person may use every artifact and may read all but the one titled Hidden.
 */
#[DecidesForUsers]
final readonly class OneUnreadableArtifact
{
    public const string TITLE = 'Hidden';

    /**
     * Everyone reads it, unless it is the hidden one.
     */
    public function view(Actor $actor, Artifact $artifact): bool
    {
        return $artifact->title !== self::TITLE;
    }

    /**
     * Everyone may use it, so only reading refuses.
     */
    public function use(Actor $actor, Artifact $artifact): bool
    {
        return true;
    }
}
