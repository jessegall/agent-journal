<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\PanelItemData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the subagents started in a chat, the newest first, with the pager around it.
 */
#[TypeScript]
final class ChatSubagentsData extends JournalData
{
    /**
     * @param  list<PanelItemData>  $items
     * @param  ListPagePagerData  $pager
     */
    public function __construct(
        #[DataCollectionOf(PanelItemData::class)]
        public readonly array $items,
        public readonly ListPagePagerData $pager,
    ) {}
}
