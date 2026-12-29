<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ReportedContainer;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;

/**
 * Lists what the Docker of agents holds for work the clock runs, and nothing while it cannot be reached.
 */
final readonly class ReachableDocker
{
    /**
     * Marks that the loss of a Docker that should be there was written down.
     */
    private const string AWAY_KEY = 'docker.agents-away';

    public function __construct(
        private UpdateFolder $folder,
        private Filesystem $files,
        private Repository $cache,
        #[Config('journal.docker.socket')]
        private string $socket,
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

        return $listed;
    }

    /**
     * Writes one line for each time a Docker that should be there is lost; one that was left out on purpose gets none.
     */
    private function noteAway(): void
    {
        if ($this->isExpected() && $this->cache->add(self::AWAY_KEY, true)) {
            Log::warning('The Docker of agents cannot be reached.');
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
