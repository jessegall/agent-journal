<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Collection;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Every agent, newest number first: the list every agent page shows.
 *
 * @extends ListPageLayout<Agent>
 */
abstract class AgentsPageLayout extends ListPageLayout
{
    /**
     * The title of the agents list.
     */
    #[Override]
    final protected function title(): string
    {
        return __('agents.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Agent::query()->newestNumberFirst());
    }

    /**
     * The notice shown when there are no agents.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Agents,
            'title' => __('agents.empty_notice.title'),
            'text' => __('agents.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('agents.index');
    }

    /**
     * How many agents there are and on how many accounts.
     *
     * @return Option<string>
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $agentCount = Agent::query()->count();
        $accountCount = Account::query()->count();
        $agents = trans_choice('agents.landing.agent_count', $agentCount, ['count' => $agentCount]);
        $accounts = trans_choice('agents.landing.account_count', $accountCount, ['count' => $accountCount]);

        return new Some(__('agents.landing.line', ['agents' => $agents, 'accounts' => $accounts]));
    }

    /**
     * The accounts the agents run on, each with how many agents it holds and the way to open it.
     */
    #[Override]
    final protected function landingSections(): array
    {
        $agentCounts = Agent::query()->pluck('account_id')->countBy();
        $lines = [];

        foreach (Account::query()->newestFirst()->get() as $account) {
            $lines[] = self::accountLineOf($account, $agentCounts);
        }

        return [
            ReaderSectionData::counted(__('agents.landing.accounts'), $lines),
        ];
    }

    /**
     * An account with its program and how many agents run on it, and Open.
     *
     * @param  Account  $account
     * @param  Collection<string, int>  $agentCounts
     * @return ReaderLineData
     */
    private static function accountLineOf(Account $account, Collection $agentCounts): ReaderLineData
    {
        $count = $agentCounts->get($account->id, 0);

        $values = [
            'provider' => $account->provider->label(),
            'count' => $count,
        ];

        $line = trans_choice('agents.landing.account_line', $count, $values);
        $href = route('accounts.show', $account->id);
        $open = PageActionData::visit(__('agents.landing.open'), $href);

        return ReaderLineData::withLineAndAction($account->label, $line, $open);
    }
}
