<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Layouts;

use App\Engine\Pages\Data\ListPageItemData;
use App\Engine\Pages\Data\PageNoticeData;
use App\Engine\Pages\Enums\Icon;
use App\Engine\Pages\ListPageLayout;
use Domain\Agents\AgentsDomain;
use Domain\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every agent, newest number first: the list every agent page shows.
 *
 * @extends ListPageLayout<Agent>
 */
abstract class AgentsPageLayout extends ListPageLayout
{
    public function __construct(protected readonly AgentsDomain $agents) {}

    final protected function component(): string
    {
        return 'agents/Index';
    }

    final protected function title(): string
    {
        return 'Agents';
    }

    final protected function query(): Builder
    {
        return $this->agents->listQuery();
    }

    /**
     * @param  Agent  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('agents.show', $record->id);
        $label = "#{$record->number} {$record->name}";

        return new ListPageItemData($record->id, $label, null, $href, Icon::Agents);
    }

    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Agents, 'No agents yet', 'An agent is the named, numbered profile of an actor.');
    }

    final protected function listHref(): string
    {
        return route('agents.index');
    }
}
