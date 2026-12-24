<?php

declare(strict_types=1);

namespace App\Engine\Projects\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Projects\Models\ScratchVolume;

/**
 * The files of an agent without a project are for the user that agent works for.
 */
final readonly class ScratchVolumePolicy
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor may see what the volume holds and delete it.
     */
    public function delete(Actor $actor, ScratchVolume $volume): bool
    {
        return $this->users->manages($actor, $volume->actor_id);
    }
}
