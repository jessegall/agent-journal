<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\ProgramConnection;
use App\Engine\Drivers\Contracts\ProgramLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\Events\AgentContainerStopped;
use App\Engine\Drivers\Exceptions\ProgramImagePreparing;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Drivers\ProgramStartOptions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\ProjectDocker;
use App\Engine\Projects\Contracts\ProjectDockerProvider;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Engine\Sessions\ProgramImageStore;
use App\Engine\Shell\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonImmutable;
use Illuminate\Bus\UniqueLock;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\QueueingDispatcher;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * Runs a provider's program in an agent container, served by socat on a socket in a folder shared with the container:
 * an agent's turns in one container that stays up until its actor goes offline, a terminal in a container of its own.
 */
final readonly class DockerProgramLauncher implements ProgramLauncher
{
    /**
     * socat serves the program's input and output on the shared socket. After the journal ends the program's input, it
     * keeps reading the answer for up to an hour instead of its default half second.
     */
    private const array SOCAT = [
        'socat',
        '-t',
        '3600',
    ];

    /**
     * What an agent's container runs between its turns: nothing, until it is stopped.
     */
    private const array IDLE_COMMAND = [
        'sleep',
        'infinity',
    ];

    /**
     * The label with the digest of what the container's image was built from, so a changed image replaces it.
     */
    private const string IMAGE_LABEL = 'journal.image';

    /**
     * The stop grace seconds.
     */
    private const int STOP_GRACE_SECONDS = 5;

    /**
     * The same, with the program in a pseudo-terminal of its own session, so it runs as it does for a user.
     */
    private const array TERMINAL_COMMAND = [
        ...self::SOCAT,
        'UNIX-LISTEN:'.Mount::DRIVER_STDIO_FOLDER.'/stdio.sock,unlink-early,mode=0666',
        'EXEC:/usr/local/bin/journal-provider,pty,setsid,ctty,stderr',
    ];

    /**
     * The container prefix.
     */
    public const string CONTAINER_PREFIX = 'journal-run-';

    /**
     * The host name the agent image's hook relay reaches the journal at.
     */
    private const string JOURNAL_HOST = 'journal';

    /**
     * The shared folder mode.
     */
    private const int SHARED_FOLDER_MODE = 0777;

    /**
     * The group a project's rootless Docker gives its socket, which the agent joins to reach it.
     */
    private const string PROJECT_DOCKER_GROUP = '1000';

    public function __construct(
        private DockerService $docker,
        private DomainRegistry $domains,
        private Container $container,
        private ProgramImageStore $images,
        private QueueingDispatcher $jobs,
        private AgentImageResolver $resolver,
        private Repository $cache,
        private Filesystem $files,
        private LoginFileWriter $logins,
        private AccountProviderRegistry $providers,
        private Dispatcher $events,
        private ScratchVolumeResolver $scratchVolumeResolver,
        private ScratchFolderCopier $scratchCopier,
        private ProcessReader $processes,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $stdioRoot,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * Starts the program in a Docker container and gives the line connection to it.
     */
    #[Override]
    public function start(ProgramStartOptions $start): ProgramConnection
    {
        $containerId = $this->agentContainerFor($start);

        $this->registerProjectDocker($start, $containerId);

        $socket = $this->startTurn($containerId, $start);

        return new SocketConnection($socket);
    }

    /**
     * When the actor's running agent container started; none when it has none.
     */
    #[Override]
    public function agentContainerStartedAt(string $actorId): Option
    {
        $name = new AgentContainer($actorId)->name();
        $container = Option::fromValue($this->docker->inspectNamed($name));
        $running = $container->filter(static fn (ContainerInspection $found): bool => $found->isRunning());

        return $running->map(static fn (ContainerInspection $found): CarbonImmutable => $found->startedAt());
    }

    /**
     * Stops and removes the actor's agent container; nothing when it has none.
     */
    #[Override]
    public function stopAgentContainer(string $actorId): void
    {
        $name = new AgentContainer($actorId)->name();
        $container = Option::fromValue($this->docker->inspectNamed($name));

        foreach ($container as $found) {
            $this->beforeProjectDockerRemoval($found->id);

            $this->docker->stopContainer($found->id, self::STOP_GRACE_SECONDS);

            $this->docker->removeContainer($found->id);

            $this->events->dispatch(new AgentContainerStopped($actorId));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertStartable(ProgramStartOptions $start): void
    {
        $wanted = $this->wantedContainerOf($start, $this->preparedImageOf($start));
        $name = new AgentContainer($start->actorId)->name();
        $existing = Option::fromValue($this->docker->inspectNamed($name));

        $this->assertReplaceable($start->actorId, $existing, $wanted);
    }

    /**
     * Starts the program in a terminal in a Docker container and gives the terminal connection to it.
     */
    #[Override]
    public function startTerminal(ProgramStartOptions $start): TerminalConnection
    {
        $socket = $this->startTerminalContainer($start);

        return new SocketTerminal($socket);
    }

    /**
     * Starts a terminal's own container with socat serving the program in a pseudo-terminal, and gives its socket.
     */
    private function startTerminalContainer(ProgramStartOptions $start): ContainerSocket
    {
        $image = $this->imageForStart($start);

        $startId = strtolower((string) Str::ulid());
        $source = "{$this->stdioRoot}/{$startId}";

        $this->writeArgv($source, $start);

        $mounts = [
            Mount::writable($source, Mount::DRIVER_STDIO_FOLDER),
            ...$this->loginMountsOf($start),
            ...$this->instructionMountsOf($start),
        ];

        $name = self::CONTAINER_PREFIX.$startId;
        $containerStart = $this->journalContainerOf($image, $name, self::TERMINAL_COMMAND, $mounts, $start);

        foreach ($start->environment as $variable => $value) {
            $containerStart = $containerStart->withEnvironmentEntry($variable, $value);
        }

        $this->ensureProjectDockerFolder($start);

        $container = $this->docker->startContainer($this->withProjectSocket($containerStart, $start));

        $this->registerProjectDocker($start, $container->id);

        $socket = new UnixSocket("{$source}/stdio.sock");

        return new ContainerSocket($socket, $this->docker, $container->id, $this->projectDockers());
    }

    /**
     * The id of the actor's running agent container as this start needs it, made anew when it is missing, stopped or
     * made for another image, account or folder.
     */
    private function agentContainerFor(ProgramStartOptions $start): string
    {
        $image = $this->imageForStart($start);

        $stdioSource = new AgentContainer($start->actorId)->sharedFolderIn($this->stdioRoot);

        $this->files->ensureDirectoryExists($stdioSource);

        $this->files->chmod($stdioSource, self::SHARED_FOLDER_MODE);

        $name = new AgentContainer($start->actorId)->name();
        $wanted = $this->wantedContainerOf($start, $image);
        $scratch = $this->scratchMountOf($start->actorId);

        $existing = Option::fromValue($this->docker->inspectNamed($name));

        $kept = $existing->filter(static fn (ContainerInspection $found): bool => $found->isRunning()
            && $found->matchesImageAndStart($wanted));

        foreach ($kept as $container) {
            return $container->id;
        }

        $this->assertReplaceable($start->actorId, $existing, $wanted);

        foreach ($existing as $replaced) {
            $this->packScratchOf($replaced, $scratch, $stdioSource);
        }

        $this->stopAgentContainer($start->actorId);

        $this->ensureProjectDockerFolder($start);

        $containerId = $this->docker->startContainer($wanted)->id;

        $this->scratchCopier->unpack($containerId, $stdioSource);

        return $containerId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function programImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        return new Some($this->resolver->resolve($actor, $provider, $session));
    }

    /**
     * The id of the image the start runs on: the image of its receipt while Docker still holds it on this machine, or
     * the provider image for a start that brings none.
     *
     * @param  ProgramStartOptions  $start
     * @return string
     *
     * @throws ProgramStartRefused
     */
    private function imageForStart(ProgramStartOptions $start): string
    {
        foreach ($start->programImage as $receipt) {
            $this->images->assertCurrent($receipt);

            return $receipt->imageDigest;
        }

        return $this->images->providerImage($this->providers->of($start->program))->digest;
    }

    /**
     * The id of the image the start would run on, without building one: a start whose provider image is not built yet
     * queues its build and is refused, to be tried again once it is ready.
     *
     * @param  ProgramStartOptions  $start
     * @return string
     *
     * @throws ProgramImagePreparing
     * @throws ProgramStartRefused
     */
    private function preparedImageOf(ProgramStartOptions $start): string
    {
        foreach ($start->programImage as $receipt) {
            $this->images->assertCurrent($receipt);

            return $receipt->imageDigest;
        }

        $provider = $this->providers->of($start->program);

        foreach ($this->images->existingProviderImage($provider) as $image) {
            return $image->digest;
        }

        $this->requestImage(new PrepareProviderImage($provider->key()));

        throw ProgramImagePreparing::refusal();
    }

    /**
     * Queues the build of an image, unless a build of it is queued or running already.
     */
    private function requestImage(PrepareProviderImage $preparation): void
    {
        $isFirst = new UniqueLock($this->cache)->acquire($preparation);

        if ($isFirst) {
            $this->jobs->dispatch($preparation);
        }
    }

    /**
     * The agent container a start names: its image, its folders and the folder it works in, with their digest.
     */
    private function wantedContainerOf(ProgramStartOptions $start, string $imageId): ContainerStart
    {
        $stdioSource = new AgentContainer($start->actorId)->sharedFolderIn($this->stdioRoot);
        $stdio = Mount::writable($stdioSource, Mount::DRIVER_STDIO_FOLDER);

        $name = new AgentContainer($start->actorId)->name();
        $scratch = $this->scratchMountOf($start->actorId);

        $mounts = [
            $stdio,
            ...$this->loginMountsOf($start),
            ...$this->instructionMountsOf($start),
            $scratch,
            ...$start->mounts,
        ];

        $labels = [
            self::IMAGE_LABEL => $imageId,
        ];

        $container = $this->journalContainerOf($imageId, $name, self::IDLE_COMMAND, $mounts, $start);

        return $this->withProjectSocket($container, $start)->withLabels($labels)->withDigestLabel();
    }

    /**
     * A container of the agent image that reaches the journal by its host name, with the folders it sees, working in the
     * start's folder.
     *
     * @param  string  $imageId
     * @param  string  $name
     * @param  list<string>  $command
     * @param  list<Mount>  $mounts
     * @param  ProgramStartOptions  $start
     * @return ContainerStart
     */
    private function journalContainerOf(
        string $imageId,
        string $name,
        array $command,
        array $mounts,
        ProgramStartOptions $start,
    ): ContainerStart {
        $container = ContainerStart::from([
            'image' => $imageId,
            'name' => $name,
            'command' => $command,
            'hosts' => [
                self::JOURNAL_HOST => $this->journalAddress,
            ],
            'mounts' => $mounts,
            'workingFolder' => $start->workingFolder,
        ]);

        return $container->withLabels([ContainerStart::ACTOR_LABEL => $start->actorId]);
    }

    /**
     * The actor's scratch volume, where its scratch folder is.
     */
    private function scratchMountOf(string $actorId): Mount
    {
        $volume = $this->scratchVolumeResolver->volumeOf($actorId);

        return Mount::writable($volume, ScratchFolderCopier::FOLDER);
    }

    /**
     * Refuses to replace the actor's running container while commands it started there in the background still run,
     * so none is cut off; a container that does not run or stays as it is may go on.
     *
     * @param  string  $actorId
     * @param  Option<ContainerInspection>  $existing
     * @param  ContainerStart  $wanted
     */
    private function assertReplaceable(string $actorId, Option $existing, ContainerStart $wanted): void
    {
        $isReplaced = $existing->filter(static fn (ContainerInspection $found): bool => $found->isRunning()
            && ! $found->matchesImageAndStart($wanted))->isDefined();

        if (! $isReplaced) {
            return;
        }

        $running = $this->processes->runningInBackgroundOf($actorId);

        if ($running !== []) {
            throw ProgramStartRefused::commandsRunning(array_map(self::commandOf(...), $running));
        }
    }

    /**
     * The name a background command was started under.
     */
    private static function commandOf(ProcessResource $process): string
    {
        return $process->name->getOrElse($process->command);
    }

    /**
     * Packs the scratch folder of a container made before the scratch volume, so its files move into the volume.
     */
    private function packScratchOf(ContainerInspection $container, Mount $scratch, string $sharedFolder): void
    {
        $hasVolume = array_any($container->reportedMounts(), $scratch->isReportedAs(...));

        if (! $hasVolume) {
            $this->scratchCopier->pack($container, $sharedFolder);
        }
    }

    /**
     * Runs one turn's program in the agent container with socat serving it in a folder of the turn's own, and gives its
     * socket.
     */
    private function startTurn(string $containerId, ProgramStartOptions $start): UnixSocket
    {
        $turnId = strtolower((string) Str::ulid());
        $source = new AgentContainer($start->actorId)->sharedFolderIn($this->stdioRoot)."/{$turnId}";
        $inside = Mount::DRIVER_STDIO_FOLDER."/{$turnId}";

        $this->writeArgv($source, $start);

        $command = [
            ...self::SOCAT,
            "UNIX-LISTEN:{$inside}/stdio.sock,unlink-early,mode=0666",
            __('core.drivers.docker_program_launcher.start_turn.command', ['inside' => $inside]),
        ];

        $exec = ExecStart::inFolder($command, $start->workingFolder, $start->environment);
        $execId = $this->docker->createExec($containerId, $exec);

        $this->docker->runDetachedExec($execId);

        return new UnixSocket("{$source}/stdio.sock");
    }

    /**
     * Writes the program's command line into its stdio folder, where journal-provider reads it.
     */
    private function writeArgv(string $source, ProgramStartOptions $start): void
    {
        $programName = $this->providers->of($start->program)->programName();
        $argv = json_encode([$programName, ...$start->arguments], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $this->files->ensureDirectoryExists($source);
        // The program runs as the agent image's own user, which must be able to make its socket in the folder.
        $this->files->chmod($source, self::SHARED_FOLDER_MODE);
        $this->files->put("{$source}/argv.json", $argv);
    }

    /**
     * The journal's published instructions folder, mounted read-only where every image links its program's home
     * instructions file, so a new version is seen in place; none when the start brings none.
     *
     * @param  ProgramStartOptions  $start
     * @return list<Mount>
     */
    private function instructionMountsOf(ProgramStartOptions $start): array
    {
        $mounts = [];

        foreach ($start->instructionsFolder as $folder) {
            $mounts[] = Mount::readOnly($folder, Mount::INSTRUCTIONS_FOLDER);
        }

        return $mounts;
    }

    /**
     * The account's login, mounted read-only where the program reads it, and its sessions' transcripts beside it; none
     * when the start names no account.
     *
     * @param  ProgramStartOptions  $start
     * @return list<Mount>
     */
    private function loginMountsOf(ProgramStartOptions $start): array
    {
        if ($start->accountId->isEmpty()) {
            return [];
        }

        $accountId = $start->accountId->get();
        $provider = $this->providers->of($start->program);
        $missing = AccountRefused::loginMissing($accountId, $start->program);
        $account = Account::findById($accountId)->getOrThrow($missing);

        $account->assertProvider($provider);

        $loginSource = $this->logins->loginPathOf($account->id, $provider);
        $sessionsSource = $this->logins->sessionsPathOf($account->id);

        return [
            Mount::readOnly($loginSource, $provider->loginFilePathInContainer()),
            Mount::writable($sessionsSource, $provider->sessionsPathInContainer()),
        ];
    }

    /**
     * The container with the project's own Docker socket mounted, for an eligible writer; the container unchanged
     * otherwise.
     */
    private function withProjectSocket(ContainerStart $container, ProgramStartOptions $start): ContainerStart
    {
        foreach ($this->projectDockers() as $projects) {
            foreach ($projects->directoryFor($start) as $path) {
                return $container->withMount(Mount::readOnly($path, '/run/project-docker'))
                    ->withGroup(self::PROJECT_DOCKER_GROUP)
                    ->withEnvironmentEntry('TESTCONTAINERS_HOST_OVERRIDE', '127.0.0.1')
                    ->withEnvironmentEntry('TESTCONTAINERS_DOCKER_SOCKET_OVERRIDE', '/var/run/docker.sock');
            }
        }

        return $container;
    }

    /**
     * Makes the project folder's Docker folder before a container mounts it, as Docker refuses a missing one.
     */
    private function ensureProjectDockerFolder(ProgramStartOptions $start): void
    {
        foreach ($this->projectDockers() as $projects) {
            foreach ($projects->directoryFor($start) as $path) {
                $this->files->ensureDirectoryExists($path);

                $this->files->chmod($path, self::SHARED_FOLDER_MODE);
            }
        }
    }

    /**
     * Records the container as the live writer of the project folder's Docker.
     */
    private function registerProjectDocker(ProgramStartOptions $start, string $containerId): void
    {
        foreach ($this->projectDockers() as $projects) {
            $projects->register($start, $containerId);
        }
    }

    /**
     * Lets the project folder's Docker go before the container is removed.
     */
    private function beforeProjectDockerRemoval(string $containerId): void
    {
        foreach ($this->projectDockers() as $projects) {
            $projects->beforeRemoval($containerId);
        }
    }

    /**
     * The project Dockers of the enabled domains.
     *
     * @return list<ProjectDocker>
     */
    private function projectDockers(): array
    {
        $dockers = [];

        foreach ($this->domains->providing(ProjectDockerProvider::class) as $domain) {
            $dockers[] = $this->container->make($domain->projectDocker());
        }

        return $dockers;
    }
}
