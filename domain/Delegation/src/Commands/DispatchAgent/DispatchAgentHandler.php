<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Dto\DispatchRequest;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Projects\Contracts\ProjectsApi;

#[Handles(DispatchAgentCommand::class)]
final readonly class DispatchAgentHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $current,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ProfilesApi $profiles,
        private ProjectsApi $projects,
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
        $parent = $this->agents->findMany(AgentFilters::forActors($actor->getKey()))->sole();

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
        $mode = $data->modeFor($profile->writesFiles());
        $conversation = $this->startSubagent($profile, $data);

        $this->assign($conversation, $data, $parent, $request);

        $checkout = $this->projects->startSubagentCheckout(
            $origin->runId,
            $conversation->agentActorId,
            $conversation->inbox->id,
            $mode,
        );

        $child = $this->agents->findMany(AgentFilters::forActors($conversation->agentActorId))->sole();

        return DispatchedAgentData::of($child, $parent, $checkout, $mode, $conversation->inbox->id);
    }

    /**
     * Creates the subagent on the newest account of the profile's program, and puts it on the profile.
     */
    private function startSubagent(ProfileContract $profile, DispatchAgentData $data): StartedConversationData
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
        AgentContract $parent,
        DispatchRequest $request,
    ): void {
        $brief = $this->inboxes->send($conversation->inbox->id, $data->work);

        $this->agents->assignSubagent(
            $parent->actorId,
            $conversation->agentActorId,
            $conversation->inbox->id,
            $brief->id,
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
        $checkout = $this->projects->subagentCheckout($assignment->inboxId)->getOrThrow($gone);
        $found = $this->agents->findMany(AgentFilters::forActors($assignment->childActorId))->first();
        $child = Option::fromValue($found)->getOrThrow($gone);

        return DispatchedAgentData::ofAssignment($child, $parent, $checkout, $assignment->inboxId);
    }
}
