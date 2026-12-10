<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Engine\Pages\Data\ListPageItemData;
use App\Engine\Pages\Data\PageNoticeData;
use App\Engine\Pages\Enums\Icon;
use App\Engine\Pages\ListPageLayout;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Models\Memory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every memory, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
    public function __construct(protected readonly MemoryDomain $memories) {}

    final protected function component(): string
    {
        return 'memories/Index';
    }

    final protected function title(): string
    {
        return 'Memories';
    }

    final protected function query(): Builder
    {
        return $this->memories->listQuery();
    }

    /**
     * @param  Memory  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('memories.show', $record->id);
        $label = "#{$record->number} {$record->text}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Memory);
    }

    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Memory, 'No memories yet', 'A memory keeps what matters past the context window.');
    }

    final protected function listHref(): string
    {
        return route('memories.index');
    }
}
