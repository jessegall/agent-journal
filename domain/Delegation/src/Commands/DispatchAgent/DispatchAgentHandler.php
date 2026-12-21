<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Dto\DispatchRequest;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

#[Handles(DispatchAgentCommand::class)]
final readonly class DispatchAgentHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $current,
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private ProjectsApi $projects,
        private DriverRunStore $runs,
    ) {}

    /**
     * The receipt of the new subagent, or the first receipt of the same request; a subagent that changes files gets a
     * separate copy of the project on its own branch.
     */
    public function handle(
        DispatchAgentCommand $command,
        ProfileContract $profile,
        Actor $actor,
        DispatchAgentData $data,
    ): DispatchedAgentData {
        $origin = $this->current->origin()->getOrThrow(DelegationRefused::noLiveRun());
        $parent = $this->agents->findMany(AgentFilters::forActors($actor->actorId()))->sole();

        $refusal = $this->profiles->journalDispatchRefusal($actor->actorId());
        $request = DispatchRequest::of($origin, $command->profileId, $data, $refusal);

        $previousAssignment = $this->agents->previousAssignment(
            $actor->actorId(),
            $request->requestDigest,
            $request->inputDigest,
        );

        foreach ($previousAssignment as $assignment) {
            return $this->receiptOf($assignment, $parent);
        }

        return $this->dispatchNew($data, $profile, $parent, $origin, $request);
    }

    /**
     * The receipt of a new subagent on the profile, with its work as the first message and a checkout of the project.
     */
    private function dispatchNew(
        DispatchAgentData $data,
        ProfileContract $profile,
        AgentContract $parent,
        RunOrigin $origin,
        DispatchRequest $request,
    ): DispatchedAgentData {
        $mode = $data->modeFor($profile->writesFiles() && $this->worksInProject($origin));
        $conversation = $this->startSubagent($profile, $data, $parent);

        $child = $this->agents->findMany(AgentFilters::forActors($conversation->agentActorId))->sole();

        $this->assign($child, $conversation->inbox->id, $data, $parent, $request);

        $checkout = $this->projects->startSubagentCheckout(
            $origin->runId,
            $conversation->agentActorId,
            $conversation->inbox->id,
            $mode,
        );

        return DispatchedAgentData::of($child, $parent, $checkout, $mode, $conversation->inbox->id);
    }

    /**
     * Creates the subagent on the newest account of the profile's driver that the parent may use, and puts it on the profile.
     */
    private function startSubagent(ProfileContract $profile, DispatchAgentData $data, AgentContract $parent): StartedConversationData
    {
        $accounts = $this->agents->accountsFor($parent->actorId, $profile->driver);

        $account = Option::fromValue($accounts->first())
            ->getOrThrow(DelegationRefused::noAccount());

        $conversation = $this->agents->startConversation(
            $account->id,
            label: $data->name,
            driver: $profile->driver->agentDriver(),
            model: $profile->model,
            effort: $profile->effort,
            name: $data->name,
        );

        $this->profiles->addAgent($profile->id, $conversation->agentActorId);

        return $conversation;
    }

    /**
     * Writes the work to the subagent and records the assignment under the request.
     */
    private function assign(
        AgentContract $child,
        string $inboxId,
        DispatchAgentData $data,
        AgentContract $parent,
        DispatchRequest $request,
    ): void {
        $this->agents->assignSubagent(
            $parent->id,
            $child->id,
            $inboxId,
            $data->work,
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
        );
    }

    /**
     * The receipt of an earlier dispatch of the same request, refused once its subagent or its folder is gone.
     */
    private function receiptOf(AgentAssignmentContract $assignment, AgentContract $parent): DispatchedAgentData
    {
        $gone = DelegationRefused::assignmentGone();
        $held = $this->projects->findMany(ProjectFilters::forAssignment($assignment->inboxId))->first();
        $checkout = Option::fromValue($held)->map(static fn (ProjectContract $project): ProjectCheckoutContract => $project->checkout());
        $found = $this->agents->findMany(AgentFilters::forActors($assignment->childActorId))->first();
        $child = Option::fromValue($found)->getOrThrow($gone);

        return DispatchedAgentData::ofAssignment($child, $parent, $checkout, $assignment->inboxId);
    }

    /**
     * Whether the parent works in a project, so its subagent has files to change.
     */
    private function worksInProject(RunOrigin $origin): bool
    {
        return $this->runs->active($origin)
            ->flatMap(static fn (DriverRun $run): Option => $run->working_folder)
            ->reject(WorkingFolderReader::SCRATCH_FOLDER)
            ->isDefined();
    }
}
