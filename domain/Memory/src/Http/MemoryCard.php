<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Memory\Data\MemoryCardData;
use Domain\Memory\Events\MemoryEvent;
use Domain\Memory\Models\Memory;
use Override;

/**
 * The card of a memory, read for all given memories at once.
 */
#[ReloadSignal(MemoryEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MemoryCard extends RecordCard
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
}
