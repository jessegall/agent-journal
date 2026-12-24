<?php

declare(strict_types=1);

namespace Domain\Notes\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Support\PanelListEntry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Notes\Data\NotePanelItemData;
use Domain\Notes\Models\Note;
use Override;

/**
 * The notes docked in a chat as the items of the panel beside it, by title.
 */
#[ForRecord(Note::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class NotePanelItemSource implements PanelItemSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entriesOf(array $recordIds): array
    {
        $notes = Note::query()->byTitle()->findMany($recordIds);

        return $notes->map(PanelListEntry::ofUngroupedRecord(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $notes = Note::query()->withProject()->byTitle()->findMany($recordIds);

        return array_values(NotePanelItemData::collect($notes->all()));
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
