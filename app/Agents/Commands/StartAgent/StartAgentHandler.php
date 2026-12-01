<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartAgent;

use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Contracts\PinnedBuilds;
use App\Agents\Drivers\Exceptions\ResumeRefused;
use App\Agents\Enums\ConversationModeType;
use App\Agents\Enums\ExecutionModeType;
use App\Agents\Exceptions\StartPreviewStale;
use App\Agents\Resolvers\Support\PendingStartSecrets;
use App\Agents\Values\RuntimeIntent;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\StartAccepted;
use App\Exceptions\AgentBusy;
use App\Exceptions\HostUnavailable;
use App\Exceptions\StartRefusalReplayed;
use App\Exceptions\StartRefused;
use App\Exceptions\StartRequestConflict;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverConversation;
use App\Models\Drivers\DriverSwitch;
use App\Models\Projects\Host;
use App\Models\Sessions\SessionPolicy;
use App\Models\Sessions\SessionRequest;
use App\Sessions\AgentSessions;
use App\Sessions\AgentTurnRequests;
use App\Sessions\Enums\ResumeRefusal;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\InitialTurnRequestSettlement;
use App\Sessions\PendingStartRegistration;
use App\Sessions\StartedAgent;
use App\Sessions\StartLogins;
use App\Sessions\StartReceipt;
use App\Sessions\StartSessions;
use App\Sessions\Values\FrozenWorkspace;
use App\Sessions\Values\WorkspaceIdentity;
use App\Support\ContainerAdmission;
use App\Values\MachineLogin;
use App\Values\StackTarget;
use App\Values\StartRequest;
use Generator;
use PhpOption\Option;

/**
 * Starts inside the command's transaction: the request's record first, locked, so a repeat finds its start or refusal;
 * then the session under the agent's shared lifecycle lock, which a retirement waits for. The host is told after the
 * commit and reads its token and settings itself.
 */
