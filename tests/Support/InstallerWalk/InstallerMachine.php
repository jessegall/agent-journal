<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use App\Engine\Testing\RecordedDocker;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\Install\ReleaseRepository;

/**
 * The machine a walked installer runs on: a home folder whose docker answers from recordings, whose user needs sudo,
 * and whose sudo and Docker install only act out what they would do; a world prepares it with its fault.
 */
final class InstallerMachine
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

    /**
     * The docker started call.
     */
    private const string DOCKER_STARTED_CALL = 'info --format {{.ServerVersion}}';

    /**
     * The domain a user types where the installer asks how users reach a journal on a server.
     */
    private const string DOMAIN = 'journal.example.com';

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

    private function __construct(public readonly RecordedDocker $docker)
    {
        $this->files = new Filesystem();
        $this->mockFolder = $docker->home.'/mocks';
        $this->firstPort = $this->freePort();

        $this->files->ensureDirectoryExists($this->mockFolder);

        $this->addMock('id');
        $this->addMock('sudo');
        $this->addMock('dpkg');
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
            $machine->docker->addRecordedProgram($program, self::clusterRecording($program));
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
     * The environment install.sh runs in.
     *
     * @return array<string, string>
     */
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
     * What a user types in the fields of the screen at its visit: what the world names the first time, and a fresh
     * folder and a free address each later time, so a question asked again gets a new answer.
     *
     * @param  InstallerScreen  $screen
     * @param  int  $visit
     * @return array<string, string>
     */
    public function typedAt(InstallerScreen $screen, int $visit): array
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
        $fresh = glob($this->docker->home.'/journal-*', GLOB_ONLYDIR) ?: [];

        return [$this->defaultFolder(), ...$fresh];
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

        return new MachineState(
            $folders,
            $this->docker->calls(),
            $this->linesOf($this->mockFolder.'/admin-calls'),
            $this->files->exists($this->docker->home.'/bin/docker'),
            $this->temporaryEntries(),
            $this->files->exists($this->docker->home.'/.local/state/journal/install-place.json'),
            $this->files->exists($this->defaultFolder().'/notes.txt'),
        );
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
     * Stops what the machine started and removes it.
     */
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

        $this->docker->addProgram($program, $script);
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
        $entries = [
            ...glob($this->docker->home.'/journal-install.*') ?: [],
            ...glob($this->docker->home.'/journal-screen.*') ?: [],
            ...glob($this->docker->home.'/journal-held.*') ?: [],
            ...glob($this->docker->home.'/journal-spin*') ?: [],
            ...glob($this->docker->home.'/tmp.*') ?: [],
        ];

        return array_values(array_map(basename(...), $entries));
    }

    /**
     * The lines of a file, without blank ones; none when there is no such file.
     *
     * @param  string  $file
     * @return list<string>
     */
    private function linesOf(string $file): array
    {
        if (! $this->files->exists($file)) {
            return [];
        }

        return array_values(array_filter(explode("\n", $this->files->get($file))));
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
