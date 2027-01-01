<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Filesystem\Filesystem;

/**
 * Keeps when a program of a machine last asked the journal, and says whether one is there now.
 */
final readonly class MachinePresence
{
    private const string KEY = 'terminals.machine-asked.';

    private const string BACK = 'terminals.machine-back.';

    private const string FOLDER = '/starts-service';

    private const int HERE_SECONDS = 60;

    private const int NOTE_EVERY_SECONDS = 20;

    public function __construct(
        private Repository $cache,
        private Filesystem $files,
        #[Config('journal.updates.folder')]
        private string $installation,
    ) {}

    /**
     * Keeps that a program of the machine asked now, writing only once the last note has aged.
     */
    public function note(string $machineDigest): void
    {
        $now = now()->getTimestamp();
        // Redis gives a number back as text.
        $notedAt = (int) $this->cache->get(self::KEY.$machineDigest, 0);

        if ($now - $notedAt < self::NOTE_EVERY_SECONDS) {
            return;
        }

        // Nothing is noted: no program of the machine asked for a while.
        if ($notedAt === 0) {
            $this->cache->forever(self::BACK.$machineDigest, $now);
        }

        $this->cache->put(self::KEY.$machineDigest, $now, self::HERE_SECONDS);
    }

    /**
     * The seconds since the programs of the machine started to ask again; none while none of them asks.
     *
     * @param  string  $machineDigest
     * @return Option<int>
     */
    public function secondsSinceBack(string $machineDigest): Option
    {
        if (! $this->cache->has(self::KEY.$machineDigest)) {
            return new None();
        }

        return Option::fromValue($this->cache->get(self::BACK.$machineDigest))
            ->map(static fn (mixed $at): int => now()->getTimestamp() - (int) $at);
    }

    /**
     * Whether a program of the machine asked lately, or the machine service of the journal's own machine did.
     */
    public function isHere(string $machineDigest): bool
    {
        if ($this->cache->has(self::KEY.$machineDigest)) {
            return true;
        }

        return in_array($machineDigest, $this->ownDigests(), true);
    }

    /**
     * The journal's own machine, while its service asked lately; none when several stand there.
     *
     * @return Option<string>
     */
    public function ownMachine(): Option
    {
        $digests = $this->ownDigests();

        return Option::when(count($digests) === 1, static fn (): string => $digests[0]);
    }

    /**
     * @return list<string>
     */
    private function ownDigests(): array
    {
        $folder = $this->installation.self::FOLDER;

        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        $since = now()->getTimestamp() - self::HERE_SECONDS;
        $digests = [];

        foreach ($this->files->files($folder) as $file) {
            if ($file->getMTime() > $since) {
                $digests[] = $file->getFilename();
            }
        }

        return $digests;
    }
}
