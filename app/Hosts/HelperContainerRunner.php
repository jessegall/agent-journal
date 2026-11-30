<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Agents\ContainerManifest;
use App\Files\Contracts\Files;
use App\Files\Contracts\WorkspaceSource;
use App\Files\Enums\Place;
use App\Files\ManifestMount;
use App\Hosts\Protocol\Payloads\HostContainerManifestPayload;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Http\Controllers\Connections\Integrations\GitReadController;
use App\Models\Projects\ProjectImport;
use App\Support\HelperMounts;
use App\Values\FilePath;
use Illuminate\Container\Attributes\Config;
use SensitiveParameter;

/**
 * The containers the journal has the host run to their end beside a session's own: making, checking and removing
 * account folders, checking and cloning workspaces, writing plan files and removing them. Each runs one script of
 * resources/host-scripts from the agent image, with every capability dropped but those its work needs.
 */
final readonly class HelperContainerRunner
{
    private const string SCRIPTS = 'resources/host-scripts';

    /**
     * The driver user, which owns every folder the driver works in.
     */
    private const string ROOT_USER = '0';

    /**
     * What a root helper needs to hand a folder to the driver user and to remove one that user filled.
     */
    private const array FOLDER_CAPABILITIES = [
        'CHOWN',
        'FOWNER',
        'DAC_OVERRIDE',
    ];

    /**
     * The branch a cloned workspace works on.
     */
    private const string WORKSPACE_BRANCH = 'version-6';

    /**
     * Where a helper finds the accounts root, an account folder, and the sessions folder it writes plan files to.
     */
    private const string ACCOUNTS_TARGET = '/accounts';

    private const string ACCOUNT_TARGET = '/account';

    private const string SESSIONS_TARGET = '/sessions';

    /**
     * Where an import's volume is mounted for its clone.
     */
    private const string IMPORT_TARGET = '/volume';

    /**
     * The memory folder a clone keeps its key in, the driver user's alone, where nothing can be run.
     */
    private const string CLONE_TMPFS = 'rw,noexec,nosuid,mode=0700,uid=10001';

    private const array CLONE_ENVIRONMENT = [
        'HOME=/tmp',
        'GIT_CONFIG_NOSYSTEM=1',
        'GIT_TERMINAL_PROMPT=0',
    ];

    private const int OUTPUT_LIMIT = 16384;

    /**
     * How long a helper run may take before the host ends it: a clone reaches the network, the rest only the disk.
     */
    private const int RUN_DEADLINE_MS = 60_000;

    private const int CLONE_DEADLINE_MS = 600_000;

    // A module script's own user, shared with nothing else the journal runs.
    private const string MODULE_SCRIPT_USER = '64901:64901';

    private const string MODULE_SCRIPT_TMPFS = 'rw,noexec,nosuid,nodev,size=16m';

    private const array MODULE_SCRIPT_BUDGETS = [
        'cpuCores' => 1,
        'memoryBytes' => 268_435_456,
        'memorySwapBytes' => 268_435_456,
        'processes' => 32,
        'openFiles' => 128,
    ];

    public function __construct(
        private Files $files,
        #[Config('journal.agents.agent_image')]
        private string $image,
    ) {}

    public function accountFolderMake(string $account, string $operation): HostContainerRunPayload
    {
        $arguments = [
            self::ACCOUNTS_TARGET,
            $account,
            $operation,
            ContainerManifest::DRIVER_USER,
        ];

        return $this->run('account-folder-make', $arguments, [
            'user' => self::ROOT_USER.':'.self::ROOT_USER,
            'capabilities' => self::FOLDER_CAPABILITIES,
            'mounts' => [ManifestMount::daemonBind(HelperMounts::ACCOUNTS_ROOT, self::ACCOUNTS_TARGET, true)],
        ]);
    }

    public function accountFolderRemove(string $account): HostContainerRunPayload
    {
        return $this->run('account-folder-remove', [self::ACCOUNTS_TARGET, $account], [
            'user' => self::ROOT_USER.':'.self::ROOT_USER,
            'capabilities' => self::FOLDER_CAPABILITIES,
            'mounts' => [ManifestMount::daemonBind(HelperMounts::ACCOUNTS_ROOT, self::ACCOUNTS_TARGET, true)],
        ]);
    }

    /**
     * The runs before a protected start: the account's scratch folders emptied, its mount points made and its files
     * kept private as the driver user, then the check that the folder and those above it are private to that user.
     *
     * @param  list<string>  $mountPoints  the folders right inside the account that the start mounts something over
     * @param  list<string>  $scratchPoints  those of them the start holds in memory, whose disk copy no start reads
     * @return list<HostContainerRunPayload>
     */
    public function accountFolderChecks(string $account, array $mountPoints, array $scratchPoints): array
    {
        $accountMount = ManifestMount::daemonBind(HelperMounts::accountFolder($account), self::ACCOUNT_TARGET, true);

        $scratchClear = $scratchPoints === [] ? [] : [
            $this->run('account-scratch-clear', [self::ACCOUNT_TARGET, ...$scratchPoints], [
                'mounts' => [$accountMount],
            ]),
        ];

        return [
            ...$scratchClear,
            $this->run('account-folder-prepare', [self::ACCOUNT_TARGET, ...$mountPoints], [
                'mounts' => [$accountMount],
            ]),
            $this->run('account-folder-check', [
                HelperMounts::DATA_FOLDER,
                $account,
                ContainerManifest::DRIVER_USER,
                self::ROOT_USER,
            ], [
                'mounts' => [ManifestMount::daemonBind(HelperMounts::DATA_FOLDER, HelperMounts::DATA_FOLDER, false)],
            ]),
        ];
    }

    /**
     * The check before a workspace folder is mounted directly: it is there and the driver's user may work in it.
     */
    public function directMountPreparation(string $folder): HostContainerRunPayload
    {
        return $this->run('workspace-folder-check', [$folder, ContainerManifest::DRIVER_USER], [
            'mounts' => [ManifestMount::daemonBind($folder, $folder, false)],
        ]);
    }

    /**
     * The import that fills a Git workspace's volume the first time, a clone with the deploy key of the host's secret.
     */
    public function importPreparation(
        string $volume,
        string $repository,
        string $revision,
        string $deployKeySecret,
    ): HostContainerRunPayload {
        $arguments = [
            $repository,
            $revision,
            self::WORKSPACE_BRANCH,
            ContainerManifest::WORKDIR,
        ];

        return $this->run('workspace-clone', $arguments, [
            'network' => 'bridge',
            'tmpfs' => [['target' => '/tmp', 'options' => self::CLONE_TMPFS]],
            'mounts' => [ManifestMount::volume($volume, ContainerManifest::WORKDIR, true)],
        ], self::CLONE_ENVIRONMENT, $deployKeySecret);
    }

    /**
     * The run that clones a public repository into its import's volume under the import's current attempt and
     * publishes it as the volume's project folder; reaching only https, with no sign-in, hook or submodule.
     */
    public function importProject(ProjectImport $import): HostContainerRunPayload
    {
        return $this->run('project-import', [self::IMPORT_TARGET, $import->repository, (string) $import->attempt], [
            'network' => 'bridge',
            'tmpfs' => [['target' => '/tmp', 'options' => self::CLONE_TMPFS]],
            'mounts' => [ManifestMount::volume($import->volume, self::IMPORT_TARGET, true)],
        ], [...self::CLONE_ENVIRONMENT, 'GIT_ALLOW_PROTOCOL=https']);
    }

    /**
     * The run that clones a private repository through the journal's relay for the import's current attempt: the
     * clone's remote is the relay, and its one credential is the attempt's lease token, never the account's token.
     */
    public function importPrivateProject(
        ProjectImport $import,
        string $relay,
        #[SensitiveParameter]
        string $leaseToken,
    ): HostContainerRunPayload {
        $scheme = (string) parse_url($relay, PHP_URL_SCHEME);

        return $this->run('project-import', [self::IMPORT_TARGET, $relay, (string) $import->attempt], [
            'network' => 'bridge',
            'tmpfs' => [['target' => '/tmp', 'options' => self::CLONE_TMPFS]],
            'mounts' => [ManifestMount::volume($import->volume, self::IMPORT_TARGET, true)],
        ], [
            ...self::CLONE_ENVIRONMENT,
            "GIT_ALLOW_PROTOCOL={$scheme}",
            'GIT_CONFIG_COUNT=1',
            'GIT_CONFIG_KEY_0=http.extraHeader',
            'GIT_CONFIG_VALUE_0='.GitReadController::LEASE_HEADER.": {$leaseToken}",
        ]);
    }

    /**
     * The run that gives one agent its own Git worktree of the project root the source mounts, on its reserved branch
     * from the root's committed HEAD resolved once, or reopens the one it was given before; a mismatch stops it with
     * every file kept.
     */
    public function worktreePreparation(
        WorkspaceSource $source,
        string $environmentId,
        string $agentId,
    ): HostContainerRunPayload {
        return $this->run('workspace-worktree', [ContainerManifest::WORKDIR, $environmentId, $agentId], [
            'tmpfs' => [['target' => '/tmp', 'options' => self::CLONE_TMPFS]],
            'mounts' => [$source->mount(true)],
        ], self::CLONE_ENVIRONMENT);
    }

    /**
     * The run that writes a process's plan files, a tar on its input, into the folder its plan file mounts bind.
     */
    public function planFiles(string $session, string $process, string $archive): HostContainerRunPayload
    {
        $folder = self::SESSIONS_TARGET."/{$session}/{$process}/files";

        return $this->run('plan-files-write', [$folder, self::SESSIONS_TARGET."/{$session}"], [
            'user' => self::ROOT_USER.':'.self::ROOT_USER,
            'capabilities' => self::FOLDER_CAPABILITIES,
            'mounts' => [ManifestMount::daemonBind(HelperMounts::SESSIONS_ROOT, self::SESSIONS_TARGET, true)],
        ], input: $archive);
    }

    /**
     * The run that makes the session's executor socket folder its container binds, the executor's and the agent host's.
     */
    public function executorFolder(string $session): HostContainerRunPayload
    {
        return $this->run('executor-folder-make', [self::SESSIONS_TARGET."/{$session}/executor"], [
            'user' => self::ROOT_USER.':'.self::ROOT_USER,
            'capabilities' => self::FOLDER_CAPABILITIES,
            'mounts' => [ManifestMount::daemonBind(HelperMounts::SESSIONS_ROOT, self::SESSIONS_TARGET, true)],
        ]);
    }

    public function sessionFilesRemove(string $session): HostContainerRunPayload
    {
        return $this->run('session-files-remove', [self::SESSIONS_TARGET."/{$session}"], [
            'user' => self::ROOT_USER.':'.self::ROOT_USER,
            'capabilities' => self::FOLDER_CAPABILITIES,
            'mounts' => [ManifestMount::daemonBind(HelperMounts::SESSIONS_ROOT, self::SESSIONS_TARGET, true)],
        ]);
    }

    /**
     * One approved module script run to its end in the runner image, apart from everything else: its own unprivileged
     * user, a read-only root, no capabilities, network, journal mount or engine socket, fixed limits and its deadline.
     * Its code arrives on standard input, so no folder of the journal is shared with it.
     *
     * @param  list<string>  $environment
     */
    public function moduleScript(
        string $image,
        string $code,
        array $environment,
        int $deadlineMs,
    ): HostContainerRunPayload {
        return HostContainerRunPayload::from([
            'manifest' => HostContainerManifestPayload::from([
                'name' => '',
                'image' => $image,
                'user' => self::MODULE_SCRIPT_USER,
                'workdir' => '/tmp',
                'entrypoint' => [],
                'isReadOnlyRoot' => true,
                'capabilities' => [],
                'blocksNewPrivileges' => true,
                'network' => 'none',
                'networkLabels' => [],
                'mounts' => [],
                'tmpfs' => [['target' => '/tmp', 'options' => self::MODULE_SCRIPT_TMPFS]],
                'volumes' => [],
                'labels' => [],
                'budgets' => self::MODULE_SCRIPT_BUDGETS,
                'securityOptions' => ['seccomp' => '', 'apparmor' => ''],
                'isAttachable' => false,
                'takesInput' => true,
                'restart' => 'no',
                'preparations' => [],
            ]),
            'command' => ['php', '/dev/stdin'],
            'environment' => $environment,
            'input' => base64_encode($code),
            'inputSecret' => null,
            'outputLimit' => self::OUTPUT_LIMIT,
            'deadlineMs' => $deadlineMs,
        ]);
    }

    /**
     * The daemon folder that holds one process's plan files.
     */
    public static function planFilesFolder(string $session, string $process): string
    {
        return HelperMounts::SESSIONS_ROOT."/{$session}/{$process}/files";
    }

    /**
     * One script run to its end: the script's text handed to sh with its name and arguments, in a container of the
     * agent image with no network unless named, a read-only root and no new privileges.
     *
     * @param  list<string>  $arguments
     * @param  array{user?: string, capabilities?: list<string>, network?: string, tmpfs?: list<array{target: string, options: string}>, mounts?: list<ManifestMount>}  $container
     * @param  list<string>  $environment
     */
    private function run(
        string $script,
        array $arguments,
        array $container,
        array $environment = [],
        string $inputSecret = '',
        string $input = '',
    ): HostContainerRunPayload {
        $text = $this->files->read(FilePath::in(Place::Project, self::SCRIPTS."/{$script}.sh"));
        $mounts = $container['mounts'] ?? [];

        return HostContainerRunPayload::from([
            'manifest' => HostContainerManifestPayload::from([
                'name' => '',
                'image' => $this->image,
                'user' => $container['user'] ?? ContainerManifest::USER,
                'workdir' => '/',
                'entrypoint' => [],
                'isReadOnlyRoot' => true,
                'capabilities' => $container['capabilities'] ?? [],
                'blocksNewPrivileges' => true,
                'network' => $container['network'] ?? 'none',
                'networkLabels' => [],
                'mounts' => array_map(fn (ManifestMount $mount) => $mount->protocolData(), $mounts),
                'tmpfs' => $container['tmpfs'] ?? [],
                'volumes' => [],
                'labels' => [],
                'budgets' => [
                    'cpuCores' => 0,
                    'memoryBytes' => 0,
                    'memorySwapBytes' => 0,
                    'processes' => 0,
                    'openFiles' => 0,
                ],
                'securityOptions' => ['seccomp' => '', 'apparmor' => ''],
                'isAttachable' => false,
                'takesInput' => false,
                'restart' => 'no',
                'preparations' => [],
            ]),
            'command' => ['sh', '-c', $text, $script, ...$arguments],
            'environment' => $environment,
            'input' => $input === '' ? null : base64_encode($input),
            'inputSecret' => $inputSecret === '' ? null : $inputSecret,
            'outputLimit' => self::OUTPUT_LIMIT,
            'deadlineMs' => ($container['network'] ?? 'none') === 'none'
                ? self::RUN_DEADLINE_MS
                : self::CLONE_DEADLINE_MS,
        ]);
    }
}
