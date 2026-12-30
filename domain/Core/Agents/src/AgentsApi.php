<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\LinkAgentToRecord\LinkAgentToRecordCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Commands\RetireAgent\RetireAgentCommand;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Agents\Resources\WorkMessageResource;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the agents for other domains.
 */
#[Scoped]
final readonly class AgentsApi implements Contracts\AgentsApi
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
    public function start(
        AgentPlace $place,
        AgentChoice $choice,
        string $label,
        Option $accountId = new None(),
        Option $role = new None(),
        Option $setup = new None(),
    ): StartedAgent {
        $driver = $choice->driver->key();
        $data = NewAgentData::new($driver, $choice->model, $choice->effort, $label, $accountId, $role);

        return $this->commands->dispatch(new StartAgentCommand($place, $data, $choice->otherwise, $setup));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resume(AgentPlace $place, string $agentId, string $inboxId): StartedAgent
    {
        $data = ResumeAgentData::new($agentId, $inboxId);

        return $this->commands->dispatch(new StartAgentCommand($place, $data));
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
    public function holdText(string $actorId, string $inboxId, string $text): void
    {
        $notice = TextNotice::of($actorId, $inboxId, $text);

        $this->commands->dispatch(HoldAgentNoticeCommand::ofNotice($notice));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $agentId): void
    {
        $this->commands->dispatch(new StopAgentCommand($agentId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function retire(string $agentId, array $lostFiles = []): void
    {
        $this->commands->dispatch(new RetireAgentCommand($agentId, CleanUpAgentData::new($lostFiles)));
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
    public function startWithRecord(string $actorId, RecordReference $record, string $line): void
    {
        $data = HoldAgentNoticeData::ofNotice(new RecordNotice($actorId, $record, $line));

        $this->commands->dispatch(new StartWithNoticeCommand($actorId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdrawNotices(string $actorId, array $sources): void
    {
        $this->commands->dispatch(new WithdrawAgentNoticeCommand($actorId, $sources));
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
    public function assign(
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
        Option $placement = new None(),
    ): void {
        $data = AssignmentReceiptData::new(
            $subject,
            $requestDigest,
            $inputDigest,
            $provider,
            $model,
            $effort,
            $workspaceMode,
            $placement->getOrElse(Optional::create()),
        );

        $this->commands->dispatch(new AssignAgentCommand($parentId, $childId, $inboxId, $work, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findWorkMessages(
        WorkMessageFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            WorkMessage::query(),
            static fn (WorkMessage $workMessage): WorkMessageResource => $workMessage->asResource(),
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportFailedStart(string $actorId, string $inboxId, string $reason): void
    {
        $failure = StartFailureData::from(['reason' => $reason]);
        $observation = StartObservation::failed($failure, []);

        $this->commands->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $observation));
    }
}
