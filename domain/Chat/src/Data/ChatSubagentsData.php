<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the subagents started in a chat, the newest first, with the pager around it.
 */
#[TypeScript]
final class ChatSubagentsData extends JournalData
{
    /**
     * @param  list<ListPageItemData>  $agents
     * @param  ListPagePagerData  $pager
     */
    public function __construct(
        #[DataCollectionOf(ListPageItemData::class)]
        public readonly array $agents,
        public readonly ListPagePagerData $pager,
    ) {}
}
