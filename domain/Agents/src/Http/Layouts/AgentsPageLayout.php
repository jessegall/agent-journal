<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Layouts;

use App\Http\Data\PageLinkData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Agents\AgentsStore;
use Domain\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every agent, newest number first: the list every agent page shows.
 *
 * @extends ListPageLayout<Agent>
 */
abstract class AgentsPageLayout extends ListPageLayout
{
    /**
     * The route of the section's accounts view.
     */
    private const string ACCOUNTS_ROUTE = 'agents.accounts';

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
     * The section's views, with the agents chosen.
     *
     * @return list<PageLinkData>
     */
    final protected function views(): array
    {
        return self::sectionViews($this->layoutRequest);
    }

    /**
     * The views of the agents section, Agents and Accounts, the one the request addresses chosen.
     *
     * @return list<PageLinkData>
     */
    final public static function sectionViews(Request $request): array
    {
        $isAccounts = $request->routeIs(self::ACCOUNTS_ROUTE);
        $agentsHref = route('agents.index');
        $accountsHref = route(self::ACCOUNTS_ROUTE);

        return [
            new PageLinkData('Agents', $agentsHref, ! $isAccounts),
            new PageLinkData('Accounts', $accountsHref, $isAccounts),
        ];
    }
}
