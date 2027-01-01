<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Docker\Support\ContainerDescriptor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\ContainerExtension;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Events\AgentContainerStarted;
use App\Engine\Drivers\Events\AgentContainerStopped;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\ContainerNotMade;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\ScratchVolumeResolver;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use Override;

/**
 * Runs a provider's driver in an agent container, served by socat on a socket in a folder shared with the container:
 * an agent's turns in one container that stays up until its actor goes offline, a terminal in a container of its own.
 */
#[Scoped]
final readonly class DockerDriverLauncher implements DriverLauncher
{
    /**
     * socat serves the driver's input and output on the shared socket. After the journal ends the driver's input, it
     * keeps reading the answer for up to an hour instead of its default half second.
     */
    private const array SOCAT = ['socat', '-t', '3600'];

    /**
     * How socat starts the driver: the image's own script, which reads the driver's command line from its folder.
     */
    private const string PROVIDER_COMMAND = 'EXEC:/usr/local/bin/journal-provider';

    /**
     * What an agent's container runs between its turns: nothing, until it is stopped.
     */
    private const array IDLE_COMMAND = ['sleep', 'infinity'];

    /**
     * The label with the digest of what the container's image was built from, so a changed image replaces it.
     */
    private const string IMAGE_LABEL = 'journal.image';

    /**
     * The label of a container whose programs gain no rights beyond those it starts with.
     */
    private const string RIGHTS_LABEL = 'journal.rights';

    private const int STOP_GRACE_SECONDS = 5;

    /**
     * How many programs keep a container open: the first one of Docker, and the one that sleeps.
     */
    private const int KEEPING_OPEN = 2;

    /**
     * The program that stands at the socket of the project's Docker while that does not run (journal-docker-door.sh).
     */
    private const string DOCKER_DOOR = 'journal-docker-door';

    /**
     * The same, with the driver in a pseudo-terminal of its own session, so it runs as it does for a user.
     */
    private const array TERMINAL_COMMAND = [
        ...self::SOCAT,
        'UNIX-LISTEN:'.Mount::DRIVER_STDIO_FOLDER.'/stdio.sock,unlink-early,mode=0666',
        self::PROVIDER_COMMAND.',pty,setsid,ctty,stderr',
    ];

    public const string CONTAINER_PREFIX = 'journal-run-';

    /**
     * The host name the agent image's hook relay reaches the journal at.
     */
    private const string JOURNAL_HOST = 'journal';

    private const int SHARED_FOLDER_MODE = 0777;

    /**
     * The mode of a folder the agent's container reads and only the journal writes in.
     */
    private const int JOURNAL_FOLDER_MODE = 0755;

    public function __construct(
        private DockerService $docker,
        private Journal $journal,
        private DriverImageResolver $images,
        private AgentImageResolver $resolver,
        private Filesystem $files,
        private LoginFileWriter $logins,
        private AccountProviderRegistry $providers,
        private Dispatcher $events,
        private ScratchVolumeResolver $scratchVolumeResolver,
        private ProcessReader $processes,
        private DriverCommandWriter $writer,
        private SignInLender $signIns,
        private KeptDriverLauncher $keptDrivers,
        private AgentFolderCleaner $folders,
        private MachineShares $shares,
        private ImageSealReader $seals,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $stdioRoot,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * Connects to the driver in the agent's container: one that stays open between turns, or one started for this turn.
     */
    #[Override]
    public function start(DriverProcessOptions $start): DriverConnection
    {
        $containerId = $this->agentContainerFor($start);

        $this->prepareTurn($start, $containerId);

        $this->folders->removeEndedTurns($start->actorId);

        foreach ($start->lastingArguments->filter($this->keptDrivers->isOn(...)) as $lastingArguments) {
            return $this->keptDrivers->start($start, $containerId, $lastingArguments);
        }

        $socket = $this->startTurn($containerId, $start);

        return new SocketConnection($socket);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endOpenDrivers(string $actorId): void
    {
        $container = $this->docker->inspectNamed(new AgentContainer($actorId)->name());

        foreach ($container->filter(static fn (ContainerInspection $found): bool => $found->isRunning()) as $found) {
            $this->keptDrivers->endOpenDrivers($found->id);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAgentContainerAtWork(string $actorId): bool
    {
        try {
            return $this->docker->inspectNamed(new AgentContainer($actorId)->name())
                ->filter(static fn (ContainerInspection $found): bool => $found->isRunning())
                ->filter(fn (ContainerInspection $found): bool => $this->programCountIn($found) > self::KEEPING_OPEN)
                ->isDefined();
        } catch (RequestException|ConnectionException|ExecStreamFailed $failure) {
            // One that can't answer keeps its agent as it is, and the others are still looked at.
            report($failure);

            return true;
        }
    }

    /**
     * How many programs run in the container, without the one that waits for the first use of the project's Docker.
     */
    private function programCountIn(ContainerInspection $container): int
    {
        return $this->docker->programCountOf($container->id, self::DOCKER_DOOR);
    }

    /**
     * Stops and removes the actor's agent container; nothing when it has none.
     */
    #[Override]
    public function stopAgentContainer(string $actorId): void
    {
        $this->removeAgentContainer(new AgentContainerStopped($actorId));
    }

    /**
     * Stops and removes the agent container of the actor the event names, then raises it; nothing when there is none.
     */
    private function removeAgentContainer(AgentContainerStopped $stopped): void
    {
        $actorId = $stopped->actorId;
        $name = new AgentContainer($actorId)->name();
        $container = $this->docker->inspectNamed($name);

        foreach ($container as $found) {
            foreach ($this->extensions() as $extension) {
                $extension->beforeRemoval($found->id);
            }

            $this->docker->stopContainer($found->id, self::STOP_GRACE_SECONDS);

            $this->docker->removeContainer($found->id);

            $this->folders->removeTurns($actorId);

            $this->events->dispatch($stopped);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stepsOf(DriverProcessOptions $start): array
    {
        $wanted = $this->wantedContainerOf($start, $this->preparedImageOf($start));
        $name = new AgentContainer($start->actorId)->name();
        $existing = $this->docker->inspectNamed($name);

        if ($this->runningOn($start->actorId, $existing, $wanted)->isDefined()) {
            return $this->stepsInContainer($start->actorId);
        }

        $this->assertReplaceable($start->actorId, $existing, $wanted);

        if ($existing->filter(self::isKeptFor($wanted, ?))->isEmpty()) {
            return StartStep::MakeContainer->andLater();
        }

        return $this->stepsInContainer($start->actorId);
    }

    /**
     * The steps left when the agent already has the container it needs.
     *
     * @param  string  $actorId
     * @return list<StartStep>
     */
    private function stepsInContainer(string $actorId): array
    {
        if ($this->keptDrivers->hasOpenDriver($actorId)) {
            return [];
        }

        return StartStep::StartDriver->andLater();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertImageReady(AccountProvider $provider): void
    {
        $this->preparedProviderImageOf($provider);
    }

    /**
     * Starts the driver in a terminal in a Docker container and gives the terminal connection to it.
     */
    #[Override]
    public function startTerminal(DriverProcessOptions $start): TerminalConnection
    {
        $socket = $this->startTerminalContainer($start);

        return new SocketTerminal($socket);
    }

    /**
     * Starts a terminal's own container with socat serving the driver in a pseudo-terminal, and gives its socket.
     */
    private function startTerminalContainer(DriverProcessOptions $start): ContainerSocket
    {
        $image = $this->imageForStart($start);

        $startId = strtolower((string) Str::ulid());
        $source = "{$this->stdioRoot}/{$startId}";

        $mounts = [
            Mount::writable($source, Mount::DRIVER_STDIO_FOLDER),
            ...$this->loginMountsOf($start),
            ...$this->instructionMountsOf($start),
        ];

        $name = self::CONTAINER_PREFIX.$startId;

        $containerStart = $this->journalContainerOf($image, $name, self::TERMINAL_COMMAND, $mounts, $start)
            ->withPurpose(ContainerPurpose::Driver);

        $containerStart = $this->withSignInRoom($containerStart, $start)->withEnvironment($start->environment);
        $isStarted = false;

        // The copy of the sign-in comes last, and goes with the folder when the terminal did not start.
        try {
            $this->writer->write($source, Mount::DRIVER_STDIO_FOLDER, $start);

            $this->assertImageIntact($image, $start);

            $container = $this->docker->startContainer($this->extended($containerStart, $start));

            $this->prepareTurn($start, $container->id);

            $isStarted = true;
        } finally {
            if (! $isStarted) {
                $this->files->deleteDirectory($source);
            }
        }

        $socket = new UnixSocket("{$source}/stdio.sock");

        return new ContainerSocket(
            $socket,
            $this->docker,
            $container->id,
            $this->files,
            $source,
            $this->extensions(),
        );
    }

    /**
     * The id of the actor's running agent container as this start needs it, made anew when it is missing, stopped or
     * made for another image, account or folder.
     */
    private function agentContainerFor(DriverProcessOptions $start): string
    {
        $image = $this->imageForStart($start);

        // Also for a container that is kept, which may run an image made before this was asked of it.
        $this->assertImageIntact($image, $start);

        $this->prepareSharedFolder(new AgentContainer($start->actorId));

        $name = new AgentContainer($start->actorId)->name();
        $wanted = $this->wantedContainerOf($start, $image);

        $existing = $this->docker->inspectNamed($name);

        foreach ($existing->filter(self::isKeptFor($wanted, ?)) as $container) {
            return $container->id;
        }

        foreach ($this->runningOn($start->actorId, $existing, $wanted) as $container) {
            return $container->id;
        }

        $this->assertReplaceable($start->actorId, $existing, $wanted);

        $this->removeAgentContainer(new AgentContainerStopped($start->actorId, isReplaced: true));

        try {
            $containerId = $this->docker->startContainer($wanted)->id;
        } catch (ConnectionException|RequestException $failure) {
            throw ContainerNotMade::after($failure);
        }

        $this->events->dispatch(new AgentContainerStarted($start->actorId));

        return $containerId;
    }

    /**
     * Refuses the start before anything runs when the image does not hold what it was built with.
     *
     * @param  string  $image
     * @param  DriverProcessOptions  $start
     * @return void
     *
     * @throws DriverStartRefused
     */
    private function assertImageIntact(string $image, DriverProcessOptions $start): void
    {
        $current = $this->providers->of($start->driver)->files()->sealPaths();

        // The provider image alone is the one the others are measured against.
        foreach ($start->driverImage->filter(self::isOfSelection(...)) as $receipt) {
            // The image is held to the paths it was sealed with, also where this version seals others.
            $found = $this->seals->sealOf($image, $receipt->sealPaths->getOrElse($current))->digest;

            if ($receipt->sealDigest->select($found)->isEmpty()) {
                throw DriverStartRefused::changedImage();
            }
        }
    }

    /**
     * Whether the receipt is of an image built for a selection.
     */
    private static function isOfSelection(DriverImageData $receipt): bool
    {
        return $receipt->selectionDigest->isDefined();
    }

    /**
     * Whether the container runs as the start wants it, so it stays as it is.
     */
    private static function isKeptFor(ContainerStart $wanted, ContainerInspection $found): bool
    {
        return $found->isRunning() && $found->matchesImageAndStart($wanted);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function driverImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        return new Some($this->resolver->resolve($actor, $provider, $session));
    }

    /**
     * Makes the folder shared with the agent's container. Only the journal changes what lies in it, so no agent can put a
     * link in the way of a turn; the agent writes in the folder of its processes alone.
     */
    private function prepareSharedFolder(AgentContainer $container): void
    {
        $folder = $container->sharedFolderIn($this->stdioRoot);
        $processes = $container->processesFolderIn($this->stdioRoot);

        $this->files->ensureDirectoryExists($folder);

        $this->files->chmod($folder, self::JOURNAL_FOLDER_MODE);

        if ($this->files->exists($processes) && $this->files->type($processes) === 'link') {
            $this->files->delete($processes);
        }

        $this->files->ensureDirectoryExists($processes);

        $this->files->chmod($processes, self::SHARED_FOLDER_MODE);
    }

    /**
     * The id of the image the start runs on: the image of its receipt while Docker still holds it on this machine, or
     * the provider image for a start that brings none.
     *
     * @param  DriverProcessOptions  $start
     * @return string
     *
     * @throws DriverStartRefused
     */
    private function imageForStart(DriverProcessOptions $start): string
    {
        return $this->receiptImageOf($start)
            ->getOrCall(fn (): string => $this->images->providerImage($this->providers->of($start->driver))->digest);
    }

    /**
     * The id of the image the start would run on, without building one; refused while that image is not built yet.
     *
     * @param  DriverProcessOptions  $start
     * @return string
     *
     * @throws DriverImagePreparing
     * @throws DriverStartRefused
     */
    private function preparedImageOf(DriverProcessOptions $start): string
    {
        return $this->receiptImageOf($start)
            ->getOrCall(fn (): string => $this->preparedProviderImageOf($this->providers->of($start->driver)));
    }

    /**
     * The id of the image of the start's receipt, which Docker still has to hold on this machine; none for a start that
     * brings no receipt.
     *
     * @param  DriverProcessOptions  $start
     * @return Option<string>
     *
     * @throws DriverStartRefused
     */
    private function receiptImageOf(DriverProcessOptions $start): Option
    {
        foreach ($start->driverImage as $receipt) {
            $this->images->assertCurrent($receipt);

            return new Some($receipt->imageDigest);
        }

        return new None();
    }

    /**
     * The id of the provider's image; one that is not built yet is refused, with its build queued.
     *
     * @param  AccountProvider  $provider
     * @return string
     *
     * @throws DriverImagePreparing
     */
    private function preparedProviderImageOf(AccountProvider $provider): string
    {
        $receipt = $this->images->preparedProviderReceipt($provider)->getOrThrow(DriverImagePreparing::refusal());

        return $receipt->imageDigest;
    }

    /**
     * The agent container a start names: its image, its folders and the folder it works in, with their digest.
     */
    private function wantedContainerOf(DriverProcessOptions $start, string $imageId): ContainerStart
    {
        $stdioSource = new AgentContainer($start->actorId)->sharedFolderIn($this->stdioRoot);
        $stdio = Mount::writable($stdioSource, Mount::DRIVER_STDIO_FOLDER);

        $name = new AgentContainer($start->actorId)->name();
        $scratch = $this->scratchMountOf($start->actorId);
        $temporaryVolume = $this->scratchVolumeResolver->temporaryVolumeOf($start->actorId);

        $mounts = [
            $stdio,
            ...$this->loginMountsOf($start),
            ...$this->instructionMountsOf($start),
            $scratch,
            Mount::temporary($temporaryVolume),
            ...$start->mounts,
        ];

        // A container made without the limit on rights lacks the label, so the next start replaces it.
        $labels = [
            self::IMAGE_LABEL => $imageId,
            self::RIGHTS_LABEL => 'kept',
        ];

        $container = $this->journalContainerOf($imageId, $name, self::IDLE_COMMAND, $mounts, $start)
            ->withPurpose(ContainerPurpose::Agent)
            ->limitedTo($this->shares->limitPerContainer());

        $container = $this->withSignInRoom($container, $start);

        return $this->extended($container, $start)->withLabels($labels)->withDigestLabel();
    }

    /**
     * A container of the agent image that reaches the journal by its host name, with the folders it sees, working in the
     * start's folder.
     *
     * @param  string  $imageId
     * @param  string  $name
     * @param  list<string>  $command
     * @param  list<Mount>  $mounts
     * @param  DriverProcessOptions  $start
     * @return ContainerStart
     */
    private function journalContainerOf(
        string $imageId,
        string $name,
        array $command,
        array $mounts,
        DriverProcessOptions $start,
    ): ContainerStart {
        $container = new ContainerStart(
            image: $imageId,
            name: $name,
            command: $command,
            hosts: [self::JOURNAL_HOST => $this->journalAddress],
            mounts: $mounts,
            workingFolder: Option::fromValue($start->workingFolder),
        );

        return $container->withLabels([ContainerStart::ACTOR_LABEL => $start->actorId]);
    }

    /**
     * The actor's scratch volume, where its scratch folder is.
     */
    private function scratchMountOf(string $actorId): Mount
    {
        $volume = $this->scratchVolumeResolver->volumeOf($actorId);

        return Mount::writable($volume, WorkingFolderReader::SCRATCH_FOLDER);
    }

    /**
     * Refuses to replace the actor's running container while commands there that end by themselves still run; one that
     * does not run or stays as it is may go on.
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

        $running = $this->commandsRunningOf($actorId);

        if ($running !== []) {
            throw CommandsStillRunning::holding(array_map(self::holdingOf(...), $running));
        }
    }

    /**
     * The commands that run in the background of the actor's container and end by themselves.
     *
     * @param  string  $actorId
     * @return list<ProcessResource>
     */
    private function commandsRunningOf(string $actorId): array
    {
        return collect($this->processes->startedInBackgroundOf($actorId))
            ->reject(static fn (ProcessResource $process): bool => $process->type->staysOn())
            ->values()
            ->all();
    }

    /**
     * The container made without the limit on rights that runs on while commands do, so no message waits for the limit.
     *
     * @param  string  $actorId
     * @param  Option<ContainerInspection>  $existing
     * @param  ContainerStart  $wanted
     * @return Option<ContainerInspection>
     */
    private function runningOn(string $actorId, Option $existing, ContainerStart $wanted): Option
    {
        $unlimited = $wanted->withoutLabels(self::RIGHTS_LABEL, ContainerDescriptor::LABEL)->withDigestLabel();

        return $existing->filter(self::isKeptFor($unlimited, ?))
            ->filter(fn (): bool => $this->commandsRunningOf($actorId) !== []);
    }

    /**
     * The process as what waits for it shows it.
     */
    private static function holdingOf(ProcessResource $process): HoldingProcessData
    {
        $name = $process->name->getOrElse($process->command);
        $reference = (string) $process->number->getOrElse($process->id);

        return new HoldingProcessData($process->id, $name, $reference);
    }

    /**
     * Runs one turn's driver in the agent container with socat serving it in a folder of the turn's own, and gives its
     * socket.
     */
    private function startTurn(string $containerId, DriverProcessOptions $start): UnixSocket
    {
        $turnId = strtolower((string) Str::ulid());
        $source = new AgentContainer($start->actorId)->sharedFolderIn($this->stdioRoot)."/{$turnId}";
        $inside = Mount::DRIVER_STDIO_FOLDER."/{$turnId}";

        $this->writer->write($source, $inside, $start);

        $command = [
            ...self::SOCAT,
            "UNIX-LISTEN:{$inside}/stdio.sock,unlink-early,mode=0666",
            implode(' ', [self::PROVIDER_COMMAND, "{$inside},setsid"]),
        ];

        $exec = ExecStart::inFolder($command, $start->workingFolder, $start->environment);
        $execId = $this->docker->createExec($containerId, $exec);

        $this->docker->runDetachedExec($execId);

        return new UnixSocket("{$source}/stdio.sock");
    }

    /**
     * The journal's published instructions folder, mounted read-only where every image links its driver's home
     * instructions file, so a new version is seen in place; none when the start brings none.
     *
     * @param  DriverProcessOptions  $start
     * @return list<Mount>
     */
    private function instructionMountsOf(DriverProcessOptions $start): array
    {
        $mounts = [];

        foreach ($start->instructionsFolder as $folder) {
            $mounts[] = Mount::readOnly($folder, Mount::INSTRUCTIONS_FOLDER);
        }

        return $mounts;
    }

    /**
     * The container with the memory a lent sign-in of the start's account is held in.
     */
    private function withSignInRoom(ContainerStart $container, DriverProcessOptions $start): ContainerStart
    {
        if ($start->accountId->isEmpty()) {
            return $container;
        }

        return $this->signIns->roomIn($container, $this->providers->of($start->driver));
    }

    /**
     * The account's sessions' transcripts, and its login mounted read-only where the driver reads it unless the driver
     * is lent a copy; none when the start names no account.
     *
     * @param  DriverProcessOptions  $start
     * @return list<Mount>
     */
    private function loginMountsOf(DriverProcessOptions $start): array
    {
        if ($start->accountId->isEmpty()) {
            return [];
        }

        $accountId = $start->accountId->get();
        $provider = $this->providers->of($start->driver);
        $missing = AccountRefused::loginMissing($accountId, $start->driver);
        $account = Account::findById($accountId)->getOrThrow($missing);

        $account->assertProvider($provider);

        if ($account->sign_in_refused_at->isDefined()) {
            throw AccountRefused::signInRefused($provider->label(), $account->label);
        }

        $sessionsSource = $this->logins->sessionsPathOf($account->id);
        $sessions = Mount::writable($sessionsSource, $provider->files()->sessionsPathInContainer());

        if ($provider->signIn()->lendsCopy()) {
            return [$sessions];
        }

        $loginSource = $this->logins->loginPathOf($account->id, $provider);

        return [
            Mount::readOnly($loginSource, $provider->signIn()->loginFilePathInContainer()),
            $sessions,
        ];
    }

    /**
     * The container with what the enabled domains add to it.
     */
    private function extended(ContainerStart $container, DriverProcessOptions $start): ContainerStart
    {
        $extended = $container;

        foreach ($this->extensions() as $extension) {
            $extended = $extension->extend($extended, $start);
        }

        return $extended;
    }

    /**
     * Makes what the domains added to the container ready for a turn.
     */
    private function prepareTurn(DriverProcessOptions $start, string $containerId): void
    {
        foreach ($this->extensions() as $extension) {
            $extension->prepareTurn($start, $containerId);
        }
    }

    /**
     * What the enabled domains add to the containers of agents.
     *
     * @return list<ContainerExtension>
     */
    private function extensions(): array
    {
        return $this->journal->extensions()->implementing(ContainerExtension::class)->make();
    }
}
