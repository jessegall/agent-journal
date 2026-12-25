<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\LinkAgentToRecord\LinkAgentToRecordCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Resources\SubagentMessageResource;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public function __construct(private CommandBus $commands) {}

    // ----------[ Agents ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findAgentStarts(
        AgentStartFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            AgentStart::query(),
            static fn (AgentStart $agentStart): AgentStartResource => $agentStart->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findTurnDeliveries(
        TurnDeliveryFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            TurnDelivery::query(),
            static fn (TurnDelivery $turnDelivery): TurnDeliveryResource => $turnDelivery->asResource(),
        );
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
        $this->commands->dispatch(HoldAgentNoticeCommand::ofNotice($notice));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startWith(AgentNotice $notice): void
    {
        $data = HoldAgentNoticeData::ofNotice($notice);

        $this->commands->dispatch(new StartWithNoticeCommand($notice->actorId(), $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdrawNotice(string $actorId, string $source): void
    {
        $this->commands->dispatch(new WithdrawAgentNoticeCommand($actorId, $source));
    }

    // ----------[ Assignments ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findAssignments(
        AssignmentFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            AgentAssignment::query(),
            static fn (AgentAssignment $agentAssignment): AgentAssignmentResource => $agentAssignment->asResource(),
        );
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
        AssignmentReceiptData $receipt,
    ): void {
        $this->commands->dispatch(new AssignSubagentCommand($parentId, $childId, $inboxId, $work, $receipt));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findSubagentMessages(
        SubagentMessageFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            SubagentMessage::query(),
            static fn (SubagentMessage $subagentMessage): SubagentMessageResource => $subagentMessage->asResource(),
        );
    }

    // ----------[ Internals ]----------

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
    public function linkRecord(RecordReference $record, string $actorId): void
    {
        $this->commands->dispatch(new LinkAgentToRecordCommand($actorId, $record));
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
