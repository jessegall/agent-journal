<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ActorIds;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Data\HealthFactData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Config;

/**
 * Lets the agents that work on the code of the journal know of an alert on its health, once for each alert, as what
 * they run may be what it comes from. Only those in a chat with a user get it, as they can say what it means.
 */
final readonly class NoticeHealthAlert
{
    public function __construct(
        private HealthStateReader $states,
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private WorkingFolderReader $folders,
        private CommandBus $commands,
        #[Config('journal.release.repository')]
        private string $repository,
    ) {}

    /**
     * Hands the alert to each of them; one that is part of the alert of another measure goes with that one.
     */
    public function handle(HealthAlertShown $shown): void
    {
        foreach ($this->states->read() as $state) {
            $alert = $state->leadingAlert()
                ->filter(static fn (HealthAlert $leading): bool => $leading->id === $shown->alertId)
                ->filterNot(static fn (HealthAlert $leading): bool => $leading->isIgnored());

            foreach ($alert as $found) {
                $this->notify(RecordReference::of($found), self::lineOf($state));
            }
        }
    }

    /**
     * Hands the line to every agent at work on the code of the journal that is in a chat with a user.
     */
    private function notify(RecordReference $alert, string $line): void
    {
        $workingIds = $this->runs->findMany(DriverRunFilters::all()->inTurn(), new ActorIds());
        $talkingIds = $this->talkingWithUsers($workingIds);

        foreach (Agent::query()->forActorIds($talkingIds)->get() as $agent) {
            if (! $this->folders->worksOnRepository($agent, $this->repository)) {
                continue;
            }

            $data = HoldAgentNoticeData::ofNotice(new RecordNotice($agent->actorId(), $alert, $line));

            $this->commands->dispatch(new StartWithNoticeCommand($agent->actorId(), $data));
        }
    }

    /**
     * Those of the actors that share an active chat with a user.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function talkingWithUsers(array $actorIds): array
    {
        $filters = InboxFilters::forAnyOf($actorIds)
            ->withUsers()
            ->matching(ArchiveFilter::Active)
            ->withMembers();

        $memberIds = $this->inboxes->findMany($filters)
            ->flatMap(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->all();

        return array_values(array_intersect($actorIds, $memberIds));
    }

    /**
     * What is wrong, how much, and what it likely comes from.
     */
    private static function lineOf(MeasureState $state): string
    {
        $point = $state->point;
        $unit = $state->unit();

        $line = __('agents.prompts.health_alert', [
            'title' => $state->measure()->alertTitle(),
            'value' => $unit->write($point->value),
            'limit' => $unit->write($point->limit),
        ]);

        $cause = $state->cause()->map(self::causeLineOf(...));

        return implode(' ', [$line, ...$cause, __('agents.prompts.health_alert.act')]);
    }

    /**
     * What it likely comes from, with what is known of that.
     */
    private static function causeLineOf(HealthCauseData $cause): string
    {
        $facts = array_map(self::factOf(...), $cause->facts);

        return __('agents.prompts.health_alert.cause', [
            'cause' => $cause->name,
            'value' => $cause->value,
            'facts' => implode(', ', $facts),
        ]);
    }

    /**
     * The fact with its label.
     */
    private static function factOf(HealthFactData $fact): string
    {
        return "{$fact->label}: {$fact->value}";
    }
}
