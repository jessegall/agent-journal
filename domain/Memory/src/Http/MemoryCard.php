<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Http\RecordCards\ModelRecordCard;
use Domain\Memory\Data\MemoryCardData;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Models\Memory;
use Override;

/**
 * The card of a memory, read for all given memories at once.
 */
final readonly class MemoryCard extends ModelRecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Memory::class;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return MemoryCardData::class;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            MemoryEvent::class,
        ];
    }
}
