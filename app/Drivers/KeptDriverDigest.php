<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Updates\Contracts\UpdateFolder;
use Illuminate\Filesystem\Filesystem;

/**
 * Sums up all a driver reads only when it starts, so a turn that needs any of it different starts a new one: its
 * container, arguments and environment, its account's login, the agent's instructions and the version of the journal.
 */
final readonly class KeptDriverDigest
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private LoginFileWriter $logins,
        private UpdateFolder $updates,
        private Filesystem $files,
    ) {}

    /**
     * The digest of the start.
     *
     * @param  DriverProcessOptions  $start
     * @param  string  $containerId
     * @param  list<string>  $lastingArguments  its arguments as far as the agent's next turn has the same
     * @return string
     */
    public function of(DriverProcessOptions $start, string $containerId, array $lastingArguments): string
    {
        return hash('sha256', json_encode([
            $containerId,
            $start->driver,
            $lastingArguments,
            $start->workingFolder,
            $this->environmentOf($start),
            $this->loginOf($start),
            $this->instructionsOf($start),
            $this->updates->status()->installed->getOrElse(''),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * The environment without the token, which each turn has its own of.
     *
     * @param  DriverProcessOptions  $start
     * @return list<string>
     */
    private function environmentOf(DriverProcessOptions $start): array
    {
        $entries = array_filter(
            $start->environment->entries(),
            static fn (string $entry): bool => ! str_starts_with($entry, DriverStartOptions::TOKEN_VARIABLE.'='),
        );

        sort($entries);

        return $entries;
    }

    /**
     * The digest of the login file of the start's account; blank when there is none.
     *
     * @param  DriverProcessOptions  $start
     * @return string
     */
    private function loginOf(DriverProcessOptions $start): string
    {
        return $start->accountId
            ->map(fn (string $accountId): string => $this->logins->loginPathOf(
                $accountId,
                $this->providers->of($start->driver),
            ))
            ->filter($this->files->isFile(...))
            ->map(static fn (string $path): string => (string) hash_file('sha256', $path))
            ->getOrElse('');
    }

    /**
     * The digest of each file of the published instructions, by its path.
     *
     * @param  DriverProcessOptions  $start
     * @return array<string, string>
     */
    private function instructionsOf(DriverProcessOptions $start): array
    {
        $digests = [];

        foreach ($start->instructionsFolder->filter($this->files->isDirectory(...)) as $folder) {
            foreach ($this->files->allFiles($folder, hidden: true) as $file) {
                $digests[$file->getRelativePathname()] = (string) hash_file('sha256', $file->getPathname());
            }
        }

        ksort($digests);

        return $digests;
    }
}
