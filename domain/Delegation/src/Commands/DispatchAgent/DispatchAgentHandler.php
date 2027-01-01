<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Delegation\Contracts\DispatchExtension;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Dto\DispatchedRecord;
use Domain\Delegation\Dto\DispatchRequest;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Support\AgentPlaceChooser;
use Domain\Delegation\Support\DispatchPermission;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\ProjectFilters;
use Domain\Toolkits\Contracts\ToolkitsApi;

#[Handles(DispatchAgentCommand::class)]
final readonly class DispatchAgentHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $current,
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private ProjectsApi $projects,
        private ToolkitsApi $toolkits,
        private DriverRunStore $runs,
        private Journal $journal,
        private AccountProviderRegistry $providers,
        private PresentProviders $present,
        private DispatchPermission $permission,
        private AgentPlaceChooser $places,
    ) {}

    /**
     * The receipt of the new child agent, or the first receipt of the same request, also when both came at once; a child
     * agent that changes files gets a separate copy of the project on its own branch. Refused when the parent's own
     * profile allows no child agent.
     */
    public function handle(
        DispatchAgentCommand $command,
        ProfileContract $profile,
        Actor $actor,
        DispatchAgentData $data,
    ): DispatchedAgentData {
        $origin = Option::when(
            ! $command->usesRunHistory,
            fn (): RunOrigin => $this->current->origin()->getOrThrow(DelegationRefused::noLiveRun()),
        );

        $parentsFilters = AgentFilters::forActors($actor->actorId());
        $parent = $this->agents->findFirst($parentsFilters)->getOrThrow(DelegationRefused::parentUnavailable());

        foreach ($this->permission->refusalFor($actor->actorId()) as $reason) {
            throw DelegationRefused::byProfile($reason);
        }

        $request = $origin
            ->map(
                static fn (RunOrigin $live): DispatchRequest => DispatchRequest::of($live, $command->profileId, $data),
            )
            ->getOrCall(static fn (): DispatchRequest => DispatchRequest::forParent($command->profileId, $data));

        $filters = AssignmentFilters::ofRequest($actor->actorId(), $request->requestDigest);

        foreach ($this->agents->findAssignments($filters) as $assignment) {
            if ($assignment->inputDigest !== $request->inputDigest) {
                throw AgentRefused::keyReused();
            }

            return $this->receiptOf($assignment, $parent);
        }

        $run = $origin->map($this->activeRunOf(...))->getOrCall(
            fn (): Option => new Some($this->parentRun($parent)),
        );

        $place = $origin->getOrCall(fn (): RunOrigin => $run->get()->origin());

        return $this->dispatchNew(
            $data,
            $profile,
            $parent,
            $place,
            $request,
            $run,
        );
    }

    /**
     * The drivers a named driver or model is taken from; none are read when the dispatch names neither.
     *
     * @param  DispatchAgentData  $data
     * @param  AgentContract  $parent
     * @return list<AccountProvider>
     */
    private function offeredTo(DispatchAgentData $data, AgentContract $parent): array
    {
        if ($data->providerChoice()->isEmpty() && $data->modelChoice()->isEmpty()) {
            return [];
        }

        return $this->present->forActor($parent->actorId);
    }

    /**
     * The receipt of a new child agent on the profile, with its work as the first message and a checkout of the
     * project.
     *
     * @param  DispatchAgentData  $data
     * @param  ProfileContract  $profile
     * @param  AgentContract  $parent
     * @param  RunOrigin  $origin
     * @param  DispatchRequest  $request
     * @param  Option<DriverRunContract>  $run
     * @return DispatchedAgentData
     */
    private function dispatchNew(
        DispatchAgentData $data,
        ProfileContract $profile,
        AgentContract $parent,
        RunOrigin $origin,
        DispatchRequest $request,
        Option $run,
    ): DispatchedAgentData {
        $extensions = $this->journal->extensions()->implementing(DispatchExtension::class)->make();
        $records = self::recordsOf($extensions, $data, $parent);
        $about = Option::fromValue(array_first($records));
        $ofProfile = $profile->agentChoice();

        $choice = $ofProfile->with(
            $this->providers,
            $this->offeredTo($data, $parent),
            $data->providerChoice(),
            $data->modelChoice(),
            $data->effortChoice(),
        );

        // The run of the driver itself, for an agent that runs in the driver of another: only that one has a machine and
        // a folder.
        $host = $run->map(static fn (DriverRunContract $active): DriverRunContract => $active->machineRun());
        $place = $host->map(static fn (DriverRunContract $active): RunOrigin => $active->origin())->getOrElse($origin);

        $machine = $data->machineChoice();

        $mode = $this->modeOfWork($data, $profile, $machine, $run);

        $agentPlace = $machine
            ->map($this->places->onMachine(?, $data, $origin))
            ->getOrCall(fn (): AgentPlace => $this->places->near($data, $place, $mode, $host));

        $conversation = $this->startAt($agentPlace, $choice, $data->role);

        $this->profiles->addAgent($profile->id, $conversation->agentActorId);

        foreach ($data->imageChoice() as $imageId) {
            $this->toolkits->chooseImageFor($conversation->agentActorId, $imageId);
        }

        $child = $this->agents->findFirst(AgentFilters::forActors($conversation->agentActorId))->get();

        $started = new AgentChoice(
            $this->providers->ofDriver($child->driver),
            $child->model->key(),
            $child->effort->key(),
        );

        $this->agents->assign(
            $parent->id,
            $child->id,
            $conversation->inbox->id,
            implode("\n\n", [$data->work, ...array_column($records, 'text')]),
            $origin->subject,
            $request->requestDigest,
            $request->inputDigest,
            $started->driver->key(),
            $started->model,
            $started->effort,
            $mode->value,
            $conversation->placement,
            $about->map(static fn (DispatchedRecord $named): RecordReference => $named->record),
            $about->map(static fn (DispatchedRecord $named): int => $named->holderRevision),
        );

        foreach ($extensions as $extension) {
            $extension->handOver($data, $child);
        }

        if (! $agentPlace instanceof OnServer) {
            $checkout = new None();
        } else {
            $checkout = $this->projects->startCheckout(
                $place->runId,
                $conversation->agentActorId,
                $conversation->inbox->id,
                $mode,
                $data->projectChoice(),
                $data->commitChoice(),
            );
        }

        return DispatchedAgentData::of(
            $child,
            $parent,
            $checkout,
            $mode,
            $conversation->inbox->id,
            $started,
            $conversation->placement,
        );
    }

    /**
     * Starts the child agent at the place, on an account that place may choose.
     */
    private function startAt(AgentPlace $place, AgentChoice $choice, string $role): StartedConversationData
    {
        return $this->agents
            ->start($place, $choice, $role, role: new Some($role), isChildAgent: new Some(true))
            ->conversation();
    }

    /**
     * The receipt of an earlier dispatch of the same request, refused once its child agent or its folder is gone.
     */
    private function receiptOf(AgentAssignmentContract $assignment, AgentContract $parent): DispatchedAgentData
    {
        $gone = DelegationRefused::assignmentGone();
        $held = $this->projects->findFirst(ProjectFilters::forAssignment($assignment->inboxId));

        $checkout = $held->map(
            static fn (ProjectContract $project): ProjectCheckoutContract => $project->checkout(),
        );

        $child = $this->agents->findFirst(AgentFilters::forActors($assignment->childActorId))->getOrThrow($gone);

        return DispatchedAgentData::ofAssignment($child, $parent, $checkout, $assignment);
    }

    /**
     * The records the input names; refused when it names a task and nothing takes it.
     *
     * @param  list<DispatchExtension>  $extensions
     * @param  DispatchAgentData  $data
     * @param  AgentContract  $parent
     * @return list<DispatchedRecord>
     */
    private static function recordsOf(array $extensions, DispatchAgentData $data, AgentContract $parent): array
    {
        $records = [];

        foreach ($extensions as $extension) {
            array_push($records, ...$extension->recordFor($data, $parent));
        }

        if ($records === [] && $data->taskName()->isDefined()) {
            throw DelegationRefused::noTasks();
        }

        return $records;
    }

    /**
     * Whether the parent works in a project, so its child agent has files to change.
     *
     * @param  Option<DriverRunContract>  $run  its active run
     * @return bool
     */
    private static function worksInProject(Option $run = new None()): bool
    {
        return $run
            ->flatMap(static fn (DriverRunContract $run): Option => $run->workingFolder)
            ->reject(WorkingFolderReader::SCRATCH_FOLDER)
            ->isDefined();
    }

    /**
     * The run of the origin, while it has not ended and nobody requested it to stop.
     *
     * @param  RunOrigin  $origin
     * @return Option<DriverRunContract>
     */
    private function activeRunOf(RunOrigin $origin): Option
    {
        $filters = DriverRunFilters::ofOrigin($origin)->open()->unstopped();

        return $this->runs->findFirst($filters->withMachineRun());
    }

    /**
     * The parent's open run when available, or its last run with the machine and checkout it used.
     */
    private function parentRun(AgentContract $parent): DriverRunContract
    {
        $historyFilters = DriverRunFilters::byActors($parent->actorId)->withMachineRun();
        $openFilters = $historyFilters->open()->unstopped();

        return $this->runs->findFirst($openFilters)->getOrCall(
            fn (): DriverRunContract => $this->runs->findFirst($historyFilters)
                ->getOrThrow(DelegationRefused::noRunHistory()),
        );
    }

    /**
     * How the agent works in the project.
     *
     * @param  DispatchAgentData  $data
     * @param  ProfileContract  $profile
     * @param  Option<mixed>  $machine
     * @param  Option<mixed>  $run
     * @return WorkspaceMode
     */
    private function modeOfWork(
        DispatchAgentData $data,
        ProfileContract $profile,
        Option $machine = new None(),
        Option $run = new None(),
    ): WorkspaceMode {
        if ($machine->isDefined()) {
            return WorkspaceMode::Worktree;
        }

        if ($data->commitChoice()->isDefined()) {
            return $data->modeForCommit();
        }

        $hasFiles = $data->projectChoice()->isDefined() || self::worksInProject($run);

        return $data->modeFor($profile->writesFiles() && $hasFiles);
    }
}
