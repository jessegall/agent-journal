<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Delegation\Dto\DispatchRequest;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Profiles\ProfilesApi;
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

        $earlierAssignment = $this->agents->previousAssignment(
            $actor->getKey(),
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
        );

        foreach ($earlierAssignment as $earlier) {
            return $this->receiptOf($earlier, $parent);
        }

        $profile = $this->profiles->lockedOfferedOrFail($command->profileId);
        $mode = $data->modeFor($profile->access->writesFiles());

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

        $childActorId = $conversation->agentActorId;

        $this->profiles->addAgent($profile->id, $childActorId);

        $brief = $this->inboxes->createMessage($conversation->inboxId, $data->work);

        $this->agents->assignSubagent(
            $actor->getKey(),
            $childActorId,
            $conversation->inboxId,
            $brief->id,
            $request->subject,
            $request->requestDigest,
            $request->inputDigest,
        );

        $checkout = $this->projects->startSubagentCheckout(
            $origin->runId,
            $childActorId,
            $conversation->inboxId,
            $mode,
        );

        $childActor = $this->actors->findOrFail($childActorId);
        $child = $this->agents->forActor($childActor)->get();

        return DispatchedAgentData::of($child, $parent, $checkout, $mode, $conversation->inboxId);
    }

    /**
     * The receipt of an earlier dispatch of the same request, refused once its subagent or its folder is gone.
     */
    private function receiptOf(AgentAssignmentResource $earlier, AgentResource $parent): DispatchedAgentData
    {
        $gone = DelegationRefused::assignmentGone();
        $checkout = $this->projects->subagentCheckout($earlier->inboxId)->getOrThrow($gone);
        $childActor = $this->actors->find($earlier->childActorId)->getOrThrow($gone);
        $child = $this->agents->forActor($childActor)->getOrThrow($gone);

        return DispatchedAgentData::ofEarlier($child, $parent, $checkout, $earlier->inboxId);
    }
}
