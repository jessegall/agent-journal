<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Agents\AgentsStore;
use Domain\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every agent, newest number first: the list every agent page shows.
 *
 * @extends ListPageLayout<Agent>
 */
abstract class AgentsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(AgentsStore::class)]
    public AgentsStore $agents;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'agents/Index';
    }

    /**
     * The title of the agents list.
     */
    final protected function title(): string
    {
        return 'Agents';
    }

    final protected function query(): Builder
    {
        return $this->agents->listQuery();
    }

    /**
     * Draws an agent as a list item with its number and name.
     *
     * @param  Agent  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('agents.show', $record->id);
        $label = "#{$record->number} {$record->name}";

        return new ListPageItemData($record->id, $label, null, $href, Icon::Agents);
    }

    /**
     * The notice shown when there are no agents.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Agents, 'No agents yet', 'An agent is the named, numbered profile of an actor.');
    }

    final protected function listHref(): string
    {
        return route('agents.index');
    }
}
