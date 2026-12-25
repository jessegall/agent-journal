<?php

declare(strict_types=1);

namespace Domain\Terminals\Files;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * The files the journal command runs on a machine: the terminal launcher with the drivers' hook relay and readers.
 */
final readonly class TerminalBundle
{
    /**
     * The folders whose files the client holds under the same path: the menus every terminal draws, the sending of a
     * project's files and the journal command.
     */
    private const array CLIENT_FOLDERS = [
        'resources/terminal',
        'domain/Projects/resources/terminal',
        'domain/Terminals/resources/terminal',
    ];

    /**
     * The files of the journal every driver uses in a terminal, by their path in the bundle.
     */
    private const array SHARED_FILES = [
        'journal-hook.sh' => 'app/Drivers/resources/journal-hook.sh',
        'bin/journal-command-executor' => 'app/Drivers/resources/journal-command-executor.sh',
        'bin/journal-line-reporter' => 'app/Drivers/resources/journal-line-reporter.sh',
        'host/file-list.sh' => 'domain/Projects/resources/file-list/list.sh',
        'lib/agent-guides.sh' => 'domain/Projects/resources/checkout/lib/agent-guides.sh',
        'lib/copy-state.sh' => 'domain/Projects/resources/checkout/lib/copy-state.sh',
        'lib/private-paths.sh' => 'domain/Projects/resources/file-transfer/private-paths.sh',
    ];

    public function __construct(private Filesystem $files, private AccountProviderRegistry $providers) {}

    /**
     * The list a machine installs the files by from a release of the journal's repository: every file of the bundle with
     * its place in the repository.
     */
    public function releaseList(): string
    {
        $sources = $this->sources();
        $names = array_keys($sources);
        $lines = array_map(self::releaseLineOf(...), $names, $sources);

        return implode("\n", $lines)."\n";
    }

    /**
     * The digest of what every file of the bundle holds, in the order of their names, as a terminal makes it of the files
     * it runs.
     */
    public function digest(): string
    {
        $digest = hash_init('sha256');

        foreach ($this->sources() as $path) {
            hash_update_file($digest, $path);
        }

        return hash_final($digest);
    }

    /**
     * What every file of the bundle holds, by its path in the bundle.
     *
     * @return array<string, string>
     */
    public function contents(): array
    {
        return array_map($this->files->get(...), $this->sources());
    }

    /**
     * Every file of the bundle: its path in the bundle and its path on disk.
     *
     * @return array<string, string>
     */
    private function sources(): array
    {
        $sources = [];

        foreach (self::CLIENT_FOLDERS as $folder) {
            $sources = [...$sources, ...$this->pathsIn(base_path($folder))];
        }

        foreach (self::SHARED_FILES as $name => $path) {
            $sources[$name] = base_path($path);
        }

        foreach ($this->providers->all() as $provider) {
            $sources = [...$sources, ...$this->pathsOf($provider)];
        }

        ksort($sources, SORT_STRING);

        return $sources;
    }

    /**
     * The files a driver brings to a terminal, its own and those it shares with its image: their path in the bundle and
     * on disk.
     *
     * @param  AccountProvider  $provider
     * @return array<string, string>
     */
    private function pathsOf(AccountProvider $provider): array
    {
        $paths = $this->pathsIn($provider->terminalFolder());

        foreach ($provider->sharedTerminalFiles() as $name => $file) {
            $paths[$name] = "{$provider->resourceFolder()}/{$file}";
        }

        return $paths;
    }

    /**
     * Every file under the folder: its path in the folder and its path on disk.
     *
     * @param  string  $folder
     * @return array<string, string>
     */
    private function pathsIn(string $folder): array
    {
        $paths = [];

        foreach ($this->files->allFiles($folder) as $file) {
            $paths[$file->getRelativePathname()] = $file->getPathname();
        }

        return $paths;
    }

    /**
     * One file of the release list: its path in the bundle and its path in the repository, apart by a tab.
     */
    private static function releaseLineOf(string $name, string $path): string
    {
        $repositoryPath = Str::after($path, base_path().'/');

        return "{$name}\t{$repositoryPath}";
    }
}
