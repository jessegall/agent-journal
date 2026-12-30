<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ReportedContainer;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Psr\Log\LoggerInterface;

/**
 * Lists what the Docker of agents holds for work the clock runs, and nothing while it cannot be reached.
 */
final readonly class ReachableDocker
{
    /**
     * Holds when a Docker that should be there was first missed.
     */
    private const string AWAY_KEY = 'docker.agents-away';

    /**
     * Marks that its loss was written down.
     */
    private const string NOTED_KEY = 'docker.agents-away-noted';

    /**
     * How long it may be away, as at a restart, before a line says so.
     */
    private const int AWAY_SECONDS = 30;

    public function __construct(
        private UpdateFolder $folder,
        private Filesystem $files,
        private Repository $cache,
        #[Config('journal.docker.socket')]
        private string $socket,
        private LoggerInterface $log,
    ) {}

    /**
     * What the list of the Docker gives; one that cannot be asked for is empty.
     *
     * @template TItem
     *
     * @param  Closure(): array<int, TItem>  $list
     * @return array<int, TItem>
     */
    public function listed(Closure $list): array
    {
        try {
            $listed = $list();
        } catch (ConnectionException) {
            $this->noteAway();

            return [];
        }

        $this->cache->forget(self::AWAY_KEY);
        $this->cache->forget(self::NOTED_KEY);

        return $listed;
    }

    /**
     * Writes one line for each time a Docker that should be there stays lost; one that was left out on purpose gets
     * none.
     */
    private function noteAway(): void
    {
        if (! $this->isExpected()) {
            return;
        }

        $now = now()->getTimestamp();

        $this->cache->add(self::AWAY_KEY, $now);

        $isStillAway = $now - $this->cache->get(self::AWAY_KEY, $now) >= self::AWAY_SECONDS;

        if ($isStillAway && $this->cache->add(self::NOTED_KEY, true)) {
            $this->log->warning('The Docker of agents cannot be reached.', [
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);
        }
    }

    /**
     * Whether its socket stands, or the updater reports its service.
     */
    private function isExpected(): bool
    {
        if ($this->files->exists($this->socket)) {
            return true;
        }

        $reported = $this->folder->isReporting() ? $this->folder->containers() : [];

        return array_any($reported, static fn (ReportedContainer $container): bool => $container->holdsAgents());
    }
}
