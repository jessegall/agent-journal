<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use Illuminate\Filesystem\Filesystem;
use Override;
use RuntimeException;
use Tests\Install\ReleaseRepository;
use Tests\Support\RecordedDocker;
use Tests\Support\ScreenWalk\ScreenReader;
use Tests\Support\ScreenWalk\TouredMachine;
use Tests\Support\ScreenWalk\TourWalk;
use Tests\Support\ScreenWalk\WalkedScreen;

/**
 * The machine a walked installer runs on: a home folder whose docker answers from recordings, whose user needs sudo,
 * and whose sudo and Docker install only act out what they would do; a world prepares it with its fault.
 */
final class InstallerMachine implements TouredMachine
{
    /**
     * The files of the project the release the installer downloads holds.
     */
    private const array RELEASE_FILES = [
        '.env.example',
        '.docker/agent',
        'compose.yaml',
        'scripts/lib',
        'installer',
        'resources/terminal',
        'update.sh',
    ];

    private const string DOCKER_STARTED_CALL = 'info --format {{.ServerVersion}}';

    /**
     * The domain a user types where the installer asks how users reach a journal on a server.
     */
    private const string DOMAIN = 'journal.example.com';

    /**
     * An address kept for examples, which no machine has.
     */
    private const string OTHER_SERVER = '203.0.113.9';

    /**
     * The programs of the cluster every machine reaches unless its world says otherwise.
     */
    private const array CLUSTER_PROGRAMS = ['kubectl', 'helm', 'k3s'];

    private static string|null $releaseAddress = null;

    private readonly Filesystem $files;

    private readonly string $mockFolder;

    /**
     * @var array<string, string>
     */
    private array $environment = [];

    /**
     * @var array<string, array<string, string>>
     */
    private array $firstTyped = [];

    /**
     * @var list<resource>
     */
    private array $listeners = [];

    private int $firstPort;

    private MachineState|null $before = null;

    /**
     * The temporary files and folders there were before the walk.
     *
     * @var list<string>
     */
    private array $temporaryBefore = [];

    private function __construct(public readonly RecordedDocker $docker)
    {
        $this->files = new Filesystem();
        $this->mockFolder = $docker->home.'/mocks';
        $this->firstPort = $this->freePort();

        $this->files->ensureDirectoryExists($this->mockFolder);

        $this->addMock('id');
        $this->addMock('sudo');
        $this->addMock('dpkg');
        $this->addMock('getent');
    }

    /**
     * A machine prepared by the world, with Docker installed and running and a cluster that answers, unless the world says otherwise.
     */
    public static function for(InstallerWorld $world): self
    {
        $machine = new self(RecordedDocker::fromFiles([
            self::recording('docker-identity'),
            self::recording('installed'),
            self::clusterRecording('docker'),
        ]));

        $machine->docker->respondAs(self::recording('installed'), 'compose version --short', 'compose version');

        foreach (self::CLUSTER_PROGRAMS as $program) {
            $machine->docker->addRecordedExecutable($program, self::clusterRecording($program));
        }

        $world->prepare($machine);

        return $machine;
    }

