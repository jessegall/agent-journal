<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\ContainerManifest;
use App\Agents\Drivers\Enums\StartProfileType;
use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Agents\Exceptions\ManifestRefused;
use App\Agents\SecurityOptions;
use App\Agents\Values\SessionWorkspace;
use App\Hosts\ArrangementSetting;
use App\Hosts\Exceptions\AccountFolderInvalid;
use App\Hosts\Exceptions\WorkspaceSourceMissing;
use App\Hosts\HelperContainerRunner;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Models\Agents\AgentRuntime;
use App\Models\Sessions\SessionProcess;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Values\FrozenGrant;
use App\Sessions\Values\FrozenWorkspace;
use App\Sessions\Values\GrantedProject;
use App\Sessions\Values\SessionContainer;
use App\Sessions\Values\StartPolicy;
use App\Support\HelperMounts;
use App\Values\SelectedAccount;
use Illuminate\Container\Attributes\Config;
use PhpOption\Some;

/**
 * The container a contained session's start runs in: its frozen policy's image, budgets and access, its workspace,
 * its own account folder and history, its plan's files and its own network, under the agent containers' seccomp
 * profile. A session without a frozen policy that runs in its own container is refused.
 */
final readonly class SessionContainers
{
    public function __construct(
        private SessionPolicyReader $policies,
        private ArrangementSetting $arrangement,
        private DriverProfileRegistry $drivers,
        private HelperContainerRunner $runs,
        #[Config('journal.agents.development_binaries')]
        private string $developmentBinaries,
        #[Config('journal.agents.security_profiles')]
        private string $securityProfiles,
    ) {}

    /**
     * @throws ManifestRefused
     * @throws WorkspaceSourceMissing
     * @throws AccountFolderInvalid
     */
    public function of(AgentRuntime $runtime, SessionProcess $start): SessionContainer
    {
        $sessionId = $runtime->agent_session_id;

        $isOwnContainer = $this->policies->isFrozenFor($sessionId)
            && $this->policies->policyFor($sessionId)->runsInOwnContainer();

        if (! $isOwnContainer) {
            throw ManifestRefused::because(
                'a contained session runs only in its own container, from its frozen policy',
            );
        }

        $policy = $this->policies->policyFor($sessionId);

        $account = new SelectedAccount(
            $start->account_identity,
            $runtime->family,
            $start->directory,
            $start->account_generation,
        );

        // The account and session mounts follow the current project's arrangement; each project has its own rules.
        $rules = $this->arrangement->mountRules(
            $account,
            $policy->execution->currentWorkspace()->map(fn (FrozenWorkspace $workspace) => $workspace->chosen()),
            $this->drivers->ofFamily($runtime->family)->containerMounts(),
        );

        // Every driver starts protected: its own user reads the sign-in, the commands its model runs cannot.
        $startProfile = StartProfileType::ProtectedAccount;

        $granted = array_map(
            fn (FrozenGrant $grant) => $this->granted($grant, $account, $runtime, $start, $policy),
            $policy->execution->grants,
        );

        $manifest = ContainerManifest::compile(
            $sessionId,
            $runtime->session->frozenDriverImage(),
            $policy->execution->forDriverScreen($runtime->has_screen),
            $this->arrangement->sessionContainerName($sessionId),
            $rules,
            null,
            SecurityOptions::agent($this->securityProfiles),
            $startProfile,
            $this->arrangement->labelsFor($sessionId, $account),
            $granted,
            $policy->execution->selectedFolder(),
        );

        return new SessionContainer($manifest->withDevelopmentBinaries($this->developmentBinaries)->preparedBy([
            $this->runs->socketFolders($sessionId),
            ...array_merge(...array_map(
                fn (GrantedProject $project) => $this->workspacePreparations($project->rules, $project->workspace),
                $granted,
            )),
            ...$this->runs->accountFolderChecks(
                $account->folder(),
                $manifest->accountMountPoints(),
                $manifest->accountScratchPoints(),
            ),
        ]));
    }

    /**
     * A writer works in its own worktree only on a host that proved its scoped Git view.
     *
     * @throws ManifestRefused
     */
    private function assertWorktreeProved(SessionWorkspace $workspace, AgentRuntime $runtime): void
    {
        if ($workspace->isWorktree() && $workspace->isWritable && ! $runtime->host->provesWritableWorktrees()) {
            throw ManifestRefused::because(
                'a writer works in its own worktree only on a host that proved its scoped Git view',
            );
        }
    }

    /**
     * A project the start may reach, prepared and mounted like the workspace by its own source's rules, in its own
     * folder under /projects; the start writes there only where its grant allows writes and its processes may change
     * files, since host paths say nothing of a folder in a container.
     *
     * @throws ManifestRefused
     * @throws WorkspaceSourceMissing
     * @throws AccountFolderInvalid
     */
    private function granted(
        FrozenGrant $grant,
        SelectedAccount $account,
        AgentRuntime $runtime,
        SessionProcess $start,
        StartPolicy $policy,
    ): GrantedProject {
        $isWritable = $grant->access->permitsWrites() && $policy->access->processes->allowsFileChanges();
        $workspace = SessionWorkspace::ofFrozen($grant->workspace, $start->agent_id, $isWritable);

        $this->assertWorktreeProved($workspace, $runtime);

        $rules = $this->arrangement->mountRules(
            $account,
            Some::create($grant->workspace->chosen()),
            $this->drivers->ofFamily($runtime->family)->containerMounts(),
        );

        $mount = $rules->workspaceMount($runtime->canonical_folder, Some::create($workspace));
        $folder = $grant->containerFolder();

        return new GrantedProject($rules, $workspace, $isWritable ? $mount->at($folder) : $mount->readOnlyAt($folder));
    }

    /**
     * The runs that make the workspace ready before the container mounts it: the source checked or filled, and for an
     * agent that works in a worktree its own worktree of the source made or reopened.
     *
     * @return list<HostContainerRunPayload>
     */
    private function workspacePreparations(HelperMounts $rules, SessionWorkspace $workspace): array
    {
        $source = $rules->workspaceSource;

        if ($source === null) {
            return [];
        }

        $prepared = $source->preparations($this->runs);

        if (! $workspace->isWorktree()) {
            return $prepared;
        }

        return [
            ...$prepared,
            $this->runs->worktreePreparation($source, $workspace->environmentId, $workspace->agentId),
        ];
    }
}
