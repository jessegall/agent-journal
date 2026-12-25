<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Models\ActorFrame;
use Carbon\CarbonImmutable;

/**
 * Finds the stacks that did not change for a while, so those of actors that are over can go.
 */
final readonly class QuietStackReader
{
    /**
     * How many minutes a stack stands without a change before it counts as quiet.
     */
    private const int QUIET_MINUTES = 60;

    /**
     * The actors with a quiet stack, without those whose stack was cleared already.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        return ActorFrame::query()
            ->unchangedSince(self::quietTime())
            ->withoutCleared()
            ->distinct()
            ->textsOf('actor_id');
    }

    /**
     * Whether the stack of the actor is quiet now.
     */
    public function isQuiet(Actor $actor): bool
    {
        return ActorFrame::query()->forActor($actor->actorId())->unchangedSince(self::quietTime())->exists();
    }

    /**
     * The latest moment a quiet stack changed.
     */
    private static function quietTime(): CarbonImmutable
    {
        return CarbonImmutable::now()->subMinutes(self::QUIET_MINUTES);
    }
}
