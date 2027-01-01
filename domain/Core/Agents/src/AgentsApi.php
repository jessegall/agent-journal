<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Enums\StoppedWork;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CompleteBrief\CompleteBriefCommand;
use Domain\Core\Agents\Commands\EndRecordShareWithAgent\EndRecordShareWithAgentCommand;
use Domain\Core\Agents\Commands\GoOnAfterStop\GoOnAfterStopCommand;
use Domain\Core\Agents\Commands\HandOutGoals\HandOutGoalsCommand;
use Domain\Core\Agents\Commands\HandOverRecordToAgent\HandOverRecordToAgentCommand;
use Domain\Core\Agents\Commands\LinkAgentToRecord\LinkAgentToRecordCommand;
use Domain\Core\Agents\Commands\MoveBusyTurn\MoveBusyTurnCommand;
use Domain\Core\Agents\Commands\NoteBriefPause\NoteBriefPauseCommand;
use Domain\Core\Agents\Commands\NoteFreeGoal\NoteFreeGoalCommand;
use Domain\Core\Agents\Commands\NoteStoppedWith\NoteStoppedWithCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Commands\ResumeWaitingDelivery\ResumeWaitingDeliveryCommand;
use Domain\Core\Agents\Commands\RetireAgent\RetireAgentCommand;
use Domain\Core\Agents\Commands\ReturnToAccount\ReturnToAccountCommand;
use Domain\Core\Agents\Commands\ShareRecordWithAgent\ShareRecordWithAgentCommand;
use Domain\Core\Agents\Commands\StartAgent\StartAgentCommand;
use Domain\Core\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\TakeChosenAccount\TakeChosenAccountCommand;
use Domain\Core\Agents\Commands\TellOfAgentWithoutRoom\TellOfAgentWithoutRoomCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CleanUpAgentData;
use Domain\Core\Agents\Data\MoveBusyTurnData;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Dto\BriefOrigin;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\StartCause;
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
        Option $isChildAgent = new None(),
    ): StartedAgent {
        $driver = $choice->driver->key();
        $data = NewAgentData::new($driver, $choice->model, $choice->effort, $label, $accountId, $role);

        $command = new StartAgentCommand($place, $data, $choice->otherwise, $setup, $isChildAgent);

        return $this->commands->dispatch($command);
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
    public function takeChosenAccount(string $agentId): void
    {
        $this->commands->dispatch(new TakeChosenAccountCommand($agentId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function returnToAccount(string $agentId): void
    {
        $this->commands->dispatch(new ReturnToAccountCommand($agentId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $agentId, StoppedWork $work = StoppedWork::Ended): void
    {
        $this->commands->dispatch(new StopAgentCommand($agentId, $work));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noteStoppedWith(string $actorId, array $actorIds): void
    {
        $this->commands->dispatch(new NoteStoppedWithCommand($actorId, $actorIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function goOnAfterStop(string $actorId): void
    {
        $this->commands->dispatch(new GoOnAfterStopCommand($actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tryStartAgain(string $actorId, string $inboxId): bool
    {
        return $this->commands->dispatch(new ResumeWaitingDeliveryCommand($actorId, $inboxId));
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
        Option $origin = new None(),
    ): void {
        $optional = Optional::create();

        $data = AssignmentReceiptData::new(
            $subject,
            $requestDigest,
            $inputDigest,
            $provider,
            $model,
            $effort,
            $workspaceMode,
            $placement->getOrElse($optional),
            $origin->map(static fn (BriefOrigin $about): string => $about->record->type)->getOrElse($optional),
            $origin->map(static fn (BriefOrigin $about): string => $about->record->id)->getOrElse($optional),
            $origin->map(static fn (BriefOrigin $about): int => $about->holderRevision)->getOrElse($optional),
        );

        $this->commands->dispatch(new AssignAgentCommand($parentId, $childId, $inboxId, $work, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function completeBrief(
        string $briefId,
        RecordReference $result,
        int $holderRevision,
    ): void {
        $this->commands->dispatch(new CompleteBriefCommand($briefId, $result, $holderRevision));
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
    public function shareRecord(RecordReference $record, string $agentActorId): void
    {
        $this->commands->dispatch(new ShareRecordWithAgentCommand($record, $agentActorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handOverRecord(RecordReference $record, string $agentActorId): void
    {
        $this->commands->dispatch(new HandOverRecordToAgentCommand($record, $agentActorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endRecordShare(RecordReference $record, string $agentActorId): void
    {
        $this->commands->dispatch(new EndRecordShareWithAgentCommand($record, $agentActorId));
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
    public function reportFailedStart(
        string $actorId,
        string $inboxId,
        string $reason,
        Option $step = new None(),
    ): void {
        $failure = StartFailureData::from(['reason' => $reason]);
        $observation = StartObservation::failed($failure, [...$step]);

        $this->commands->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $observation));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function awaitMachineStart(string $actorId, string $inboxId, Option $machine = new None()): void
    {
        $observation = StartObservation::running([StartStep::WaitForMachine], StartCause::First, $machine);

        $this->commands->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $observation));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tellOfAgentWithoutRoom(string $actorId, string $reason): void
    {
        $this->commands->dispatch(new TellOfAgentWithoutRoomCommand($actorId, $reason));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordStartStep(string $actorId, string $inboxId, StartStep $step): void
    {
        $observation = StartObservation::running([$step]);

        $this->commands->dispatch(new RecordAgentStartCommand($actorId, $inboxId, $observation));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function moveBusyTurn(string $agentId, string $inboxId, string $model, string $next): void
    {
        $own = UsedChoiceData::ofAgent($this->findOrFailById($agentId));
        $data = new MoveBusyTurnData($inboxId, $own->onModel($model), $own->onModel($next));

        $this->commands->dispatch(new MoveBusyTurnCommand($agentId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function handOutGoals(array $actorIds): void
    {
        $this->commands->dispatch(new HandOutGoalsCommand($actorIds));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function goalPauseChanged(RecordReference $record): void
    {
        $this->commands->dispatch(new NoteBriefPauseCommand($record));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function freeGoalsChanged(RecordReference $record): void
    {
        $this->commands->dispatch(new NoteFreeGoalCommand($record));
    }
}
