<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\KeptDriverData;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\ReuseRunToken\ReuseRunTokenCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Contracts\Settings;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Connects an agent's turn to the driver that stayed open since its last one, or starts one that stays open. One that was
 * started in another way, such as on another model or before its instructions changed, is ended first.
 */
final readonly class KeptDriverLauncher
{
    /**
     * The image's own script that holds a driver open.
     */
    private const string KEEP_COMMAND = '/usr/local/bin/journal-provider-keep';

    /**
     * How often to look whether a closed driver is gone, and how long to wait between.
     */
    private const int GONE_TRIES = 60;

    private const int GONE_MILLISECONDS = 100;

    public function __construct(
        private DockerService $docker,
        private DriverCommandWriter $writer,
        private KeptDriverStore $kept,
        private KeptDriverDigest $digests,
        private KeptDriverEnder $ender,
        private DriverRunStore $runs,
        private CommandBus $commands,
        private Settings $settings,
        private Filesystem $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $stdioRoot,
    ) {}

    /**
     * Whether drivers stay open after a turn.
     */
    public function isOn(): bool
    {
        return $this->settings->numberOf(DriverLauncher::OPEN_MINUTES) > 0;
    }

    /**
     * Whether the agent has a driver open that its next turn may go on with.
     */
    public function hasOpenDriver(string $actorId): bool
    {
        return $this->isOn() && $this->kept->find($actorId)->filter($this->isRunning($actorId, ?))->isDefined();
    }

    /**
     * The connection of a turn to the agent's open driver.
     *
     * @param  DriverProcessOptions  $start
     * @param  string  $containerId
     * @param  list<string>  $lastingArguments  its arguments as far as the agent's next turn has the same
     * @return DriverConnection
     *
     * @throws DriverStartRefused when the earlier driver still runs and could not be ended
     */
    public function start(DriverProcessOptions $start, string $containerId, array $lastingArguments): DriverConnection
    {
        $digest = $this->digests->of($start, $containerId, $lastingArguments);

        foreach ($this->kept->take($start->actorId) as $driver) {
            foreach ($this->openConnectionTo($start->actorId, $driver) as $connection) {
                if ($driver->digest === $digest) {
                    $this->reuseToken($start, $driver);

                    return new KeptConnection($connection, $this->kept, $start->actorId, $driver, hasSaidOpen: true);
                }

                $connection->close();

                $this->waitUntilGone($start->actorId, $driver);
            }

            $this->endIfRunning($start->actorId, $containerId, $driver);

            // The container's user empties the folder and cannot remove it.
            $this->files->deleteDirectory($this->folderOf($start->actorId, $driver));
        }

        return $this->startNew($start, $containerId, $digest);
    }

    /**
     * Ends every driver held open in the agent's container, also one that is no longer remembered.
     *
     * @param  string  $containerId
     *
     * @throws DriverStartRefused when one still runs
     */
    public function endOpenDrivers(string $containerId): void
    {
        if (! $this->ender->hasEndedAll($containerId)) {
            throw DriverStartRefused::driverNotEnded();
        }
    }

    /**
     * Starts the driver in its agent's container, where it stays open for the time set; the connection is made once the turn
     * reads or writes.
     */
    private function startNew(DriverProcessOptions $start, string $containerId, string $digest): KeptConnection
    {
        $name = strtolower((string) Str::ulid());
        $token = $start->hookToken()->getOrElse('');

        $driver = KeptDriverData::from([
            'folder' => $name,
            'digest' => $digest,
            'tokenHash' => DriverRun::hashOf($token),
        ]);

        $openSeconds = $this->settings->numberOf(DriverLauncher::OPEN_MINUTES) * 60;

        $inside = self::insideOf($driver);

        $this->writer->write($this->folderOf($start->actorId, $driver), $inside, $start);

        $command = [self::KEEP_COMMAND, $inside, (string) $openSeconds];
        $exec = ExecStart::inFolder($command, $start->workingFolder, $start->environment);

        $this->docker->runDetachedExec($this->docker->createExec($containerId, $exec));

        $connection = new SocketConnection($this->socketOf($start->actorId, $driver));

        return new KeptConnection($connection, $this->kept, $start->actorId, $driver, hasSaidOpen: false);
    }

    /**
     * The folder of the kept driver as its container knows it.
     */
    private static function insideOf(KeptDriverData $driver): string
    {
        return Mount::DRIVER_STDIO_FOLDER."/{$driver->folder}";
    }

    /**
     * Waits until a driver that was closed has ended, which empties its folder: two of them at once would hold the same
     * session, and the second one is refused.
     */
    private function waitUntilGone(string $actorId, KeptDriverData $driver): void
    {
        $tries = 0;

        while ($this->isRunning($actorId, $driver) && $tries < self::GONE_TRIES) {
            clearstatcache();

            Sleep::for(self::GONE_MILLISECONDS)->milliseconds();

            $tries++;
        }
    }

    /**
     * Ends a driver that still runs, so no second one starts beside it; one that stays is kept for the next try.
     *
     * @param  string  $actorId
     * @param  string  $containerId
     * @param  KeptDriverData  $driver
     * @return void
     *
     * @throws DriverStartRefused
     */
    private function endIfRunning(string $actorId, string $containerId, KeptDriverData $driver): void
    {
        if (! $this->isRunning($actorId, $driver)) {
            return;
        }

        if ($this->ender->hasEnded($containerId, self::insideOf($driver))) {
            return;
        }

        $this->kept->put($actorId, $driver);

        throw DriverStartRefused::driverNotEnded();
    }

    /**
     * The connection to the driver while it is still open.
     *
     * @param  string  $actorId
     * @param  KeptDriverData  $driver
     * @return Option<SocketConnection>
     */
    private function openConnectionTo(string $actorId, KeptDriverData $driver): Option
    {
        $socket = $this->socketOf($actorId, $driver);

        if (! $socket->isAnswering()) {
            return new None();
        }

        $connection = new SocketConnection($socket);

        return Option::when(self::isOpen($connection), $connection);
    }

    /**
     * Whether the driver at the other end is open, which it says itself.
     */
    private static function isOpen(SocketConnection $connection): bool
    {
        return $connection->readLine()->filter(
            static fn (string $line): bool => $line === KeptConnection::OPEN_LINE,
        )->isDefined();
    }

    /**
     * Has the turn's run answer to the token the driver was started with, as its hooks and tools go on calling with it.
     */
    private function reuseToken(DriverProcessOptions $start, KeptDriverData $driver): void
    {
        $run = $start->hookToken()->flatMap($this->openRunWith(...));

        foreach ($run as $open) {
            $this->commands->dispatch(new ReuseRunTokenCommand($open->id, $driver->tokenHash));
        }
    }

    /**
     * The run the token was made for, while it has not ended.
     *
     * @param  string  $token
     * @return Option<DriverRunContract>
     */
    private function openRunWith(#[SensitiveParameter] string $token): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byToken($token)->open());
    }

    /**
     * Whether the driver has not ended yet, which removes its group file. Connecting to look would end it.
     */
    private function isRunning(string $actorId, KeptDriverData $driver): bool
    {
        return $this->files->exists($this->groupFileOf($actorId, $driver));
    }

    /**
     * The file that is there for as long as the driver runs.
     */
    private function groupFileOf(string $actorId, KeptDriverData $driver): string
    {
        return $this->folderOf($actorId, $driver).'/provider.group';
    }

    /**
     * The socket on which the kept driver is reached.
     *
     * @param  string  $actorId
     * @param  KeptDriverData  $driver
     * @return UnixSocket
     */
    private function socketOf(string $actorId, KeptDriverData $driver): UnixSocket
    {
        return new UnixSocket($this->folderOf($actorId, $driver).'/stdio.sock');
    }

    /**
     * The folder of the kept driver among those its container shares.
     *
     * @param  string  $actorId
     * @param  KeptDriverData  $driver
     * @return string
     */
    private function folderOf(string $actorId, KeptDriverData $driver): string
    {
        return new AgentContainer($actorId)->sharedFolderIn($this->stdioRoot)."/{$driver->folder}";
    }
}