final readonly class StartAgentHandler implements CommandHandler
{
    public function __construct(
        private StartSessions $starts,
        private AgentSessions $sessions,
        private StartLogins $logins,
        private PendingStartRegistration $pendingStarts,
        private PendingStartSecrets $pendingSecrets,
        private ContainerAdmission $containers,
        private AgentTurnRequests $turnRequests,
        private PinnedBuilds $builds,
        private DriverCatalogue $drivers,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, StartReceipt>
     *
     * @throws StartPreviewStale
     * @throws StartRequestConflict
     * @throws StartRefusalReplayed
     * @throws StartRefused
     * @throws AgentBusy
     */
    public function handle(StartAgentCommand $command): Generator
    {
        $request = $command->request;
        $dispatcher = $command->dispatchedBy();

        if ($request->previewRevision !== null && $request->previewRevision !== $this->drivers->revision()) {
            throw StartPreviewStale::since($request->previewRevision, $this->drivers->revision());
        }

        $pinned = $this->drivers->pinned(
            $request->selection->driver,
            $request->driverType,
            $request->neededCapabilities(),
        );

        $record = SessionRequest::create(
            $request,
            $pinned,
            $dispatcher,
        );

        // A replay of a start interrupted before its receipt resumes from the evidence its key holds: a session it
        // started, else it starts again.
        if ($record->session_id !== null) {
            $session = AgentSession::query()->findOrFail($record->session_id);

            return $this->receiptOf($request, $session, false);
        }

        // Reserve before reading the workspace, then admit the container and account before opening a session.
        $agent = Agent::query()->findOrFail($request->agentId);
        $this->sessions->reserveStart($agent);
        $agent->refresh();
        $workspace = FrozenWorkspace::ofAgent($agent);
        $this->assertResume($request, WorkspaceIdentity::of($workspace, $agent->project_revision));
        $runtime = $this->hostRuntimeOf($request, $agent, $workspace);

        if (DriverSwitch::findOpenOf($agent->id)?->stage->blocksWriter() === true) {
            throw AgentBusy::forAgent($agent->id);
        }

        if ($request->execution()->mode === ExecutionModeType::RequiredContainer) {
            $this->containers->admit($request->selection->driver, $request->execution());
        }

        $login = $this->logins->forStart(
            $this->machineLoginOf($agent, $runtime),
            $pinned,
            $request->selection->driver,
            $request->chosenAccount,
        );

        $parent = $request->parentSessionId === null
            ? null
            : AgentSession::query()->findOrFail($request->parentSessionId);

        $started = $this->starts->startInTransaction(
            $agent,
            $request->selection,
            $request->requestId,
            $parent,
            $runtime,
            $request->conversationId,
        );

        $started->session->keepDriverLabel($record->driver_label);
        $this->pendingStarts->register($started->session, $login);
        $this->requestTurnOnHost($started);

        SessionPolicy::create(
            $started->session,
            $workspace,
            $request->policy,
            $agent->project_revision,
            AgentProjectGrant::resolveFrozenOfAgent($agent),
        );

        $record->startedAs($started->session);
        $this->pendingSecrets->keep($request->requestId, $started);

        yield new AfterCommit(new StartAccepted(
            $request->requestId,
            $request->agentId,
            $started->session->id,
            $parent?->agent_id,
        ));

        return $this->receiptOf($request, $started->session, true);
    }

    private function assertResume(StartRequest $request, string $identity): void
    {
        if ($request->conversationMode !== ConversationModeType::Resume) {
            return;
        }

        if ($request->conversationId === null) {
            throw ResumeRefused::because(ResumeRefusal::ConversationMissing);
        }

        $conversation = DriverConversation::findContinuable(
            $request->conversationId,
            $request->agentId,
            $request->selection->driver,
            $request->contextReference,
            $identity,
        );

        if ($conversation->native_id !== $request->conversationTarget) {
            throw ResumeRefused::because(ResumeRefusal::ConversationMissing);
        }
    }

    /**
     * A main start's runtime is placed by the workspace it freezes.
     *
     * @param  Option<FrozenWorkspace>  $workspace
     *
     * @throws HostUnavailable
     * @throws StartRefused
     */
    private function hostRuntimeOf(StartRequest $request, Agent $agent, Option $workspace): RuntimeIntent|null
    {
        if ($request->origin !== StartOriginType::MainStart) {
            return null;
        }

        $driver = $request->selection->driver;
        $build = $this->builds->versionOf($driver);

        $placement = $request->execution()->mode;

        if ($workspace->isDefined()) {
            $place = Host::resolveRunningStart($workspace->get(), $driver, $placement, $request->driverType);
        } else {
            $place = Host::resolveScratchStart($agent, $driver, $placement, $request->driverType);
            $agent->keepScratchHost($place->hostId);
        }

        return new RuntimeIntent(
            $place->hostId,
            $place->folder,
            $driver,
            $build,
            $driver,
            $request->driverType,
            $request->selection->model,
            $request->selection->effort,
            null,
            $request->savesDriverType,
        );
    }

    /**
     * The login of the agent's own machine a start there signs in with; none when it runs on no host or in a container.
     */
    private function machineLoginOf(Agent $agent, RuntimeIntent|null $runtime): MachineLogin|null
    {
        if ($runtime === null) {
            return null;
        }

        $host = Host::query()->findOrFail($runtime->hostId);

        return $agent->machineLoginOn($host);
    }

    /**
     * The host learns of a runtime it was handed by claiming a request for it, so the new runtime gets a turn request.
     */
    private function requestTurnOnHost(StartedAgent $started): void
    {
        if ($started->runtime === null) {
            return;
        }

        $this->turnRequests->request(
            new StackTarget($started->session->agent_id, $started->session->id),
            InitialTurnRequestSettlement::keyOf($started->session->id),
        );
    }

    private function receiptOf(StartRequest $request, AgentSession $session, bool $isNewSession): StartReceipt
    {
        $selection = $session->selection;

        return new StartReceipt(
            $request->requestId,
            $session->id,
            $session->agent_id,
            $selection,
            $isNewSession,
            $request->conversationMode,
            StartReceipt::ACTUAL_MODEL_NOT_REPORTED,
        );
    }
}
