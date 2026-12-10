<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Memory\MemoryStore;
use Domain\Memory\Models\Memory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every memory, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(MemoryStore::class)]
    public MemoryStore $memories;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'memories/Index';
    }

    /**
     * The heading of the memories page.
     */
    final protected function title(): string
    {
        return 'Memories';
    }

    final protected function query(): Builder
    {
        return $this->memories->listQuery();
    }

    /**
     * Makes the list item for a memory.
     *
     * @param  Memory  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('memories.show', $record->id);
        $label = "#{$record->number} {$record->text}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Memory);
    }

    /**
     * The notice shown while there are no memories.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Memory, 'No memories yet', 'A memory keeps what matters past the context window.');
    }

    final protected function listHref(): string
    {
        return route('memories.index');
    }
}
