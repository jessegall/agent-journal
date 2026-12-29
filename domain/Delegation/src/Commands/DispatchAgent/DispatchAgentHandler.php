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
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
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
use App\Engine\Drivers\Dto\AgentChoice;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Delegation\Contracts\DispatchExtension;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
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
     */
    private function dispatchNew(
        DispatchAgentData $data,
        ProfileContract $profile,
        AgentContract $parent,
        RunOrigin $origin,
        DispatchRequest $request,
    ): DispatchedAgentData {
        $extensions = $this->journal->extensions()->implementing(DispatchExtension::class)->make();
        $texts = self::textsOf($extensions, $data, $parent);
        $ofProfile = $profile->agentChoice();

        $choice = $ofProfile->with(
            $this->providers,
            $this->offeredTo($data, $parent),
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
            implode("\n\n", [$data->work, ...$texts]),
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
            $started->driver->key(),
            $started->model,
            $started->effort,
            $mode->value,
            $conversation->placement,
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
        return $this->agents->start($place, $choice, $role, role: new Some($role))->conversation();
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
