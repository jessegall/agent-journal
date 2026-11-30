<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Files\Contracts\WorkspaceSource;
use App\Files\ManifestMount;
use App\Hosts\Exceptions\AccountFolderInvalid;
use App\Hosts\Exceptions\ArrangementUnknown;
use App\Hosts\Exceptions\DriverNotContainable;
use App\Hosts\Exceptions\InstallationNameMissing;
use App\Hosts\Exceptions\RunnerArrangementRefused;
use App\Hosts\Exceptions\WorkspaceSourceMissing;
use App\Hosts\Exceptions\WorkspaceSourcesInvalid;
use App\Hosts\Protocol\Payloads\HostContainerLabelPayload;
use App\Models\Projects\Host;
use App\Models\Projects\ProjectBinding;
use App\Models\Projects\ProjectImport;
use App\Projects\Enums\ArrangementType;
use App\Projects\Enums\LocationRefusal;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Exceptions\HostArrangementRefused;
use App\Projects\Values\ProjectWorkspace;
use App\Support\HelperMounts;
use App\Values\OperationSupport;
use App\Values\SelectedAccount;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The arrangement this journal runs its agents in, read once from AGENTS_ARRANGEMENT; the one place that answers it,
 * so no code reads the setting itself.
 */
final readonly class ArrangementSetting
{
    /**
     * The one environment version 6 runs per installation, whose workspace source a contained start mounts; the
     * skill conditions read the same name.
     */
    public const string ENVIRONMENT = 'main';

    private function __construct(
        public ArrangementType $arrangement,
        private string $installationName,
        private WorkspaceSources $workspaceSources,
    ) {}

    /**
     * @throws ArrangementUnknown
     * @throws InstallationNameMissing
     * @throws WorkspaceSourcesInvalid
     */
    public static function fromConfig(string $value, string $installationName, string $workspaces): self
    {
        $arrangement = ArrangementType::tryFrom($value) ?? throw ArrangementUnknown::for($value);

        if ($arrangement->isContained() && $installationName === '') {
            throw InstallationNameMissing::whenContained();
        }

        return new self($arrangement, $installationName, WorkspaceSources::fromJson($workspaces, $installationName));
    }

    /**
     * The mounts a helper container may have here; contained, its workspace is the source of the agent's chosen
     * workspace and the one account folder it may mount is the session's own, when it has an account. A contained
     * start whose workspace has no source is refused before any container exists.
     *
     * @param  Option<ProjectWorkspace>  $workspace
     * @param  list<ManifestMount>  $driverMounts  the mounts the session's driver adds
     *
     * @throws WorkspaceSourceMissing
     * @throws AccountFolderInvalid
     */
    public function mountRules(
        SelectedAccount|null $account,
        Option $workspace,
        array $driverMounts,
    ): HelperMounts {
        if (! $this->arrangement->isContained()) {
            return HelperMounts::local();
        }

        $accountSource = $account === null ? null : HelperMounts::accountFolder($account->folder());

        if ($workspace->isEmpty()) {
            return HelperMounts::containedScratch($this->installationName, $accountSource, $driverMounts);
        }

        return HelperMounts::contained(
            $this->installationName,
            $accountSource,
            $this->sourceOf($workspace->get()),
            $driverMounts,
        );
    }

    public function scratchFolderDescription(): string
    {
        if ($this->arrangement->isContained()) {
            return 'Files in its scratch folder are lost when its container ends.';
        }

        return 'The agent keeps an empty folder of its own for its files.';
    }

    /**
     * The source an agent's chosen workspace comes from: the installation's configured source for its own
     * environment, the folder a binding registered on its own host, or the volume of a published import.
     *
     * @throws WorkspaceSourceMissing
     */
    public function sourceOf(ProjectWorkspace $workspace): WorkspaceSource
    {
        return match ($workspace->sourceType) {
            ProjectSourceType::Installation => $this->installationSource(),
            ProjectSourceType::Binding => $this->linkedSource($workspace),
            ProjectSourceType::Import => $this->importSource($workspace),
        };
    }

    private function linkedSource(ProjectWorkspace $workspace): LinkedFolderWorkspace
    {
        $binding = ProjectBinding::findServingInstall($workspace->sourceId)
            ?? throw WorkspaceSourceMissing::forLinkedFolder($workspace->sourceId);

        return LinkedFolderWorkspace::of($binding);
    }

    private function importSource(ProjectWorkspace $workspace): ImportVolumeWorkspace
    {
        $import = ProjectImport::findReadyById($workspace->sourceId) ?? throw WorkspaceSourceMissing::forImport();

        return ImportVolumeWorkspace::of($import);
    }

    /**
     * The workspace source of the installation's own environment.
     *
     * @throws WorkspaceSourceMissing
     */
    public function installationSource(): WorkspaceSource
    {
        return $this->workspaceSources->for(self::ENVIRONMENT);
    }

    /**
     * Why an agent cannot be started in the installation's own environment now: a contained journal without a
     * workspace source for it.
     *
     * @return Option<LocationRefusal>
     */
    public function installationRefusal(): Option
    {
        if ($this->arrangement->isContained() && ! $this->workspaceSources->has(self::ENVIRONMENT)) {
            return new Some(LocationRefusal::SourceMissing);
        }

        return None::create();
    }

    /**
     * Whether an agent of the installation's own environment may work in a Git worktree of its own: a contained
     * journal whose source for it is a Git repository with a commit.
     */
    public function offersInstallationWorktree(): bool
    {
        return $this->arrangement->isContained()
            && $this->workspaceSources->has(self::ENVIRONMENT)
            && $this->workspaceSources->for(self::ENVIRONMENT)->offersWorktree();
    }

    /**
     * The name a contained session's container and its own network share on the agent daemon: the installation name
     * and the session, so the host's sweep distinguishes this installation's sessions.
     */
    public function sessionContainerName(string $sessionId): string
    {
        return "{$this->installationName}-{$sessionId}";
    }

    /**
     * The labels of a contained session's container: the session and its account's folder; the host adds its own.
     *
     * @return list<HostContainerLabelPayload>
     */
    public function labelsFor(string $sessionId, SelectedAccount $account): array
    {
        return [
            HostContainerLabelPayload::from(['name' => ContainerLabels::SESSION, 'value' => $sessionId]),
            HostContainerLabelPayload::from(['name' => ContainerLabels::ACCOUNT, 'value' => $account->folder()]),
        ];
    }

    /**
     * @throws HostArrangementRefused
     */
    public function assertFits(Host $host): void
    {
        if ($host->arrangement === $this->arrangement || $host->isConnectedFolderRelay()) {
            return;
        }

        throw $this->arrangement->isContained()
            ? HostArrangementRefused::localHost()
            : HostArrangementRefused::containedHost();
    }

    /**
     * Refuses, contained, a driver whose capabilities say it cannot run in a container, with their reason.
     *
     * @throws DriverNotContainable
     */
    public function assertContainable(OperationSupport $runContained): void
    {
        if ($this->arrangement->isContained() && ! $runContained->isAllowed()) {
            throw DriverNotContainable::because((string) $runContained->reason);
        }
    }

    /**
     * Refuses a sign-in runner of the other arrangement.
     *
     * @throws RunnerArrangementRefused
     */
    public function assertRunnerFits(ArrangementType $runner): void
    {
        if ($runner !== $this->arrangement) {
            throw RunnerArrangementRefused::between($this->arrangement, $runner);
        }
    }
}
