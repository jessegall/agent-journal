<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Drivers\Enums\StartProfileType;
use App\Agents\Exceptions\ManifestRefused;
use App\Files\ManifestMount;
use App\Hosts\ContainerLabels;
use App\Hosts\Protocol\Payloads\HostContainerLabelPayload;
use App\Hosts\Protocol\Payloads\HostContainerManifestPayload;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Hosts\Protocol\Payloads\HostContainerTmpfsPayload;
use App\Hosts\Protocol\Payloads\HostContainerVolumePayload;
use App\Hosts\Protocol\Payloads\HostWorktreeViewPayload;
use App\Sessions\Values\ExecutionPolicy;
use App\Sessions\Values\GrantedProject;
use App\Support\HelperMounts;
use App\Values\ExecutionBudgets;
use PhpOption\Some;

/**
 * The whole container the journal has its host start, as the host hands it to Docker: the image by digest, the user
 * and entrypoint of its start profile, a read-only root with every capability dropped but the profile's, its mounts,
 * memory folders, labels and budgets, the network and volumes made for it, and the helper runs that come first.
 */
final readonly class ContainerManifest
{
    /**
     * The driver user, which alone reads the sign-in and the driver's private files.
     */
    public const string DRIVER_USER = '10001';

    public const string USER = self::DRIVER_USER.':'.self::DRIVER_USER;

    public const string WORKDIR = '/workspace';

    /**
     * Where an agent container starts: its init points /workspace at the selected project before entering it.
     */
    private const string START_FOLDER = '/';

    /**
     * The memory folders every container writes to, with their sizes when the budgets name none.
     */
    private const int DEFAULT_TMP_BYTES = 256 << 20;

    private const int RUN_JOURNAL_BYTES = 16 << 20;

    private const int DEFAULT_HOME_BYTES = 64 << 20;

    /**
     * @param  list<ManifestMount>  $mounts
     * @param  list<HostContainerTmpfsPayload>  $tmpfs
     * @param  list<HostContainerVolumePayload>  $volumes
     * @param  list<HostContainerLabelPayload>  $labels
     * @param  list<HostContainerRunPayload>  $preparations
     * @param  list<string>  $readFiles  files in the container its init opens for the driver, from descriptor 3 on
     * @param  list<HostWorktreeViewPayload>  $worktreeViews  the scoped Git views its worktree writers need
     */
    private function __construct(
        public string|null $name,
        public string $image,
        public string $workdir,
        public SecurityOptions $securityOptions,
        public string $network,
        public array $mounts,
        public array $tmpfs,
        public array $volumes,
        public array $labels,
        public ExecutionBudgets $budgets,
        public bool $isAttachable,
        public StartProfileType $startProfile,
        public array $preparations,
        public bool $takesInput = false,
        public string|null $selected = null,
        public array $readFiles = [],
        public array $worktreeViews = [],
    ) {}

    /**
     * The same container for a process on pipes, such as a start's sign-in probe: no terminal is attached to it, so
     * what it prints is read from its log from its first byte on.
     */
    public function onPipes(): self
    {
        return clone ($this, ['isAttachable' => false]);
    }

    /**
     * The same container for a process on pipes that the journal writes to, such as an account's app server: its
     * standard input is held open and attached, and what it prints is still read from its log.
     */
    public function onPipesTakingInput(): self
    {
        return clone ($this, ['isAttachable' => false, 'takesInput' => true]);
    }

    /**
     * The same container under its name on the agent daemon.
     */
    public function named(string $name): self
    {
        return clone ($this, ['name' => $name]);
    }

    /**
     * The same container with more helper runs before it, in order.
     *
     * @param  list<HostContainerRunPayload>  $preparations
     */
    public function preparedBy(array $preparations): self
    {
        return clone ($this, ['preparations' => [...$this->preparations, ...$preparations]]);
    }

    /**
     * The same container with the checkout's own builds of the image's tools bound read-only over the image's
     * copies, from the agent daemon's folder of them; local development only, none when no folder is named.
     */
    public function withDevelopmentBinaries(string $folder): self
    {
        return clone ($this, ['mounts' => [...$this->mounts, ...self::developmentBinaryMounts($folder)]]);
    }

    /**
     * The checkout's builds of the agent image's tools, mounted over the image's own where a development machine
     * builds them; none where it builds none.
     *
     * @return list<ManifestMount>
     */
    public static function developmentBinaryMounts(string $folder): array
    {
        if ($folder === '') {
            return [];
        }

        $binarys = [
            'journal-init',
            'journal-exec',
            'journal-shell',
            'journal-hook',
            'journal-mcp',
            'journal-check',
        ];

        $mounts = array_map(
            fn (string $binary) => ManifestMount::daemonBind("{$folder}/{$binary}", "/opt/journal/bin/{$binary}", false),
            $binarys,
        );

        return [
            ...$mounts,
            ManifestMount::daemonBind("{$folder}/journal-shell", '/opt/journal/shell/bash', false),
        ];
    }

    /**
     * The same container with its plan file mounts bound to the folder its process's plan files are written to.
     */
    public function withPlanFilesIn(string $folder): self
    {
        $mounts = array_map(fn (ManifestMount $mount) => $mount->placedIn($folder), $this->mounts);

        return clone ($this, ['mounts' => $mounts]);
    }

    /**
     * Whether a mount of the container is one of its plan's files.
     */
    public function mountsPlanFiles(): bool
    {
        return array_any($this->mounts, fn (ManifestMount $mount) => $mount->isPlanFile);
    }

    /**
     * The folders right inside the account mount that the container holds in its memory instead, so whatever a run
     * outside a start left in them on disk is never read.
     *
     * @return list<string>
     */
    public function accountScratchPoints(): array
    {
        $scratch = array_filter(
            $this->mounts,
            fn (ManifestMount $mount) => $mount->isScratch()
                && dirname($mount->target) === HelperMounts::ACCOUNT_TARGET,
        );

        return array_values(array_map(fn (ManifestMount $mount) => basename($mount->target), $scratch));
    }

    /**
     * The folders right inside the account mount that the container mounts something else over, which must exist as
     * the driver's before Docker mounts there.
     *
     * @return list<string>
     */
    public function accountMountPoints(): array
    {
        $inside = array_filter(
            $this->mounts,
            fn (ManifestMount $mount) => dirname($mount->target) === HelperMounts::ACCOUNT_TARGET,
        );

        return array_values(array_map(fn (ManifestMount $mount) => basename($mount->target), $inside));
    }

    /**
     * The manifest as the host reads it.
     *
     * @throws ManifestRefused
     */
    public function protocolData(): HostContainerManifestPayload
    {
        return HostContainerManifestPayload::from([
            'name' => $this->name ?? '',
            'image' => $this->image,
            'user' => $this->startProfile->user(),
            'workdir' => $this->workdir,
            'entrypoint' => $this->startProfile->entrypoint(),
            'isReadOnlyRoot' => true,
            'capabilities' => $this->startProfile->capabilities(),
            'blocksNewPrivileges' => true,
            'network' => $this->network,
            'networkLabels' => array_values(array_filter(
                $this->labels,
                fn (HostContainerLabelPayload $label) => $label->name === ContainerLabels::SESSION,
            )),
            'mounts' => array_map(fn (ManifestMount $mount) => $mount->protocolData(), $this->mounts),
            'tmpfs' => $this->tmpfs,
            'volumes' => $this->volumes,
            'labels' => $this->labels,
            'budgets' => $this->budgets->hostBudgets(),
            'securityOptions' => $this->securityOptions->protocolData(),
            'isAttachable' => $this->isAttachable,
            'takesInput' => $this->takesInput,
            'restart' => 'no',
            'preparations' => $this->preparations,
            'worktreeViews' => $this->worktreeViews,
        ]);
    }

    /**
     * The manifest of one session's start in the driver image it froze: each project it may reach in its folder under
     * /projects, a scratch folder beside them, /workspace pointed at the selected one, and its driver its own terminal
     * process when the execution policy makes it attachable.
     *
     * @param  list<HostContainerLabelPayload>  $labels
     * @param  list<GrantedProject>  $projects
     *
     * @throws ManifestRefused
     */
    public static function compile(
        string $sessionId,
        string $image,
        ExecutionPolicy $policy,
        string $network,
        HelperMounts $rules,
        string|null $resumedSessionId,
        SecurityOptions $security,
        StartProfileType $startProfile,
        array $labels,
        array $projects,
        string $selected,
    ): self {
        $mounts = [
            ManifestMount::scratch(HelperMounts::SCRATCH_FOLDER),
            ...$rules->accountMounts(),
            ...$rules->sessionMounts($sessionId, $resumedSessionId),
            ...array_map(fn (GrantedProject $project) => $project->mount, $projects),
        ];

        $masks = array_merge(...array_map(fn (GrantedProject $project) => $project->rules->workspaceMasks(
            Some::create($project->workspace),
            $project->mount->target,
        ), $projects));
        $views = array_merge(...array_map(
            fn (GrantedProject $project) => $project->rules->worktreeViews(
                $project->workspace,
                $project->mount->target,
            ),
            $projects,
        ));

        return self::make(
            $image,
            $network,
            $mounts,
            $policy->budgets,
            $rules,
            $security,
            $policy->isAttachable,
            $startProfile,
            $labels,
            $rules->sessionVolumes($sessionId, $resumedSessionId),
            [...$masks, ...$startProfile->executorMemory($rules), ...$rules->selectionMemory()],
        )->selecting($selected)->viewing($views);
    }

    /**
     * The same container whose worktree writers each get the scoped Git view of their checkout.
     *
     * @param  list<HostWorktreeViewPayload>  $views
     */
    public function viewing(array $views): self
    {
        return clone ($this, ['worktreeViews' => $views]);
    }

    /**
     * The same container whose init points /workspace at this project folder first.
     */
    public function selecting(string $folder): self
    {
        return clone ($this, ['selected' => $folder]);
    }

    /**
     * The same container whose init opens these files for the driver to read, such as an account's token; only a
     * container started through the init can.
     *
     * @param  list<string>  $files
     *
     * @throws ManifestRefused
     */
    public function readingFiles(array $files): self
    {
        if ($files !== [] && $this->startProfile === StartProfileType::Standard) {
            throw ManifestRefused::because('a container without the journal init cannot open files for its driver');
        }

        return clone ($this, ['readFiles' => $files]);
    }

    /**
     * The command the container runs: its start profile's, with the selected project and the files to read when its
     * init takes them.
     *
     * @param  list<string>  $command
     * @return list<string>
     */
    public function commandOf(array $command): array
    {
        $profiled = $this->startProfile->commandOf($command);

        if ($this->startProfile === StartProfileType::Standard) {
            return $profiled;
        }

        $flags = array_map(fn (string $file) => "--read-file={$file}", $this->readFiles);

        if ($this->selected !== null) {
            array_unshift($flags, "--select={$this->selected}");
        }

        return [...$flags, ...$profiled];
    }

    /**
     * A container on a network of its own, its mounts as the rules allow them, its user, entrypoint and capabilities
     * those of its start profile.
     *
     * @param  list<ManifestMount>  $mounts
     * @param  list<HostContainerLabelPayload>  $labels
     * @param  list<HostContainerVolumePayload>  $volumes
     * @param  list<HostContainerTmpfsPayload>  $masks  empty read-only folders laid over parts of a mount
     *
     * @throws ManifestRefused
     */
    public static function make(
        string $image,
        string $network,
        array $mounts,
        ExecutionBudgets $budgets,
        HelperMounts $rules,
        SecurityOptions $security,
        bool $isAttachable = false,
        StartProfileType $startProfile = StartProfileType::Standard,
        array $labels = [],
        array $volumes = [],
        array $masks = [],
    ): self {
        if ($startProfile->isForAnAccount() && ! $rules->bindsAccount($mounts)) {
            throw ManifestRefused::because('a protected start binds the account folder it protects');
        }

        if (in_array($network, ['host', 'none', ''], true)) {
            throw ManifestRefused::because("the network {$network} is not a dedicated start network");
        }

        $rules->assertPermits($mounts);

        return new self(
            null,
            self::pinned($image),
            self::START_FOLDER,
            $security,
            $network,
            $mounts,
            [...self::memoryFolders($budgets), ...$masks],
            $volumes,
            $labels,
            $budgets,
            $isAttachable,
            $startProfile,
            [],
        );
    }

    /**
     * The manifest of a throwaway check of the agent image: its standard user on a read-only root, no capability, no
     * network and no mount, under the security profiles the agent containers run under.
     *
     * @throws ManifestRefused
     */
    public static function probe(string $image, SecurityOptions $securityOptions): self
    {
        $budgets = ExecutionBudgets::defaults();

        return new self(
            null,
            self::pinned($image),
            self::START_FOLDER,
            $securityOptions,
            'none',
            [],
            self::memoryFolders($budgets),
            [],
            [],
            $budgets,
            false,
            StartProfileType::Standard,
            [],
        );
    }

    /**
     * @throws ManifestRefused
     */
    private static function pinned(string $image): string
    {
        if (preg_match('/(^|@)sha256:[0-9a-f]{64}$/', $image) !== 1) {
            throw ManifestRefused::because("the image {$image} is not named by its digest");
        }

        return $image;
    }

    /**
     * The memory folders every container writes to: /tmp, the driver user's home and the tools user's home, whose caches a
     * compile or a package install writes, sized by the budgets, and the journal's run folder.
     *
     * @return list<HostContainerTmpfsPayload>
     */
    private static function memoryFolders(ExecutionBudgets $budgets): array
    {
        $tmp = $budgets->tmpBytes > 0 ? $budgets->tmpBytes : self::DEFAULT_TMP_BYTES;
        $home = $budgets->homeBytes > 0 ? $budgets->homeBytes : self::DEFAULT_HOME_BYTES;

        return [
            HostContainerTmpfsPayload::from(['target' => '/tmp', 'options' => "size={$tmp}"]),
            HostContainerTmpfsPayload::from(['target' => '/run/journal', 'options' => 'size='.self::RUN_JOURNAL_BYTES]),
            HostContainerTmpfsPayload::from(['target' => '/home/journal', 'options' => "size={$home}"]),
            HostContainerTmpfsPayload::from([
                'target' => '/home/journal-tools',
                'options' => "uid=10002,gid=10002,mode=0700,size={$home}",
            ]),
        ];
    }
}
