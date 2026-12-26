<?php

declare(strict_types=1);

namespace Domain\Projects\Listeners;

use App\Engine\Domains\ActorIds;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Data\HealthFactData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Models\Project;
use Illuminate\Container\Attributes\Config;

/**
 * Lets the agents that work on the code of the journal know of an alert on its health, once for each alert, as what
 * they run may be what it comes from. Only those in a chat with a user get it, as they can say what it means.
 */
final readonly class NotifyJournalDeveloper
{
    public function __construct(
        private HealthStateReader $states,
        private DriverRunStore $runs,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private WorkingProjectReader $projects,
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
        $filters = AgentFilters::forActors($this->talkingWithUsers($workingIds));

        foreach ($this->agents->findMany($filters) as $agent) {
            if ($this->developsJournal($agent)) {
                $this->agents->startWith(new RecordNotice($agent->actorId, $alert, $line));
            }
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
     * Whether the agent works in a project that holds the code of the journal.
     */
    private function developsJournal(AgentContract $agent): bool
    {
        $repository = ProjectSource::repositoryOf($this->repository);

        return $this->projects->projectOf($agent->actorId)
            ->flatMap(Project::findById(?))
            ->flatMap(static fn (Project $project): Option => $project->remoteAddress())
            ->filter(static fn (string $remote): bool => ProjectSource::repositoryOf($remote) === $repository)
            ->isDefined();
    }

    /**
     * What is wrong, how much, and what it likely comes from.
     */
    private static function lineOf(MeasureState $state): string
    {
        $point = $state->point;
        $unit = $state->unit();

        $line = __('projects.developers.alert', [
            'title' => $state->measure()->alertTitle(),
            'value' => $unit->write($point->value),
            'limit' => $unit->write($point->limit),
        ]);

        $cause = $state->cause()->map(self::causeLineOf(...));

        return implode(' ', [$line, ...$cause, __('projects.developers.act')]);
    }

    /**
     * What it likely comes from, with what is known of that.
     */
    private static function causeLineOf(HealthCauseData $cause): string
    {
        $facts = array_map(self::factOf(...), $cause->facts);

        return __('projects.developers.cause', [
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
