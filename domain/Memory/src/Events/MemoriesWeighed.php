<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Enums\Icon;
use Override;

/**
 * An actor gave new weights to some of its memories.
 */
final readonly class MemoriesWeighed implements ActorActivity, MemoryEvent
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $memoryIds
     */
    public function __construct(public string $actorId, public array $memoryIds) {}

    #[Override]
    public function actorId(): string
    {
        return $this->actorId;
    }

    #[Override]
    public function activityLine(): string
    {
        $count = count($this->memoryIds);

        return __('memory.events.memories_weighed.activity_line', ['count' => $count]);
    }

    #[Override]
    public function activityIcon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function activityDetails(): array
    {
        return [];
    }
}
