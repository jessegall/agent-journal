<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\RecordReference;
use Domain\Memory\Models\Memory;
use Override;

/**
 * A memory of the actor was deleted.
 */
final readonly class MemoryDeleted implements MemoryEvent, RecordDeletedEvent
{
    public function __construct(public string $memoryId, public int $number, public string $actorId) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deletedRecord(): RecordReference
    {
        return RecordReference::to(Memory::class, $this->memoryId);
    }
}
