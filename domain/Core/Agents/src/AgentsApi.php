<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use App\Engine\States\KnownFrameReader;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\Agents;
use Domain\Core\Agents\Data\AgentReaderData;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the agents for other domains.
 */
final readonly class AgentsApi implements Agents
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
        $runsElsewhere = $this->runners->claimingRunnerOf($actorId)->isDefined();

        return new AgentStatus($owesReply, $runsElsewhere, $awaited);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(string $agentId): array
    {
        $agent = Agent::query()->findOrFail($agentId);

        return AgentReaderData::settingsOf($agent);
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
    ): StartedConversationData {
        $agentName = Option::ensure($name)->getOrElse(Optional::create());
        $agent = CreateAgentData::new($driver, $model, $effort, $agentName);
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

    // ----------[ Assignments ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function previousAssignment(
        string $parentActorId,
        string $subject,
        string $requestDigest,
        string $inputDigest,
    ): Option {
        $receipt = AssignmentReceiptData::new($subject, $requestDigest, $inputDigest);

        return Agent::query()
            ->forActorId($parentActorId)
            ->option()
            ->flatMap(static fn (Agent $parent): Option => $parent->firstAssignmentsForRequest($requestDigest))
            ->map(static fn (AgentAssignment $assignment): AgentAssignment => $assignment->recall($receipt))
            ->map(static fn (AgentAssignment $recalled): AgentAssignmentContract => $recalled->asResource());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assignSubagent(
        string $parentActorId,
        string $childActorId,
        string $inboxId,
        string $messageId,
        string $subject,
        string $requestDigest,
        string $inputDigest,
    ): void {
        $data = AssignmentReceiptData::new($subject, $requestDigest, $inputDigest);

        $command = new AssignSubagentCommand($parentActorId, $childActorId, $inboxId, $messageId, $data);

        $this->commands->dispatch($command);
    }

    // ----------[ Internals ]----------

    /**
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
}
