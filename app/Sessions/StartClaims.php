<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Accounts\AccountStartRecipe;
use App\Accounts\AccountStartSettings;
use App\Agents\Drivers\Contracts\UnstartableDriver;
use App\Events\Sessions\AccountSettingsRequested;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Projects\PlacementGrant;
use App\Models\Projects\ProjectBinding;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Exceptions\BindingRuntimeRefused;
use App\Projects\Values\PlacementTuple;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Exceptions\StartClaimRefused;

/**
 * Takes a pending start for the host it is assigned to, with the recipe the driver's adapter checked; another host's
 * start is refused. A build that cannot start here ends the start stopped, and a missing sign-in method rolls the claim
 * back. Hosts and the journal itself claim this way.
 */
final readonly class StartClaims
{
    public function __construct(
        private StartExtensionRequests $extensions,
        private StartHeartbeats $heartbeats,
        private SessionPolicyReader $policies,
    ) {}

    /**
     * @throws StartClaimRefused
     * @throws BindingRuntimeRefused when the agent's placement on its linked folder changed since it was granted
     */
    public function claim(string $hostId, string $sessionId): ClaimedStart|null
    {
        $runtime = AgentRuntime::findForSession($sessionId)
            ?? throw StartClaimRefused::withoutRuntime($sessionId);

        if (! $runtime->isAssignedTo($hostId)) {
            throw StartClaimRefused::onAnotherHost($sessionId, $hostId);
        }

        $this->assertPlacementHolds($runtime);

        $start = $this->claimFor($hostId, $sessionId);

        if ($start === null) {
            return null;
        }

        try {
            $this->assertStartable($start);
        } catch (UnstartableDriver $refusal) {
            // The driver's build cannot start here at all: the start ends with the reason, and its session and
            // runtime end as a reported exit ends them, so the agent can start again.
            $this->heartbeats->refuseStart($start, $refusal->getMessage());

            return null;
        }

        return new ClaimedStart(
            $start->start_key,
            $start->session_id,
            SessionRequest::resolveConversationTargetOf($start->session_id),
            SessionRequest::isConversationRequired($start->session_id),
        );
    }

    /**
     * Refuses the claim of a start whose agent was placed on a linked folder when that placement no longer matches its
     * grant whole: another root, generation, host or agent, or a revoked grant, even on the same host.
     *
     * @throws BindingRuntimeRefused
     */
    private function assertPlacementHolds(AgentRuntime $runtime): void
    {
        $agentSession = AgentSession::query()->findOrFail($runtime->agent_session_id);
        $grant = PlacementGrant::findForAgent($agentSession->agent_id);

        if ($grant === null || ! $this->policies->isFrozenFor($agentSession->id)) {
            return;
        }

        $policy = $this->policies->policyFor($agentSession->id);
        $workspace = $policy->execution->workspace;

        if ($workspace?->sourceType !== ProjectSourceType::Binding || $workspace->sourceId !== $grant->source_id) {
            return;
        }

        $binding = ProjectBinding::findLockedById($grant->source_id);
        $grant->assertPlaces(PlacementTuple::current($binding, $agentSession->agent()->firstOrFail()));
    }

    /**
     * Refuses a start on a saved account whose driver build cannot start here; a start on a machine's own login runs
     * the machine's own driver, which the journal does not install.
     *
     * @throws UnstartableDriver
     */
    private function assertStartable(SessionProcess $start): void
    {
        if ($start->directory === null) {
            return;
        }

        $session = AgentSession::query()->findOrFail($start->session_id);
        $this->settingsOf($start, $session, $start->directory);
    }

    /**
     * The recipe a taken start's driver runs with, built again for each process of the start, so no secret of it is
     * kept between them.
     *
     * @throws UnstartableDriver
     */
    public function recipeOf(SessionProcess $start): AccountStartRecipe
    {
        $session = AgentSession::query()->findOrFail($start->session_id);

        return $this->settingsOf($start, $session, $start->directory)
            ->recipeFor($session->selection->driver, $start->transport_profile);
    }

    /**
     * The start's recipe for its container, where the account folder is mounted at the given folder.
     *
     * @throws UnstartableDriver
     */
    public function containedRecipeOf(SessionProcess $start, string $accountFolder): AccountStartRecipe
    {
        $session = AgentSession::query()->findOrFail($start->session_id);

        return $this->settingsOf($start, $session, $accountFolder)
            ->recipeFor($session->selection->driver, $start->transport_profile);
    }

    /**
     * @throws UnstartableDriver
     */
    private function settingsOf(SessionProcess $start, AgentSession $session, string $directory): AccountStartSettings
    {
        $driver = $session->selection->driver;
        $settings = new AccountStartSettings();
        $requested = new AccountSettingsRequested($driver, $start->account_identity, $directory, $settings);
        $this->extensions->accountSettings($requested);

        return $settings;
    }

    /**
     * The pending start of the session, taken by the host that will make its process; none when it was cancelled or
     * taken already. A start whose session ended is cancelled instead, so no process starts for it.
     */
    private function claimFor(string $hostId, string $sessionId): SessionProcess|null
    {
        $start = SessionProcess::query()->supervised()
            ->ofSessions([$sessionId])
            ->pending()
            ->lockForUpdate()
            ->first();

        if ($start === null) {
            return null;
        }

        $agentSession = AgentSession::query()->findOrFail($sessionId);

        if (! $agentSession->isActive()) {
            $start->cancelPending();

            return null;
        }

        $start->claimOn($hostId);

        return $start;
    }
}
