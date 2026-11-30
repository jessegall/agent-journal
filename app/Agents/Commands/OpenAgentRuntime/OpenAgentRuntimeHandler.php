<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenAgentRuntime;

use App\Accounts\Contracts\ActiveAccountReader;
use App\Accounts\ExclusiveAccountStart;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\DriverCapability;
use App\Agents\Enums\ExecutionModeType;
use App\Agents\Exceptions\StartRootRefused;
use App\Agents\Values\RuntimeIntent;
use App\Bus\Contracts\CommandHandler;
use App\Contracts\Work\ActorStackSessions;
use App\Exceptions\HostUnavailable;
use App\Exceptions\StartRefused;
use App\Hosts\ArrangementSetting;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Projects\Host;
use App\Models\Projects\ProjectImport;
use App\Models\Sessions\SessionPolicy;
use App\Projects\Enums\ProjectSourceType;
use App\Sessions\AgentSessions;
use App\Sessions\Contracts\BuiltInStartProfiles;
use App\Sessions\Contracts\ProfileSelections;
use App\Sessions\OpenedRuntime;
use App\Sessions\PendingStartRegistration;
use App\Sessions\StartSessions;
use App\Sessions\Values\FrozenWorkspace;
use App\Support\ContainerAdmission;
use App\Values\ModelSelection;
use App\Values\ProfileKey;
use Illuminate\Support\Str;

final readonly class OpenAgentRuntimeHandler implements CommandHandler
{
    public function __construct(
        private ActorStackSessions $stackSessions,
        private StartSessions $starts,
        private AgentSessions $sessions,
        private ActiveAccountReader $accounts,
        private PendingStartRegistration $pendingStarts,
        private ArrangementSetting $arrangement,
        private BuiltInStartProfiles $builtInProfiles,
        private ContainerAdmission $containers,
        private DriverCatalogue $drivers,
        private ProfileSelections $profiles,
        private ExclusiveAccountStart $accountSharing,
    ) {}

    public function handle(OpenAgentRuntimeCommand $command): OpenedRuntime
    {
        $host = Host::query()->find($command->hostId);

        if ($host === null) {
            throw HostUnavailable::forHost($command->hostId);
        }

        if (! $host->permitsFolder($command->folder)) {
            throw StartRootRefused::outsideRoots($command->folder);
        }

        $parent = $this->parentSessionFor($command);

        $intent = new RuntimeIntent(
            $host->id,
            $command->folder,
            $command->driver,
            $command->driverBuild,
            $command->profile,
            $command->driverType,
            $command->model,
            $command->effort,
            $command->firstMessage,
            $command->shouldSaveDriverType,
        );

        $agent = Agent::query()->findOrFail($command->agentId);

        $requestId = $this->sessions->lockForStart(
            $agent,
            fn () => (string) Str::ulid(),
        );

        $agent->refresh();
        $workspace = FrozenWorkspace::ofAgent($agent);

        if ($workspace->isEmpty()) {
            throw StartRootRefused::unassignedAgent();
        }

        // The built-in profiles are installed by the first read of one, so the agent's profile exists from here on.
        $policy = $this->builtInProfiles->policyFor($agent->profile_key);

        // The agent's profile supplies the model when the start names none.
        $selection = $this->profiles->select(
            ProfileKey::from($agent->profile_key),
            ModelSelection::fromInput($command->model),
            $command->driver,
            null,
        )->selection;

        $pinned = $this->drivers->pinned($command->driver, $command->driverType);
        $this->arrangement->assertContainable($pinned->support->supportOf(DriverCapability::RunContained));

        $mode = $policy->execution->mode;
        $workspace->forAll(fn (FrozenWorkspace $workspace) => $this->assertImportPlacement($workspace, $host, $mode));

        if ($host->isRevoked()) {
            throw HostUnavailable::forHost($host->id);
        }

        $this->arrangement->assertFits($host);

        if ($mode === ExecutionModeType::RequiredContainer && $host->runsPlacement($mode)) {
            $this->containers->admit($selection->driver, $policy->execution);
        }

        $account = $this->accounts->forStart($selection->driver);
        $this->accountSharing->assertCanStart($pinned, $account);

        $started = $this->starts->start(
            $agent,
            $selection,
            $requestId,
            $parent,
            $intent,
        );

        $this->pendingStarts->register($started->session, $account);
        SessionPolicy::create(
            $started->session,
            $workspace,
            $policy,
            $agent->project_revision,
            AgentProjectGrant::resolveFrozenOfAgent($agent),
        );

        return $started->opened();
    }

    private function assertImportPlacement(FrozenWorkspace $workspace, Host $host, ExecutionModeType $mode): void
    {
        if ($workspace->sourceType !== ProjectSourceType::Import) {
            return;
        }

        $import = ProjectImport::findReadyById($workspace->sourceId);

        if ($import === null || ! $import->hostCanRun($host, $mode)) {
            throw StartRefused::importHostUnavailable();
        }
    }

    /**
     * An actor working in a session opens only a child of it, on that session's host and inside its folder; an actor
     * that works in none opens a top-level runtime anywhere its host permits.
     *
     * @throws StartRootRefused
     */
    private function parentSessionFor(OpenAgentRuntimeCommand $command): AgentSession|null
    {
        $sessionId = $this->stackSessions->admittableSessions()[0] ?? null;

        if ($sessionId === null) {
            return null;
        }

        $parent = AgentSession::query()->findOrFail($sessionId);
        $parentRuntime = AgentRuntime::query()->ofAgentSession($parent->id)->first();

        if ($parentRuntime === null
            || $parentRuntime->host_id !== $command->hostId
            || ! str_starts_with($command->folder, rtrim($parentRuntime->canonical_folder, '/'))) {
            throw StartRootRefused::foreignToAgent();
        }

        return $parent;
    }
}
