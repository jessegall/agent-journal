<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Http\Enums\Icon;

/**
 * An actor saved a memory.
 */
final readonly class MemoryCreated implements ActorActivity, MemoryEvent
{
    private const string MEMORY_LABEL = 'Memory';

    public function __construct(
        public string $memoryId,
        public int $number,
        public string $actorId,
        public string $text,
    ) {}

    public function actorId(): string
    {
        return $this->actorId;
    }

    public function activityLine(): string
    {
        return "Saved memory {$this->number}";
    }

    public function activityIcon(): Icon
    {
        return Icon::Bulb;
    }

    public function activityDetails(): array
    {
        return [
            self::MEMORY_LABEL => $this->text,
        ];
    }
}
