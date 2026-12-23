<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Every agent but those the journal uses for itself, newest number first: the list every agent page shows.
 *
 * @extends ListPageLayout<Agent>
 */
#[Dialog(AddAccountDialog::class)]
abstract class AgentsPageLayout extends ListPageLayout
{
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
        return new ListQuery(Agent::query()->listed()->newestNumberFirst());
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
        $agentCount = $this->scoped(Agent::query()->listed())->count();

        return new Some(trans_choice('agents.landing.agent_count', $agentCount, ['count' => $agentCount]));
    }

    /**
     * Adding an account, as a card on the landing page; other domains add their own cards.
     */
    #[Override]
    final protected function ways(): array
    {
        return [WayData::of(Icon::Accounts, AddAccountDialogData::addAction(), __('agents.accounts.way_line'))];
    }
}
