<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\TurnDeliveryAddress;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\AgentStartsReader;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Domain\Core\Agents\Support\SubagentMessageReader;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Domain\Core\Agents\Support\SubagentStandingReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the agents for other domains.
 */
final readonly class AgentsApi implements Contracts\AgentsApi, DomainApi
{
    /**
     * @use AccessesResources<Agent, AgentResource, AgentFilters>
     */
    use AccessesResources;

    public function __construct(
        private CommandBus $commands,
        private ActorResolver $actors,
        private KnownFrameReader $frames,
        private AgentRunnerResolver $runners,
        private LinkReader $links,
        private SubagentProgressReader $subagents,
        private SubagentStandingReader $standings,
        private OwnerInboxReader $ownerInboxes,
        private AssignmentReader $assignments,
        private AgentAccountAccess $access,
        private PresenceReader $presence,
        private Dispatcher $jobs,
        private AgentStartsReader $starts,
        private SubagentMessageReader $subagentMessages,
        private WalkedAgentReader $walkedAgents,
    ) {}

    // ----------[ Agents ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function statusIn(string $actorId, string $inboxId): AgentStatus
    {
        $actor = $this->actors->actorOf($actorId);
        $states = $this->frames->statesOf($actor);
        $wait = array_find($states, static fn (ActorState $state): bool => $state instanceof WaitingState);

        $owesReply = array_any(
            $states,
            static fn (ActorState $state): bool => $state instanceof ReplyOwingState && $state->awaitsTurnIn($inboxId),
        );

        $awaited = Option::fromValue($wait)->map(static fn (WaitingState $state): string => $state->title);

        return new AgentStatus(
            $actorId,
            $owesReply,
            $this->runsElsewhere($actorId),
            $awaited,
            $this->starts->lineOf($actorId, $inboxId),
            $this->starts->hasFailed($actorId, $inboxId),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findAgentStarts(AgentStartFilters $filters): array
    {
        return $filters->recordsOf(AgentStart::query())
            ->map(static fn (AgentStart $start): AgentStartResource => $start->asResource())
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findWaitingTurnDeliveries(string $inboxId, array $actorIds): Collection
    {
        if ($actorIds === []) {
            return new Collection();
        }

        return TurnDelivery::query()
            ->inInbox($inboxId)
            ->newestWaitingForActors($actorIds)
            ->get()
            ->mapWithKeys(static fn (TurnDelivery $delivery): array => [
                $delivery->actor_id => new TurnDeliveryAddress($delivery->id, $delivery->version),
            ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestUsableAccountId(string $actorId, AccountProvider $provider): Option
    {
        $account = $this->access->usableAccounts($actorId, $provider)->first(['id']);

        return Option::fromValue($account?->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startConversation(
        string $accountId,
        string $label,
        string $driver,
        string $model,
        string $effort,
        Option $name = new None(),
        Option $role = new None(),
    ): StartedConversationData {
        $agentName = $name->getOrElse(Optional::create());
        $agentRole = $role->getOrElse(Optional::create());
        $agent = CreateAgentData::new($driver, $model, $effort, $agentName, $agentRole);
        $data = StartConversationData::new($label, $agent);

        return $this->commands->dispatch(new StartConversationCommand($accountId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function update(string $agentId, string $model, string $effort): void
    {
        $data = UpdateAgentData::new(model: $model, effort: $effort);

        $this->commands->dispatch(new UpdateAgentCommand($agentId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function switchAccount(
        string $agentId,
        string $accountId,
        string $model,
        string $effort,
        bool $isHandover = false,
    ): void {
        $data = SwitchAgentAccountData::new($model, $effort, $isHandover);

        $this->commands->dispatch(new SwitchAgentAccountCommand($agentId, $accountId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdNotice(AgentNotice $notice): void
    {
        $data = HoldAgentNoticeData::new(
            $notice->source(),
            $notice->text(),
            $notice->messageInboxId(),
            $notice->messageVersion(),
        );

        $this->commands->dispatch(new HoldAgentNoticeCommand($notice->actorId(), $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startWith(AgentNotice $notice): void
    {
        $this->holdNotice($notice);

        $actorId = $notice->actorId();

        if ($this->runsElsewhere($actorId)) {
            return;
        }

        foreach ($this->ownerInboxes->inboxAwaiting($this->actors->actorOf($actorId)) as $inboxId) {
            $this->jobs->dispatch(new StartWithNotice($actorId, $inboxId, $notice->source()));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startWithLine(string $actorId, RecordReference $record, string $line): void
    {
        $this->startWith(new RecordNotice($actorId, $record, $line));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdrawNotice(string $actorId, string $source): void
    {
        $this->commands->dispatch(new WithdrawAgentNoticeCommand($actorId, $source));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWorkOver(string $actorId): bool
    {
        if (Agent::query()->forActorId($actorId)->native()->exists()) {
            return DriverRun::query()->openOfActor($actorId)->doesntExist();
        }

        return AgentAssignment::query()->forChildActor($actorId)->option()
            ->filterNot(fn (AgentAssignment $work): bool => $this->assignments->isOpen($work->asResource()))
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAway(string $actorId): bool
    {
        return $this->runsElsewhere($actorId) && ! $this->presence->isOnline($actorId);
    }

    // ----------[ Assignments ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function previousAssignment(string $parentActorId, string $requestDigest, string $inputDigest): Option
    {
        return Agent::query()
            ->forActorId($parentActorId)
            ->option()
            ->flatMap(static fn (Agent $parent): Option => $parent->firstAssignmentsForRequest($requestDigest))
            ->map(static fn (AgentAssignment $assignment): AgentAssignment => $assignment->recall($inputDigest))
            ->map(static fn (AgentAssignment $recalled): AgentAssignmentContract => $recalled->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assignSubagent(
        string $parentId,
        string $childId,
        string $inboxId,
        string $work,
        string $subject,
        string $requestDigest,
        string $inputDigest,
        string $provider,
        string $model,
        string $effort,
        string $workspaceMode,
    ): void {
        $data = AssignmentReceiptData::new(
            $subject,
            $requestDigest,
            $inputDigest,
            $provider,
            $model,
            $effort,
            $workspaceMode,
        );

        $command = new AssignSubagentCommand($parentId, $childId, $inboxId, $work, $data);

        $this->commands->dispatch($command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentProgressOf(array $agentIds): array
    {
        $agents = Agent::query()->findMany($agentIds);

        return $this->subagents->progressOf($agents);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentStandingsUnder(string $subject): array
    {
        return $this->standings->standingsUnder($subject);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentsAtWorkUnder(string $subject): array
    {
        return $this->subagents->atWorkUnder($subject);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findSubagentMessages(SubagentMessageFilters $filters): array
    {
        return $this->subagentMessages->contentsFound($filters);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentActivityOf(string $agentId): SubagentActivity
    {
        $agent = Agent::query()->findOrFail($agentId)->asResource();

        return $this->subagents->activityOf($agent);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentToolCallOf(string $agentId, string $requestId): Option
    {
        return $this->subagents->toolCallOf(Agent::query()->findOrFail($agentId)->asResource(), $requestId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeGiversOf(string $actorId): array
    {
        $giverIds = [];
        $agent = $this->walkedAgents->agentOf($actorId);

        while ($agent->filter(static fn (Agent $child): bool => $child->isNative())->isDefined()) {
            $agent = $agent->flatMap(static fn (Agent $child): Option => Option::fromValue($child->parent));
            $giverIds = [
                ...$giverIds,
                ...$agent->map(static fn (Agent $giver): array => [$giver->actor_id])->getOrElse([]),
            ];
        }

        return $giverIds;
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent runs in a place of its own rather than in the journal's containers.
     */
    private function runsElsewhere(string $actorId): bool
    {
        return $this->runners->claimingRunnerOf($actorId)->isDefined();
    }

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<Agent>
     */
    private function records(): ModelQuery
    {
        return Agent::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): AgentFilters
    {
        return AgentFilters::all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkRecord(RecordReference $record, string ...$actorIds): void
    {
        foreach (Agent::query()->forActorIds(array_values($actorIds))->get() as $agent) {
            $reader = RecordReference::of($agent);

            if (! $this->links->isLinked($reader, $record)) {
                $this->commands->dispatch(new CreateLinkCommand($reader->toText(), $record->toText()));
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportStoppedWork(string $assignmentId, string $runId, string $report, bool $isInTurn): void
    {
        $this->commands->dispatch(new ReportStoppedWorkCommand($assignmentId, $runId, $report, $isInTurn));
    }
}
