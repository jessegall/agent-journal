<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Models\ActorFrame;
use Carbon\CarbonImmutable;

/**
 * Clears the stacks of actors that are over. Whoever goes on after all gets the roots of its type again.
 */
final readonly class QuietStackCleaner
{
    /**
     * How many minutes a stack stands without a change before it may go.
     */
    private const int QUIET_MINUTES = 60;

    /**
     * The actors with a stack that did not change for a while.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        return ActorFrame::query()->unchangedSince($this->quietTime())->distinct()->textsOf('actor_id');
    }

    /**
     * Clears the stacks of the actors, without any that changed a moment ago.
     *
     * @param  list<string>  $actorIds
     * @return void
     */
    public function clear(array $actorIds): void
    {
        ActorFrame::query()->forActors($actorIds)->unchangedSince($this->quietTime())->delete();
    }

    /**
     * The latest moment a stack that may go changed.
     */
    private function quietTime(): CarbonImmutable
    {
        return CarbonImmutable::now()->subMinutes(self::QUIET_MINUTES);
    }
}
