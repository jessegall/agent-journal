<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Http\Enums\Icon;

/**
 * An actor gave new weights to some of its memories.
 */
final readonly class MemoriesWeighed implements ActorActivity, MemoryEvent
{
    /**
     * @param  list<string>  $memoryIds
     */
    public function __construct(public string $actorId, public array $memoryIds) {}

    public function actorId(): string
    {
        return $this->actorId;
    }

    public function activityLine(): string
    {
        $count = count($this->memoryIds);

        return "Weighed {$count} memories";
    }

    public function activityIcon(): Icon
    {
        return Icon::Memory;
    }

    /**
     * @return array<string, string>
     */
    public function activityDetails(): array
    {
        return [];
    }
}
