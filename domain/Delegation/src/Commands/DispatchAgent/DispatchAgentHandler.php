<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Dto\DispatchRequest;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Projects\ProjectsApi;

#[Handles(DispatchAgentCommand::class)]
final readonly class DispatchAgentHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $current,
        private ActorsApi $actors,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ProfilesApi $profiles,
        private ProjectsApi $projects,
    ) {}

    /**
     * The receipt of the new subagent, or the first receipt of the same request; a subagent that changes files gets a
     * separate copy of the project on its own branch.
     */
    public function handle(DispatchAgentCommand $command, Actor $actor, DispatchAgentData $data): DispatchedAgentData
    {
        $origin = $this->current->origin()->getOrThrow(DelegationRefused::noLiveRun());
        $parent = $this->agents->forActorOrFail($actor);

        $refusal = $this->profiles->journalDispatchRefusal($actor->getKey());
        $request = DispatchRequest::of($origin, $command->profileId, $data, $refusal);

        $previousAssignment = $this->agents->previousAssignment(
            $actor->getKey(),
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
        );

        foreach ($previousAssignment as $assignment) {
            return $this->receiptOf($assignment, $parent);
        }

        return $this->dispatchNew($command, $parent, $origin, $request);
    }

    /**
     * The receipt of a new subagent on the profile, with its work as the first message and a checkout of the project.
     */
    private function dispatchNew(
        DispatchAgentCommand $command,
        AgentResource $parent,
        RunOrigin $origin,
        DispatchRequest $request,
    ): DispatchedAgentData {
        $profile = $this->profiles->lockedOfferedOrFail($command->profileId);
        $mode = $command->data->modeFor($profile->access->writesFiles());
        $conversation = $this->startSubagent($profile, $command->data);

        $this->assign($conversation, $command->data, $parent, $request);

        $checkout = $this->projects->startSubagentCheckout(
            $origin->runId,
            $conversation->agentActorId,
            $conversation->inboxId,
            $mode,
        );

        $childActor = $this->actors->findOrFail($conversation->agentActorId);
        $child = $this->agents->forActorOrFail($childActor);

        return DispatchedAgentData::of($child, $parent, $checkout, $mode, $conversation->inboxId);
    }

    /**
     * Creates the subagent on the newest account of the profile's program, and puts it on the profile.
     */
    private function startSubagent(ProfileResource $profile, DispatchAgentData $data): StartedConversationData
    {
        $account = Account::query()
            ->heldFor($profile->program)
            ->newestFirst()
            ->option()
            ->getOrThrow(DelegationRefused::noAccount());

        $conversation = $this->agents->startConversation(
            $account->id,
            label: $data->name,
            driver: $profile->program->agentDriver(),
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
        StartedConversationData $conversation,
        DispatchAgentData $data,
        AgentResource $parent,
        DispatchRequest $request,
    ): void {
        $brief = $this->inboxes->createMessage($conversation->inboxId, $data->work);

        $this->agents->assignSubagent(
            $parent->actorId,
            $conversation->agentActorId,
            $conversation->inboxId,
            $brief->id,
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
        );
    }

    /**
     * The receipt of an earlier dispatch of the same request, refused once its subagent or its folder is gone.
     */
    private function receiptOf(AgentAssignmentResource $assignment, AgentResource $parent): DispatchedAgentData
    {
        $gone = DelegationRefused::assignmentGone();
        $checkout = $this->projects->subagentCheckout($assignment->inboxId)->getOrThrow($gone);
        $childActor = $this->actors->find($assignment->childActorId)->getOrThrow($gone);
        $child = $this->agents->forActor($childActor)->getOrThrow($gone);

        return DispatchedAgentData::ofAssignment($child, $parent, $checkout, $assignment->inboxId);
    }
}
