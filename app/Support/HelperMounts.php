<?php

declare(strict_types=1);

namespace App\Support;

use App\Agents\ContainerManifest;
use App\Agents\Exceptions\ManifestRefused;
use App\Agents\Values\SessionWorkspace;
use App\Files\Contracts\WorkspaceSource;
use App\Files\ManifestMount;
use App\Hosts\ContainerLabels;
use App\Hosts\Protocol\HostMountType;
use App\Hosts\Protocol\Payloads\HostContainerLabelPayload;
use App\Hosts\Protocol\Payloads\HostContainerTmpfsPayload;
use App\Hosts\Protocol\Payloads\HostContainerVolumePayload;
use App\Hosts\Protocol\Payloads\HostWorktreeViewPayload;
use PhpOption\Option;

/**
 * Which mounts a helper container may have: in the local arrangement exactly one folder of this machine at
 * /workspace; contained, mounts of the agent daemon each on a folder of its own, volumes of this installation
 * and folders under /srv/journal/, an account folder only the session's own.
 */
final readonly class HelperMounts
{
    /**
     * The agent daemon's folder every daemon bind comes from, the one the host is installed with.
     */
    public const string DATA_FOLDER = '/srv/journal';

    public const string ACCOUNTS_ROOT = self::DATA_FOLDER.'/accounts';

    /**
     * Where each process's plan files are written on the agent daemon, one folder to a session.
     */
    public const string SESSIONS_ROOT = self::DATA_FOLDER.'/sessions';

    /**
     * Where a worktree writer's container mounts each project's scoped Git view.
     */
    public const string GIT_VIEWS_FOLDER = '/run/journal-gitviews';

    /**
     * Where a contained session finds its account's own folder.
     */
    public const string ACCOUNT_TARGET = '/home/journal/.account';

    private const string PROJECTS_TARGET = self::ACCOUNT_TARGET.'/projects';

    /**
     * Where a source mounted directly keeps the journal's private state, laid over by an empty read-only folder.
     */
    private const string SELECTION_TARGET = '/run/journal-selection';

    private const string MASK_OPTIONS = 'ro,size=4k,mode=0555';

    /**
     * Where a contained session finds its plan's files, such as its skills, read-only; under /tmp, the one folder
     * outside the workspace its driver's file tools may read.
     */
    public const string SESSION_TARGET = '/tmp/journal-session';

    /**
     * The container executor's socket folder: in a contained session the session's own folder, which the agent host
     * reaches too, so the run supervisor there runs the session's parts through the executor.
     */
    public const string EXECUTOR_TARGET = '/run/journal-exec';

    /**
     * Where the agent host serves a contained session's shell bridge: its hooks reserve admitted commands there and its
     * shell claims them.
     */
    public const string BRIDGE_TARGET = '/run/journal-bridge';

    private const string PROJECT_FOLDER = '#^/projects/[0-9a-z]+(-[0-9a-z]+)*$#D';

    /**
     * Where a start with no project, or before it chose one, works.
     */
    public const string SCRATCH_FOLDER = '/projects/scratch';

    /**
     * Where a helper container, which runs the runner image, works on a workspace.
     */
    private const string HELPER_WORKSPACE = '/workspace';

    private const array CONTAINED_TARGETS = [
        self::HELPER_WORKSPACE,
        self::ACCOUNT_TARGET,
        self::PROJECTS_TARGET,
        self::SESSION_TARGET,
        self::EXECUTOR_TARGET,
        self::BRIDGE_TARGET,
    ];

    /**
     * Host folders that hold accounts, credentials or host control; no local mount may name them.
     */
    private const array PROTECTED_SOURCES = [
        '/var/run/docker.sock',
        '/run/docker.sock',
        '/.ssh',
        '/.claude',
        '/.codex',
        '/.config',
        '/Library/Keychains',
        '/etc',
    ];

    /**
     * @param  list<ManifestMount>  $driverMounts  the mounts the session's driver adds: plan files, scratch
     */
    private function __construct(
        public string|null $installationName,
        public string|null $accountSource,
        public WorkspaceSource|null $workspaceSource,
        private array $driverMounts,
    ) {}

    public static function local(): self
    {
        return new self(null, null, null, []);
    }

    /**
     * The rules of a contained session: its volumes open with the installation name, its workspace comes from its
     * environment's declared source, and the one account folder it may mount, when it has an account, is its own.
     *
     * @param  list<ManifestMount>  $driverMounts
     */
    public static function contained(
        string $installationName,
        string|null $accountSource,
        WorkspaceSource $workspaceSource,
        array $driverMounts,
    ): self {
        return new self($installationName, $accountSource, $workspaceSource, $driverMounts);
    }

    /**
     * @param  list<ManifestMount>  $driverMounts
     */
    public static function containedScratch(
        string $installationName,
        string|null $accountSource,
        array $driverMounts,
    ): self {
        return new self($installationName, $accountSource, null, $driverMounts);
    }

    /**
     * The mount that puts the start's workspace at /workspace: locally the start's own folder on this machine, or the
     * agent's worktree inside it; contained, its source's volume or server folder, which the host fills or checks
     * before the container, or the agent's own worktree inside it. A session without a project mounts scratch.
     *
     * @param  Option<SessionWorkspace>  $currentWorkspace
     */
    public function workspaceMount(string $localFolder, Option $currentWorkspace): ManifestMount
    {
        if ($currentWorkspace->isEmpty()) {
            return ManifestMount::scratch(ContainerManifest::WORKDIR);
        }

        $workspace = $currentWorkspace->get();

        if ($this->workspaceSource === null) {
            $folder = $workspace->isWorktree() ? $workspace->worktree()->under($localFolder) : $localFolder;

            return ManifestMount::bind($folder, ContainerManifest::WORKDIR, $workspace->isWritable);
        }

        if ($workspace->isWorktree()) {
            return $this->workspaceSource->mountAt($workspace->worktree(), $workspace->isWritable);
        }

        return $this->workspaceSource->mount($workspace->isWritable);
    }

    /**
     * The scoped Git view a writer in its own worktree of the source needs, named by the source's own identity: none
     * for a read-only or direct workspace, or one with no source. The view is mounted in a folder of its own, named
     * after the project's, which a pointer laid over the checkout's .git names; the source's own .git file stays.
     *
     * @return list<HostWorktreeViewPayload>
     */
    public function worktreeViews(SessionWorkspace $workspace, string $target): array
    {
        if ($this->workspaceSource === null || ! $workspace->isWorktree() || ! $workspace->isWritable) {
            return [];
        }

        $whole = $this->workspaceSource->mount(true);
        $isVolume = $whole->type === HostMountType::Volume;

        return [HostWorktreeViewPayload::from([
            'volume' => $isVolume ? $whole->source : null,
            'bindRoot' => $isVolume ? null : $whole->source,
            'reservation' => $workspace->worktreeReservation(),
            'branch' => $workspace->worktreeBranch(),
            'checkout' => trim(($whole->subpath ?? '').'/'.$workspace->worktree()->path, '/'),
            'target' => $target,
            'backlink' => self::GIT_VIEWS_FOLDER.'/'.basename($target),
        ])];
    }

    /**
     * The empty read-only folder laid over a linked folder's private .journal folder when a contained session mounts
     * it itself, so it neither reads nor writes the journal's own state there; other sources and worktrees hold none,
     * and a mask needs the folder it covers to exist.
     *
     * @param  Option<SessionWorkspace>  $workspace
     * @return list<HostContainerTmpfsPayload>
     */
    public function workspaceMasks(Option $workspace, string $folder): array
    {
        $masksJournal = $workspace->filter(
            fn (SessionWorkspace $workspace) => $workspace->isLinkedFolder() && ! $workspace->isWorktree(),
        )->isDefined();

        if ($this->workspaceSource === null || ! $masksJournal) {
            return [];
        }

        return [
            HostContainerTmpfsPayload::from(['target' => "{$folder}/.journal", 'options' => self::MASK_OPTIONS]),
        ];
    }

    /**
     * The memory folder /workspace points through, which only the selector's user may write.
     *
     * @return list<HostContainerTmpfsPayload>
     */
    public function selectionMemory(): array
    {
        return [HostContainerTmpfsPayload::from([
            'target' => self::SELECTION_TARGET,
            'options' => 'uid=10005,gid=10005,mode=0755,size=64k',
        ])];
    }

    /**
     * Whether the mounts bind an account folder at the account home.
     *
     * @param  list<ManifestMount>  $mounts
     */
    public function bindsAccount(array $mounts): bool
    {
        return array_any($mounts, fn (ManifestMount $mount) => $mount->target === self::ACCOUNT_TARGET);
    }

    /**
     * A contained session's own account folder, bound read-write at the account home so the driver can refresh its
     * sign-in; none locally or without an account.
     *
     * @return list<ManifestMount>
     */
    public function accountMounts(): array
    {
        if ($this->installationName === null || $this->accountSource === null) {
            return [];
        }

        return [ManifestMount::daemonBind($this->accountSource, self::ACCOUNT_TARGET, true)];
    }

    /**
     * The daemon path of an account's own folder under the accounts root.
     */
    public static function accountFolder(string $folder): string
    {
        return self::ACCOUNTS_ROOT.'/'.$folder;
    }

    /**
     * The mounts a contained session has beside its workspace: its own history volume over the account's projects
     * folder, which a resumed conversation takes from the session that held it, and its plan's files read-only, with
     * the mounts its driver adds. A local session has none.
     *
     * @return list<ManifestMount>
     */
    public function sessionMounts(string $sessionId, string|null $resumedSessionId): array
    {
        if ($this->installationName === null) {
            return [];
        }

        return [
            ManifestMount::volume($this->historyVolume($sessionId, $resumedSessionId), self::PROJECTS_TARGET, true),
            ManifestMount::planFiles(self::SESSION_TARGET),
            ManifestMount::daemonBind(self::SESSIONS_ROOT."/{$sessionId}/executor", self::EXECUTOR_TARGET, true),
            ManifestMount::daemonBind(self::SESSIONS_ROOT."/{$sessionId}/bridge", self::BRIDGE_TARGET, true),
            ...$this->driverMounts,
        ];
    }

    /**
     * The memory folder a local session's executor listens in, where no agent host shares the session's folder.
     *
     * @return list<HostContainerTmpfsPayload>
     */
    public function executorMemory(): array
    {
        if ($this->installationName !== null) {
            return [];
        }

        return [HostContainerTmpfsPayload::from([
            'target' => self::EXECUTOR_TARGET,
            'options' => 'uid=10002,gid=10001,mode=0750,size=1m',
        ])];
    }

    /**
     * The volumes a contained session's container needs made first: its history, which a resumed conversation takes
     * from the session that held it and must find. None locally.
     *
     * @return list<HostContainerVolumePayload>
     */
    public function sessionVolumes(string $sessionId, string|null $resumedSessionId): array
    {
        if ($this->installationName === null) {
            return [];
        }

        $labels = [HostContainerLabelPayload::from(['name' => ContainerLabels::SESSION, 'value' => $sessionId])];

        return [HostContainerVolumePayload::from([
            'name' => $this->historyVolume($sessionId, $resumedSessionId),
            'labels' => $labels,
            'sizeBytes' => 0,
            'isAlreadyMade' => $resumedSessionId !== null,
        ])];
    }

    /**
     * The history volume a session's container mounts: its own, or the one of the session whose conversation it
     * resumes.
     */
    private function historyVolume(string $sessionId, string|null $resumedSessionId): string
    {
        return "{$this->installationName}-history-".($resumedSessionId ?? $sessionId);
    }

    /**
     * @param  list<ManifestMount>  $mounts
     *
     * @throws ManifestRefused
     */
    public function assertPermits(array $mounts): void
    {
        if ($this->installationName === null) {
            $this->assertLocal($mounts);

            return;
        }

        if ($mounts === []) {
            throw ManifestRefused::because('a contained helper mounts at least its workspace');
        }

        $targets = array_map(static fn (ManifestMount $mount) => $mount->target, $mounts);

        // Each project a start may reach sits in its own folder under /projects, named by the project's folder name.
        $fixedTargets = array_filter($targets, fn (string $target) => preg_match(self::PROJECT_FOLDER, $target) !== 1);

        $driverTargets = array_map(fn (ManifestMount $mount) => $mount->target, $this->driverMounts);

        $allowed = [
            ...self::CONTAINED_TARGETS,
            ...$driverTargets,
        ];

        if (array_diff($fixedTargets, $allowed) !== [] || count(array_unique($targets)) !== count($targets)) {
            throw ManifestRefused::because(
                'a contained helper mounts only its workspace, account, projects and session files, once each',
            );
        }

        array_map($this->assertContainedSource(...), $mounts);
    }

    /**
     * @param  list<ManifestMount>  $mounts
     *
     * @throws ManifestRefused
     */
    private function assertLocal(array $mounts): void
    {
        $isHelper = $mounts == [ManifestMount::scratch(self::HELPER_WORKSPACE)]
            || (count($mounts) === 1 && $mounts[0]->type === HostMountType::Bind
                && $mounts[0]->target === self::HELPER_WORKSPACE);

        $isSession = $mounts !== [] && $mounts[0] == ManifestMount::scratch(self::SCRATCH_FOLDER)
            && array_all(array_slice($mounts, 1), fn (ManifestMount $mount) => $mount->type === HostMountType::Bind
                && preg_match(self::PROJECT_FOLDER, $mount->target) === 1);

        if (! $isHelper && ! $isSession) {
            throw ManifestRefused::because(
                'a local helper mounts one workspace at /workspace, and a local session scratch and its project folders',
            );
        }

        foreach ($mounts as $mount) {
            if ($mount->type === HostMountType::Bind) {
                $this->assertLocalSource((string) $mount->source);
            }
        }
    }

    /**
     * @throws ManifestRefused
     */
    private function assertLocalSource(string $source): void
    {
        if (! str_starts_with($source, '/')
            || in_array('..', explode('/', $source), true)
            || substr_count(trim($source, '/'), '/') < 1) {
            throw ManifestRefused::because("the workspace {$source} is not an assigned workspace folder");
        }

        foreach (self::PROTECTED_SOURCES as $protected) {
            if (str_starts_with($source, $protected)
                || str_contains($source, $protected.'/')
                || str_ends_with($source, $protected)) {
                throw ManifestRefused::because("the mount {$source} reaches accounts, credentials or host control");
            }
        }
    }

    /**
     * @throws ManifestRefused
     */
    private function assertContainedSource(ManifestMount $mount): void
    {
        $isAllowed = match ($mount->type) {
            HostMountType::Volume => str_starts_with($mount->source, $this->installationName.'-')
                && strpbrk($mount->source, "/,\n") === false,
            HostMountType::DaemonBind => $mount->isPlanFile
                ? ! $mount->isWritable && ($mount->source === null || $this->isPlainFileName($mount->source))
                : $this->isDaemonFolder($mount->source),
            HostMountType::Scratch => $mount->source === null && $mount->isWritable,
            HostMountType::Bind => false,
        };

        if (! $isAllowed) {
            throw ManifestRefused::because("a contained helper may not mount {$mount->type->value} {$mount->target}");
        }
    }

    /**
     * A clean folder under /srv/journal/, and inside the accounts root only the session's own account folder.
     */
    private function isDaemonFolder(string $source): bool
    {
        $isClean = str_starts_with($source, self::DATA_FOLDER.'/')
            && ! in_array('..', explode('/', $source), true)
            && strpbrk($source, ",\n") === false;

        $isAccount = $source === self::ACCOUNTS_ROOT || str_starts_with($source, self::ACCOUNTS_ROOT.'/');

        return $isClean && (! $isAccount || $source === $this->accountSource);
    }

    /**
     * Whether the source is a bare file name, with no folder and not hidden.
     */
    private function isPlainFileName(string $source): bool
    {
        return $source === basename($source) && ! str_starts_with($source, '.');
    }
}
