<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Scripts\Models\Script;
use Domain\Scripts\ScriptsStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every script, newest first: the list every script page shows.
 *
 * @extends ListPageLayout<Script>
 */
abstract class ScriptsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(ScriptsStore::class)]
    public ScriptsStore $scripts;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'scripts/Index';
    }

    /**
     * The title of the scripts list.
     */
    final protected function title(): string
    {
        return 'Scripts';
    }

    final protected function query(): Builder
    {
        return $this->scripts->listQuery();
    }

    /**
     * The list item for a script, linking to its page.
     *
     * @param  Script  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('scripts.show', $record->id);

        return new ListPageItemData($record->id, $record->name, null, $href, Icon::Command);
    }

    /**
     * The notice shown while there are no scripts.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Command, 'No scripts yet', 'A script runs for every agent: ON a trigger, its statements, END.');
    }

    final protected function listHref(): string
    {
        return route('scripts.index');
    }
}
