<?php

declare(strict_types=1);

namespace Domain\Dispatch\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\AssignmentData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Dispatch\Data\DispatchAgentData;
use Domain\Dispatch\Data\DispatchedAgentData;
use Domain\Dispatch\Exceptions\DispatchRefused;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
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
        $origin = $this->current->origin()->getOrThrow(DispatchRefused::noLiveRun());
        $parent = $this->agents->forActor($actor)->getOrThrow(DispatchRefused::noLiveRun());

        $this->profiles->requireJournalDispatch($actor->getKey());

        $request = $this->requestOf($origin, $command->profileId, $data);

        foreach ($this->agents->previousAssignment($actor->getKey(), $request) as $earlier) {
            return $this->receiptOf($earlier, $parent);
        }

        $profile = $this->profiles->lockedOffered($command->profileId)->getOrThrow(ProfileRefused::unavailable());
        $mode = $data->modeFor($profile->access->writesFiles());

        $account = Account::query()
            ->heldFor($profile->program)
            ->newestFirst()
            ->option()
            ->getOrThrow(DispatchRefused::noAccount());

        $start = StartConversationData::from(['label' => $data->name, 'agent' => $this->agentOf($profile, $data)]);
        $conversation = $this->agents->startConversation($account->id, $start);
        $childActorId = $conversation->agentActorId;

        $this->profiles->addAgent($profile->id, $childActorId);

        $brief = $this->inboxes->createMessage($conversation->inboxId, $request->message);

        $this->agents->assignSubagent($actor->getKey(), $childActorId, $conversation->inboxId, $brief->id, $request);

        $checkout = $this->projects->createSubagentCheckout(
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
     * The request the parent's run made, which a retry with the same inputs or key matches.
     */
    private function requestOf(RunOrigin $origin, string $profileId, DispatchAgentData $data): AssignmentData
    {
        $modeKey = $data->modeKey();

        return AssignmentData::forRequest(
            $origin,
            $profileId,
            $data->name,
            $data->work,
            $modeKey,
            $data->key(),
        );
    }

    /**
     * The receipt of an earlier dispatch of the same request, refused once its subagent or its folder is gone.
     */
    private function receiptOf(AgentAssignmentResource $earlier, Agent $parent): DispatchedAgentData
    {
        $gone = DispatchRefused::assignmentGone();
        $checkout = $this->projects->subagentCheckout($earlier->inboxId)->getOrThrow($gone);
        $childActor = $this->actors->find($earlier->childActorId)->getOrThrow($gone);
        $child = $this->agents->forActor($childActor)->getOrThrow($gone);

        return DispatchedAgentData::ofEarlier($child, $parent, $checkout, $earlier->inboxId);
    }

    /**
     * The new agent on the profile's driver, model and effort, with the name the parent gave.
     */
    private function agentOf(Profile $profile, DispatchAgentData $data): CreateAgentData
    {
        return CreateAgentData::from([
            'name' => $data->name,
            'driver' => $profile->program->agentDriver()::key(),
            'model' => $profile->model,
            'effort' => $profile->effort,
        ]);
    }
}
