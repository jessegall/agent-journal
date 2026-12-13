<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Memory\Data\MemoryCardData;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Models\Memory;
use Override;

/**
 * The card of a memory, read for all given memories at once.
 */
final readonly class MemoryCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Memory::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        foreach (Memory::query()->findMany($recordIds) as $memory) {
            $cards[$memory->id] = MemoryCardData::from($memory);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            MemoryEvent::class,
        ];
    }
}
