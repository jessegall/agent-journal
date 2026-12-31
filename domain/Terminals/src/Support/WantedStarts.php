<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Filesystem\Filesystem;

/**
 * Notifies the programs of a machine that an agent waits there: in the cache for answers to their requests, and in a
 * file the machine service of the journal's own machine reads.
 */
final readonly class WantedStarts
{
    private const string KEY = 'terminals.starts-wanted.';

    private const string REQUESTS = '/requests';

    private const string FOLDER = self::REQUESTS.'/starts-wanted';

    private const string LEAVING = 'terminals.leaving.';

    public function __construct(
        private Repository $cache,
        private Filesystem $files,
        #[Config('journal.updates.folder')]
        private string $installation,
    ) {}

    /**
     * Notes that an agent waits on the machine, which may start it from the given time.
     */
    public function note(string $machineDigest, int $readyAt): void
    {
        $first = min($readyAt, (int) $this->cache->get(self::KEY.$machineDigest, $readyAt));

        $this->cache->forever(self::KEY.$machineDigest, $first);

        // Only the web server may write there; elsewhere the note in the cache reaches the open terminals of the machine.
        if ($this->files->isWritable($this->installation.self::REQUESTS)) {
            $this->files->ensureDirectoryExists($this->installation.self::FOLDER);

            $this->files->put($this->fileOf($machineDigest), (string) $first);
        }
    }

    /**
     * @param  string  $machineDigest
     * @return void
     */
    public function forget(string $machineDigest): void
    {
        $this->cache->forget(self::KEY.$machineDigest);

        $this->files->delete($this->fileOf($machineDigest));
    }

    /**
     * Whether an agent on the machine may be started by now.
     */
    public function waitOn(string $machineDigest): bool
    {
        $readyAt = $this->cache->get(self::KEY.$machineDigest);

        return $readyAt !== null && now()->getTimestamp() >= (int) $readyAt;
    }

    /**
     * Notes that the program of the run is to end, for the answers to its own requests.
     */
    public function askToLeave(string $runId): void
    {
        $this->cache->put(self::LEAVING.$runId, true, now()->addDay());
    }

    /**
     * Whether the program of the run is to end.
     */
    public function isAskedToLeave(string $runId): bool
    {
        return $this->cache->has(self::LEAVING.$runId);
    }

    /**
     * @param  string  $machineDigest
     * @return string
     */
    private function fileOf(string $machineDigest): string
    {
        return $this->installation.self::FOLDER."/{$machineDigest}";
    }
}
