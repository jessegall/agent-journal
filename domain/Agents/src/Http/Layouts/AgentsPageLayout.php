<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Layouts;

use App\Engine\Drivers\Accounts\Events\AccountLoginEvent;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\AddAccountDialogData;
use Domain\Agents\Http\Resolvers\AccountLoginsResolver;
use Domain\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
     * The viewer's newest provider login, which the add account dialog follows while it runs.
     *
     * @var list<AccountLoginResource>
     */
    #[DataResolver(AccountLoginsResolver::class, invalidatedBy: [AccountLoginEvent::class])]
    #[DataCollectionOf(AccountLoginResource::class)]
    public LiveProp|array $accountLogins;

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
