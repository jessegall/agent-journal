<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Layouts;

use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\AddAccountDialogData;
use Domain\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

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
     * The add account dialog the header's Add account action opens.
     */
    #[Computed]
    public ClosureLazy|AddAccountDialogData $addAccount {
        get => Lazy::closure(AddAccountDialogData::ofProviders(...));
    }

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

    /**
     * Adding an account, in the header's top right.
     */
    final protected function actions(): PageActionSetData
    {
        return AddAccountDialogData::headerActions();
    }
}
