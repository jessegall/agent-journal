<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\HostStartDriver;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentChoice;
use Domain\Core\Agents\Dto\BesideRun;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Delegation\Contracts\DispatchExtension;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Dto\DispatchRequest;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Support\AgentStarterResolver;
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
        private AgentStarterResolver $runners,
        private Journal $journal,
        private AccountProviderRegistry $providers,
        private DispatchPermission $permission,
    ) {}

    /**
     * The receipt of the new child agent, or the first receipt of the same request, also when both came at once; a child agent that changes files
     * gets a separate copy of the project on its own branch. Refused when the parent's own profile allows no child
     * agent.
     */
    public function handle(
        DispatchAgentCommand $command,
        ProfileContract $profile,
        Actor $actor,
        DispatchAgentData $data,
    ): DispatchedAgentData {
        $origin = $this->current->origin()->getOrThrow(DelegationRefused::noLiveRun());
        $parent = $this->agents->findFirst(AgentFilters::forActors($actor->actorId()))->get();

        foreach ($this->permission->refusalFor($actor->actorId()) as $reason) {
            throw DelegationRefused::byProfile($reason);
        }

        $request = DispatchRequest::of($origin, $command->profileId, $data);
        $filters = AssignmentFilters::ofRequest($actor->actorId(), $request->requestDigest);

        foreach ($this->agents->findAssignments($filters) as $assignment) {
            if ($assignment->inputDigest !== $request->inputDigest) {
                throw AgentRefused::keyReused();
            }

            return $this->receiptOf($assignment, $parent);
        }

        return $this->dispatchNew(
            $data,
            $profile,
            $parent,
            $origin,
            $request,
            $actor,
        );
    }

    /**
     * The receipt of a new child agent on the profile, with its work as the first message and a checkout of the
     * project.
     */
    private function dispatchNew(
        DispatchAgentData $data,
        ProfileContract $profile,
        AgentContract $parent,
        RunOrigin $origin,
        DispatchRequest $request,
        Actor $actor,
    ): DispatchedAgentData {
        $extensions = $this->journal->extensions()->implementing(DispatchExtension::class)->make();
        $texts = self::textsOf($extensions, $data, $parent);
        $ofProfile = new AgentChoice($profile->driver, $profile->model, $profile->effort);

        $choice = $ofProfile->with(
            $this->providers,
            $data->providerChoice(),
            $data->modelChoice(),
            $data->effortChoice(),
        );

        $run = $this->activeRunOf($origin);

        // The run of the driver itself, for an agent that runs in the driver of another: only that one has a machine and
        // a folder.
        $host = $run->map(static fn (DriverRunContract $active): DriverRunContract => $active->machineRun());
        $place = $host->map(static fn (DriverRunContract $active): RunOrigin => $active->origin())->getOrElse($origin);

        $machine = $data->machineChoice();

        $mode = $machine->isDefined() ? WorkspaceMode::Worktree : $data->modeFor(
            $profile->writesFiles() && self::worksInProject($run),
        );

        $agentPlace = $machine->isDefined() ? new OnServer() : $this->agentPlaceFor($data, $place, $mode, $host);

        $conversation = $machine
            ->map($this->startOnMachine($actor, ?, $origin, $choice, $data))
            ->getOrCall(fn (): StartedConversationData => $this->startAt($agentPlace, $choice, $data->role));

        $this->profiles->addAgent($profile->id, $conversation->agentActorId);

        foreach ($data->imageChoice() as $imageId) {
            $this->toolkits->chooseImageFor($conversation->agentActorId, $imageId);
        }

        $child = $this->agents->findFirst(AgentFilters::forActors($conversation->agentActorId))->get();

        $this->agents->assign(
            $parent->id,
            $child->id,
            $conversation->inbox->id,
            implode("\n\n", [$data->work, ...$texts]),
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
            $choice->driver->key(),
            $choice->model,
            $choice->effort,
            $mode->value,
            $conversation->placement,
        );

        foreach ($extensions as $extension) {
            $extension->handOver($data, $child);
        }

        if ($machine->isDefined() || ! $agentPlace instanceof OnServer) {
            $checkout = new None();
        } else {
            $checkout = $this->projects->startCheckout(
                $place->runId,
                $conversation->agentActorId,
                $conversation->inbox->id,
                $mode,
            );
        }

        return DispatchedAgentData::of(
            $child,
            $parent,
            $checkout,
            $mode,
            $conversation->inbox->id,
            $choice,
            $conversation->placement,
        );
    }

    /**
     * Starts on the named machine or refuses the request before creating a conversation.
     */
    private function startOnMachine(
        Actor $actor,
        string $name,
        RunOrigin $origin,
        AgentChoice $choice,
        DispatchAgentData $data,
    ): StartedConversationData {
        $starter = $this->runners->machineStarter()->getOrThrow(DelegationRefused::machinesUnavailable());
        $start = $data->startForMachine($choice, $name, $origin);

        return $starter->startOnMachine($actor, $start);
    }

    /**
     * Where the child agent runs: beside the run when a terminal there offers that, or else in the journal's containers.
     * One with an image only runs in a container, and one of an agent whose terminal is away waits for that terminal.
     *
     * @param  DispatchAgentData  $data
     * @param  RunOrigin  $place
     * @param  WorkspaceMode  $mode
     * @param  Option<DriverRunContract>  $host  the active run at that place
     * @return AgentPlace
     */
    private function agentPlaceFor(
        DispatchAgentData $data,
        RunOrigin $place,
        WorkspaceMode $mode,
        Option $host = new None(),
    ): AgentPlace {
        if ($data->imageChoice()->isDefined()) {
            return new OnServer();
        }

        $hosts = $this->journal->extensions()->implementing(HostStartDriver::class)->make();

        if (array_any($hosts, static fn (HostStartDriver $driver): bool => $driver->offersHost($place))) {
            return new BesideRun($place, $mode->is(WorkspaceMode::Worktree));
        }

        $isAtTerminal = $host
            ->filter(static fn (DriverRunContract $run): bool => $run->type->is(DriverRunType::Terminal))
            ->isDefined();

        if ($isAtTerminal) {
            throw DelegationRefused::terminalAway();
        }

        return new OnServer();
    }

    /**
     * Starts the child agent at the place, on an account that place may choose.
     */
    private function startAt(AgentPlace $place, AgentChoice $choice, string $role): StartedConversationData
    {
        $started = $this->agents->start(
            $place,
            $choice->driver,
            $choice->model,
            $choice->effort,
            $role,
            role: new Some($role),
        );

        return $started->conversation();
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
     * What the child agent reads below its work; refused when the input names a task and nothing takes it.
     *
     * @param  list<DispatchExtension>  $extensions
     * @param  DispatchAgentData  $data
     * @param  AgentContract  $parent
     * @return list<string>
     */
    private static function textsOf(array $extensions, DispatchAgentData $data, AgentContract $parent): array
    {
        $texts = [];

        foreach ($extensions as $extension) {
            array_push($texts, ...$extension->textFor($data, $parent));
        }

        if ($texts === [] && $data->taskName()->isDefined()) {
            throw DelegationRefused::noTasks();
        }

        return $texts;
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
}
