<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Enums\Icon;
use Override;

/**
 * An actor changed a memory.
 */
final readonly class MemoryUpdated implements ActorActivity, MemoryEvent
{
    public function __construct(
        public string $memoryId,
        public int $number,
        public string $actorId,
        public string $text,
    ) {}

    #[Override]
    public function actorId(): string
    {
        return $this->actorId;
    }

    #[Override]
    public function activityLine(): string
    {
        return __('memory.events.updated.activity_line', ['number' => $this->number]);
    }

    #[Override]
    public function activityIcon(): Icon
    {
        return Icon::Bulb;
    }

    #[Override]
    public function activityDetails(): array
    {
        return [
            __('memory.events.updated.memory_label') => $this->text,
        ];
    }
}
