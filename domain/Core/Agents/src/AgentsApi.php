<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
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
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Policies\AgentPolicy;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Support\AgentOwners;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\AgentStartsReader;
use Domain\Core\Agents\Support\SubagentMessageReader;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Domain\Core\Agents\Support\UserChatReader;
use Domain\Core\Inboxes\Events\MessageEvent;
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
        private UserChatReader $userChats,
        private AssignmentReader $assignments,
        private AgentPolicy $policy,
        private AgentOwners $owners,
        private AgentAccountAccess $access,
        private PresenceReader $presence,
        private Dispatcher $jobs,
        private AgentStartsReader $starts,
        private SubagentMessageReader $subagentMessages,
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
    public function startsIn(string $inboxId): Option
    {
        return $this->starts->startsIn($inboxId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownerIdOf(Actor $actor): string
    {
        return $this->owners->ownerIdOf($actor);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayChange(string $agentId, Actor $actor): bool
    {
        return $this->policy->update($actor, Agent::query()->findOrFail($agentId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function userChatOf(string $actorId): Option
    {
        return $this->userChats->chatOf($actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountsFor(string $actorId, AccountProvider $provider): Collection
    {
        return $this->access->accountsFor($actorId, $provider);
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
        string|Option|null $name = null,
        string|Option|null $role = null,
    ): StartedConversationData {
        $agentName = Option::ensure($name)->getOrElse(Optional::create());
        $agentRole = Option::ensure($role)->getOrElse(Optional::create());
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

        foreach ($this->userChats->inboxAwaiting($this->actors->actorOf($actorId)) as $inboxId) {
            $this->jobs->dispatch(new StartWithNotice($actorId, $inboxId, $notice->source()));
        }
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
    ): void {
        $data = AssignmentReceiptData::new($subject, $requestDigest, $inputDigest);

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
    public function subagentProgressSignals(): array
    {
        return [
            AgentEvent::class,
            AgentStartEvent::class,
            AgentWaitEvent::class,
            DriverRunEvent::class,
            MessageEvent::class,
            ...$this->subagents->waitSignals(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subagentMessagesOf(array $ids): array
    {
        return $this->subagentMessages->contentsOf($ids);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function conversationWithSubagent(string $agentId): array
    {
        return $this->subagentMessages->contentsWith($agentId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isInboxOfWork(string $inboxId): bool
    {
        return AgentAssignment::query()->forInbox($inboxId)->exists();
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
}
