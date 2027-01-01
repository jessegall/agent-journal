<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Models\Demo;
use Domain\Demos\Resources\DemoResource;
use Generator;

/**
 * Keeps the demos that start, run or are idle within the number at once.
 */
final readonly class DemoRoom
{
    public const int DEMOS_AT_ONCE = 2;

    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Whether the demo may start, after stopping the longest unused idle demos it needs the place of; gives their jobs.
     */
    public function makeFor(DemoResource $demo): Generator
    {
        if ($demo->state->isLive()) {
            return true;
        }

        $live = Demo::query()->live()->get();
        $tooMany = $live->count() - self::DEMOS_AT_ONCE + 1;

        $idle = $live->filter(static fn (Demo $other): bool => $other->state->is(DemoState::Idle))
            ->sortBy('last_activity_at');

        if ($tooMany > $idle->count()) {
            return false;
        }

        foreach ($idle->take(max($tooMany, 0)) as $other) {
            $before = $other->asResource();

            $other->stop(DemoStopReason::LowMemory);

            yield from $this->followUp->of($before, $other->asResource());
        }

        return true;
    }
}
