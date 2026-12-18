<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageDialogData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Resolvers\AddAccountDialogDataResolver;
use Domain\Core\Agents\Models\Agent;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every agent, newest number first: the list every agent page shows.
 *
 * @extends ListPageLayout<Agent>
 */
abstract class AgentsPageLayout extends ListPageLayout
{
    /**
     * The add account dialog the landing page's Add account card opens.
     */
    #[DataResolver(AddAccountDialogDataResolver::class)]
    public ClosureLazy|AddAccountDialogData $addAccount;

    /**
     * The title of the agents list.
     */
    #[Override]
    final public function title(): string
    {
        return __('agents.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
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
     * How many agents the page lists.
     *
     * @return Option<string>
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $agentCount = $this->scoped(Agent::query())->count();

        return new Some(trans_choice('agents.landing.agent_count', $agentCount, ['count' => $agentCount]));
    }

    /**
     * Adding an account, as a card on the landing page; other domains add their own cards, such as starting a chat.
     */
    #[Override]
    final protected function ways(): array
    {
        return [
            WayData::of(Icon::Accounts, AddAccountDialogData::addAction(), __('agents.accounts.way_line')),
        ];
    }

    /**
     * The dialog that signs in to a new account.
     *
     * @return list<PageDialogData>
     */
    #[Override]
    protected function dialogs(): array
    {
        return [
            AddAccountDialogData::pageDialog(),
        ];
    }
}
