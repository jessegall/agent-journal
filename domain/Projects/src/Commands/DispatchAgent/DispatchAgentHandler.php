<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DispatchAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Settings\Contracts\InstallationId;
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
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\DispatchAgentData;
use Domain\Projects\Data\DispatchedAgentData;
use Domain\Projects\Dto\CheckoutPlacement;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectRunCheckout;
use Generator;
use Illuminate\Container\Attributes\Config;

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
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The receipt of the new subagent, or the first receipt of the same request; a subagent that changes files gets a
     * separate copy of the project on its own branch, prepared by its job after the commit.
     *
     * @param  DispatchAgentCommand  $command
     * @param  Actor  $actor
     * @param  DispatchAgentData  $data
     * @return Generator<mixed, PrepareProjectCheckout, mixed, DispatchedAgentData>
     */
    public function handle(DispatchAgentCommand $command, Actor $actor, DispatchAgentData $data): Generator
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

        $mode = $data->modeFor($profile->access->writesFiles());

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
        $child = $this->agents->forActor($childActor)->get();

        if ($mode->is(DispatchMode::Direct)) {
            $placement = CheckoutPlacement::reader($conversation->inboxId);
            $share = ProjectCheckout::createShare($childActor, $owner, $placement);

            return DispatchedAgentData::of($child, $parent, $share, $conversation->inboxId);
        }

        $copy = $this->copyFor($childActor, $owner->project, $conversation->inboxId);

        yield new PrepareProjectCheckout($copy->project_id, $copy->operation_id);

        return DispatchedAgentData::of($child, $parent, $copy, $conversation->inboxId);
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
        $gone = ProjectRefused::dispatch('assignment_gone');
        $share = ProjectCheckout::query()->ofAssignment($earlier->inboxId)->option()->getOrThrow($gone);
        $childActor = $this->actors->find($earlier->childActorId)->getOrThrow($gone);
        $child = $this->agents->forActor($childActor)->getOrThrow($gone);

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
     * The writer subagent's worktree of the project, on a branch of its own that its parent sees, linked to its
     * assignment.
     */
    private function copyFor(Actor $child, Project $project, string $inboxId): ProjectCheckout
    {
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::Worktree]);
        $space = $this->disk->space();
        $installation = Installation::of($this->installation);
        $copy = $project->startCheckoutFor($child, $data, $installation, $space, $this->neededBytes);

        $copy->linkAssignment($this->inboxes->findOrFail($inboxId));

        return $copy;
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
