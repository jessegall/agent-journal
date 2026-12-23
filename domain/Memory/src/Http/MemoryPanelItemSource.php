<?php

declare(strict_types=1);

namespace Domain\Memory\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Support\PanelListEntry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Memory\Data\MemoryPanelItemData;
use Domain\Memory\Models\Memory;
use Override;

/**
 * The memories of a chat as the items of its Memories tab, the heaviest first.
 */
#[ForRecord(Memory::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MemoryPanelItemSource implements PanelItemSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entriesOf(array $recordIds): array
    {
        $entries = [];

        foreach (Memory::query()->heaviestFirst()->forPanelList()->findMany($recordIds) as $memory) {
            $entries[] = PanelListEntry::ofRecord($memory, MemoryPanelItemData::groupOf($memory->status));
        }

        return $entries;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $memories = Memory::query()->heaviestFirst()->findMany($recordIds);

        return array_values(MemoryPanelItemData::collect($memories->all()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readerStateOf(string $recordId): Option
    {
        return None::create();
    }
}
