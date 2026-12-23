<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ForRecord;
use App\Http\Support\PanelListEntry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Documents\Data\DocumentPanelItemData;
use Domain\Documents\Models\Document;
use Override;

/**
 * The documents of a chat as the items of its Documents tab, the last changed first.
 */
#[ForRecord(Document::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DocumentPanelItemSource implements PanelItemSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entriesOf(array $recordIds): array
    {
        $documents = Document::offeredQuery()->forPanelList()->findMany($recordIds);

        return array_values($documents->map(PanelListEntry::ofUngroupedRecord(...))->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemsOf(array $recordIds): array
    {
        $documents = Document::offeredQuery()->latest('updated_at')->findMany($recordIds);

        return array_values(DocumentPanelItemData::collect($documents->all()));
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