    /**
     * The folder the installer offers for the journal.
     */
    public function defaultFolder(): string
    {
        return $this->docker->home.'/agent-journal';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(): string
    {
        $this->before = $this->look();
        $this->temporaryBefore = $this->temporaryEntries();

        return 'sh '.dirname(__DIR__, 3).'/install.sh';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function environment(): array
    {
        return $this->docker->worldEnvironment($this->environment + [
            'JOURNAL_REPOSITORY' => self::releaseAddress(),
            'JOURNAL_BRANCH' => 'version-6',
            'JOURNAL_FIRST_PORT' => (string) $this->firstPort,
            'JOURNAL_NAMESPACE_LIMIT' => $this->docker->home.'/absent',
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typedAt(WalkedScreen $screen, int $visit): array
    {
        $alwaysTyped = array_intersect_key(['domain' => self::DOMAIN], array_flip($screen->fields));

        if ($visit === 1) {
            return ($this->firstTyped[$screen->key] ?? []) + $alwaysTyped;
        }

        return array_intersect_key([
            'folder' => $this->freshFolder($visit),
            'address' => 'localhost:'.$this->freePort(),
            'domain' => self::DOMAIN,
        ], array_flip($screen->fields));
    }

    /**
     * Every folder a user may choose for the journal on this machine.
     *
     * @return list<string>
     */
    public function installFolders(): array
    {
        $named = glob($this->docker->home.'/journal-*', GLOB_ONLYDIR) ?: [];
        // The folder of the screens stays, empty, for the next screen of its user: no journal is put there.
        $fresh = preg_grep('~/journal-menu-\d+$~', $named, PREG_GREP_INVERT);

        return [$this->defaultFolder(), ...array_values($fresh)];
    }

    /**
     * What the machine holds now, to compare with what it holds after a walk.
     */
    public function look(): MachineState
    {
        $folders = [];

        foreach ($this->installFolders() as $folder) {
            $folders[$folder] = $this->folderStatus($folder);
        }

        $dockerCalls = $this->docker->calls();
        $hasDocker = $this->files->exists($this->docker->home.'/bin/docker');
        $keepsSavedStep = $this->files->exists($this->docker->home.'/.local/state/journal/install-place.json');
        $keepsUserFiles = $this->files->exists($this->defaultFolder().'/notes.txt');

        return new MachineState($folders, $dockerCalls, $hasDocker, $keepsSavedStep, $keepsUserFiles);
    }

    /**
     * Takes Docker off the machine; the mock package install puts it back, stopped until it is started.
     */
    public function removeDocker(): self
    {
        $this->files->copy($this->docker->home.'/bin/docker', $this->mockFolder.'/docker');

        $this->files->chmod($this->mockFolder.'/docker', 0755);

        $this->docker->removeTool('docker');

        return $this->stopDocker();
    }

    /**
     * No Kubernetes cluster is reached from the machine.
     */
    public function removeCluster(): self
    {
        foreach (self::CLUSTER_PROGRAMS as $program) {
            $this->docker->removeTool($program);
        }

        return $this;
    }

    /**
     * Every domain leads to another server, and no public resolver can be asked.
     */
    public function pointDomainsElsewhere(): self
    {
        return $this->setEnvironment('DOMAIN_ADDRESS', self::OTHER_SERVER)
            ->setEnvironment('HTTPS_PROXY', 'http://127.0.0.1:1');
    }

    /**
     * Docker does not answer until it is started; it answers a moment after the mock sudo starts it.
     */
    public function stopDocker(): self
    {
        $marker = $this->mockFolder.'/docker-stopped';

        touch($marker);

        $this->docker->respondWhileFrom(self::recording('daemon-stopped'), self::DOCKER_STARTED_CALL, $marker);

        return $this;
    }

    /**
     * Docker runs but refuses the user, who is not in its group.
     */
    public function refuseUser(): self
    {
        $marker = $this->mockFolder.'/docker-refuses-user';

        touch($marker);

        $this->docker->respondWhileFrom(self::recording('user-refused'), self::DOCKER_STARTED_CALL, $marker);
        $this->docker->respondWhileFrom(self::recording('user-refused'), 'info', $marker);

        return $this;
    }

    /**
     * Installing Docker's packages fails.
     */
    public function failDockerInstall(): self
    {
        touch($this->mockFolder.'/docker-install-fails');

        return $this;
    }

    /**
     * The call fails once, with the answer a recording holds for another call.
     */
    public function failOnce(string $recording, string $recordedCall, string $call): self
    {
        $this->docker->respondOnceAs(self::recording($recording), $recordedCall, $call);

        return $this;
    }

    /**
     * Puts files of the user's own in the folder the installer offers.
     */
    public function fillDefaultFolder(): self
    {
        $this->files->ensureDirectoryExists($this->defaultFolder());

        $this->files->put($this->defaultFolder().'/notes.txt', 'mine');

        return $this;
    }

    /**
     * Installs the journal in the offered folder without screens, as an earlier run of the install line did; a cut
     * call stops that run there, as a power cut would.
     */
    public function installBefore(string|null $cutAt = null): self
    {
        if ($cutAt !== null) {
            $this->docker->cutAt($cutAt);
        }

        $environment = $this->environment() + [
            'JOURNAL_FOLDER' => $this->defaultFolder(),
            'APP_PORT' => (string) $this->freePort(),
        ];

        $run = $this->docker->run(dirname(__DIR__, 3).'/install.sh', $environment);
        $isCut = $cutAt !== null;

        if (! $isCut && ! $run->hasSucceeded()) {
            throw new RuntimeException("The earlier install failed:\n{$run->errorOutput}");
        }

        return $this;
    }

    /**
     * Gives the earlier installation a project agents made files in.
     */
    public function addAgentWork(): self
    {
        $this->files->ensureDirectoryExists($this->defaultFolder().'/projects/atlas');

        return $this;
    }

    /**
     * Another program listens on a port, which the user types as the journal's address the first time it is asked.
     */
    public function takePortForAddress(): self
    {
        $port = $this->freePort();
        $listener = stream_socket_server('tcp://127.0.0.1:'.$port);

        if ($listener === false) {
            throw new RuntimeException("The port {$port} could not be taken.");
        }

        $this->listeners[] = $listener;

        $this->firstTyped['install-location'] = ['address' => 'localhost:'.$port];

        return $this;
    }

    /**
     * Sets a value of the installer's environment.
     */
    public function setEnvironment(string $name, string $value): self
    {
        $this->environment[$name] = $value;

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function screenShowing(string $shown): WalkedScreen|null
    {
        return InstallerScreenRegistry::identify($shown);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function attend(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leftovers(): array
    {
        return array_values(array_diff($this->temporaryEntries(), $this->temporaryBefore));
    }

    /**
     * Waits until the installer makes the docker call the world holds.
     */
    public function waitForHold(): void
    {
        $deadline = microtime(true) + ScreenReader::PATIENCE_SECONDS;

        while (! $this->docker->isHolding()) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('The installer never made the call that is held.');
            }

            usleep(50_000);
        }
    }

    /**
     * What the walk came to on this machine, which was looked at when the installer started.
     */
    public function outcomeOf(TourWalk $walk): WalkOutcome
    {
        return new WalkOutcome($walk, $this->before ?? $this->look(), $this->look());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dispose(): void
    {
        foreach ($this->listeners as $listener) {
            fclose($listener);
        }

        $this->docker->stop();
    }

    /**
     * The path of a recording of the real docker's answers.
     */
    private static function recording(string $name): string
    {
        return dirname(__DIR__, 2)."/Recordings/Docker/{$name}.json";
    }

    /**
     * The path of a recording of a program of a cluster install.
     */
    private static function clusterRecording(string $name): string
    {
        return dirname(__DIR__, 2)."/Recordings/Cluster/{$name}.json";
    }

    /**
     * The address of the release every walk downloads, published once for the whole run.
     */
    private static function releaseAddress(): string
    {
        return self::$releaseAddress ??= self::publishRelease();
    }

    /**
     * Publishes the project's installer as a release in a folder removed when the run ends.
     */
    private static function publishRelease(): string
    {
        $home = sys_get_temp_dir().'/installer-walk-release-'.bin2hex(random_bytes(6));
        $repository = new ReleaseRepository($home);

        $repository->addProjectFiles([...self::RELEASE_FILES, ...self::clientFiles()])->publish();

        register_shutdown_function(self::removeFolder(...), $home);

        return $repository->address();
    }

    /**
     * The files of the project the installer copies into the journal command's client, as its list names them.
     *
     * @return list<string>
     */
    private static function clientFiles(): array
    {
        $lines = file(
            dirname(__DIR__, 3).'/installer/client-files.txt',
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES,
        ) ?: [];

        return array_map(self::sourceOf(...), $lines);
    }

    /**
     * The project file a line of the client's list copies: the part after its tab.
     */
    private static function sourceOf(string $line): string
    {
        return substr($line, (int) strpos($line, "\t") + 1);
    }

    /**
     * Removes a folder and everything in it.
     */
    private static function removeFolder(string $folder): void
    {
        new Filesystem()->deleteDirectory($folder);
    }

    /**
     * Puts the program's mock from the fixtures on the machine's PATH, in the place of the program.
     */
    private function addMock(string $program): void
    {
        $script = $this->files->get(dirname(__DIR__, 2)."/Fixtures/InstallerWalk/{$program}.sh");

        $this->docker->removeTool($program);

        $this->docker->addExecutable($program, $script);
    }

    /**
     * A folder of the user's home that no earlier visit named.
     */
    private function freshFolder(int $visit): string
    {
        return $this->docker->home.'/journal-'.$visit;
    }

    /**
     * What the folder holds: nothing, a finished journal, an unfinished one, or other files.
     */
    private function folderStatus(string $folder): FolderStatus
    {
        if (! $this->files->exists($folder)) {
            return FolderStatus::Absent;
        }

        $commitFile = $folder.'/.installed-commit';
        $commit = $this->files->exists($commitFile) ? trim($this->files->get($commitFile)) : '';
        $hasCompose = $this->files->exists($folder.'/compose.yaml');

        if ($hasCompose && preg_match('/^[0-9a-f]{40}$/', $commit) === 1) {
            return FolderStatus::Finished;
        }

        if ($hasCompose && $this->files->exists($folder.'/.env')) {
            return FolderStatus::Unfinished;
        }

        return FolderStatus::Other;
    }

    /**
     * The temporary files and folders the installer and its screens make in the machine's temporary folder.
     *
     * @return list<string>
     */
    private function temporaryEntries(): array
    {
        return array_map(basename(...), [
            ...glob($this->docker->home.'/journal-install.*') ?: [],
            ...glob($this->docker->home.'/journal-screen.*') ?: [],
            ...glob($this->docker->home.'/journal-held.*') ?: [],
            ...glob($this->docker->home.'/journal-spin*') ?: [],
            ...glob($this->docker->home.'/journal-menu*/*') ?: [],
            ...glob($this->docker->home.'/tmp.*') ?: [],
        ]);
    }

    /**
     * A port nothing listens on.
     */
    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw new RuntimeException('No free port was found.');
        }

        $name = (string) stream_socket_get_name($socket, false);

        fclose($socket);

        return (int) substr((string) strrchr($name, ':'), 1);
    }
}
