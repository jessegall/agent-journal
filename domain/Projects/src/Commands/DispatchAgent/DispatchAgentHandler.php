<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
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
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Data\DispatchAgentData;
use Domain\Projects\Data\DispatchedAgentData;
use Domain\Projects\Dto\CheckoutPlacement;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectRunCheckout;

#[Handles(DispatchAgentCommand::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class DispatchAgentHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $current,
        private ActorsApi $actors,
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private ProfilesApi $profiles,
    ) {}

    /**
     * The receipt of the new subagent, or the first receipt of the same request.
     */
    public function handle(DispatchAgentCommand $command, Actor $actor, DispatchAgentData $data): DispatchedAgentData
    {
        $origin = $this->current->origin()->getOrThrow(ProjectRefused::dispatch('live_run'));
        $parent = $this->agents->forActor($actor)->getOrThrow(ProjectRefused::dispatch('live_run'));

        $this->profiles->requireJournalDispatch($actor->getKey());

        $request = $this->requestOf($origin, $command->profileId, $data);

        foreach ($this->agents->previousAssignment($actor->getKey(), $request) as $earlier) {
            return $this->receiptOf($earlier, $parent);
        }

        $profile = $this->profiles->lockedOffered($command->profileId)->getOrThrow(ProfileRefused::unavailable());
        $owner = $this->mountedCheckoutOf($origin);

        $this->assertDirect($data->modeFor($profile->access->writesFiles()));

        $account = Account::query()
            ->heldFor($profile->program)
            ->newestFirst()
            ->option()
            ->getOrThrow(ProjectRefused::dispatch('account'));
        $start = StartConversationData::from(['label' => $data->name, 'agent' => $this->agentOf($profile, $data)]);
        $conversation = $this->agents->startConversation($account->id, $start);

        $this->profiles->addAgent($profile->id, $conversation->agentActorId);

        $brief = $this->inboxes->createMessage($conversation->inboxId, $request->message);

        $childActorId = $conversation->agentActorId;

        $this->agents->assignSubagent($actor->getKey(), $childActorId, $conversation->inboxId, $brief->id, $request);

        $childActor = $this->actors->findOrFail($conversation->agentActorId);
        $share = ProjectCheckout::createShare($childActor, $owner, CheckoutPlacement::reader($conversation->inboxId));
        $child = $this->agents->forActor($childActor)->get();

        return DispatchedAgentData::of($child, $parent, $share, $conversation->inboxId);
    }

    /**
     * The request the parent's run made, which a retry with the same inputs or key matches.
     */
    private function requestOf(RunOrigin $origin, string $profileId, DispatchAgentData $data): AssignmentData
    {
        $modeKey = $data->modeKey();

        return AssignmentData::forRequest($origin, $profileId, $data->name, $data->work, $modeKey, $data->key());
    }

    /**
     * The receipt of an earlier dispatch of the same request.
     */
    private function receiptOf(AgentAssignmentResource $earlier, Agent $parent): DispatchedAgentData
    {
        $share = ProjectCheckout::query()->ofAssignment($earlier->inboxId)->firstOrFail();
        $childActor = $this->actors->findOrFail($earlier->childActorId);
        $child = $this->agents->forActor($childActor)->get();

        return DispatchedAgentData::of($child, $parent, $share, $earlier->inboxId);
    }

    /**
     * The checkout the caller's run mounted, while it is still active; a run in its scratch folder has none.
     */
    private function mountedCheckoutOf(RunOrigin $origin): ProjectCheckout
    {
        $mounted = ProjectRunCheckout::query()->ofRun($origin->runId)->option();
        $owner = $mounted->map(self::checkoutOf(...))->filter(self::isActive(...));

        return $owner->getOrThrow(ProjectRefused::dispatch('no_checkout'));
    }

    /**
     * Refuses a worktree, which a subagent that changes files needs and which is not offered yet.
     */
    private function assertDirect(DispatchMode $mode): void
    {
        if ($mode->is(DispatchMode::Worktree)) {
            throw ProjectRefused::dispatch('worktree_unavailable');
        }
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

    /**
     * The checkout the run's record names, locked.
     */
    private static function checkoutOf(ProjectRunCheckout $mounted): ProjectCheckout
    {
        return $mounted->checkout()->lockForUpdate()->firstOrFail();
    }

    /**
     * Whether the checkout has not ended.
     */
    private static function isActive(ProjectCheckout $checkout): bool
    {
        return $checkout->isActive();
    }
}
