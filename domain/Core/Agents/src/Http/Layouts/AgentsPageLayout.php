<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Enums\MainAgentStatus;
use Domain\Core\Agents\Http\Dialogs\AddAccountDialog;
use Domain\Core\Agents\Models\Agent;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every main agent but those the journal uses for itself, newest number first: the list every agent page shows. The
 * agents another agent started stand in no part of it.
 *
 * @extends ListPageLayout<Agent>
 */
#[Dialog(AddAccountDialog::class)]
#[ReadsWholeTable('the page of agents counts and lists nearly every agent', ['agents'])]
abstract class AgentsPageLayout extends ListPageLayout
{
    /**
     * The most agents whose runs the page follows, the newest.
     */
    private const int FOLLOWED_LIMIT = 100;

    #[Hidden, FromContainer(PresenceReader::class)]
    public PresenceReader $presence;

    #[Hidden, FromContainer(DriverRegistry::class)]
    public DriverRegistry $drivers;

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
        $onlineActorIds = $this->presence->onlineActorIds();
        $agents = $this->mainAgents()->withActivity($onlineActorIds, $this->drivers->containerKeys());

        return new ListQuery(Agent::query()->fromSub($agents, 'agents')->with('account')->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function statusType(): Option
    {
        return new Some(MainAgentStatus::class);
    }

    /**
     * The broadcasts of the list, with those of the runs and the presence of the agents it can show: a child at work
     * changes nothing.
     */
    #[Override]
    final protected function resultReloadEvents(): array
    {
        $actors = $this->mainAgents()->newestNumberFirst()->limit(self::FOLLOWED_LIMIT)->pluck('actor_id')
            ->map(RecordReference::toActor(...))
            ->values()
            ->all();

        $ofAgents = DataResolver::broadcastNamesAt([DriverRunShownEvent::class, PresenceEvent::class], $actors);

        return [...parent::resultReloadEvents(), ...$ofAgents];
    }

    /**
     * The notice shown when there are no agents.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Agents, __('agents.empty_notice.title'), __('agents.empty_notice.text'));
    }

    /**
     * The copies of projects agents work in.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $copies = PageActionData::visit(__('agents.pages.copies.title'), route('agents.copies'));

        return PageActionSetData::onlyMenu([$copies]);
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
        $agentCount = $this->scoped($this->mainAgents())->count();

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

    /**
     * The agents the page is about: those no other agent started.
     *
     * @return ModelQuery<Agent>
     */
    private function mainAgents(): ModelQuery
    {
        return Agent::query()->main()->listed();
    }
}
