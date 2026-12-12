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
    private const string MEMORY_LABEL = 'Memory';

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
        return "Revised memory {$this->number}";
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
            self::MEMORY_LABEL => $this->text,
        ];
    }
}
