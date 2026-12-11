<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Memory\Models\Memory;

/**
 * Every memory, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Memory::query()->newestNumberFirst());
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
