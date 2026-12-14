<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Domain\Terminals\Dtos\TerminalProgram;
use Domain\Terminals\Exceptions\TerminalBundleUnreadable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PharData;

/**
 * The archive the journal command downloads and runs: the terminal launcher with the drivers' hook relay and readers,
 * built once for each set of files it holds.
 */
final readonly class TerminalBundle
{
    private const string LAUNCHER_FOLDER = 'resources/terminal';

    /**
     * The files of the journal every program uses in a terminal, by their path in the bundle.
     */
    private const array SHARED_FILES = [
        'journal-hook.sh' => 'app/Drivers/resources/journal-hook.sh',
        'bin/journal-segment' => 'app/Drivers/resources/journal-segment.sh',
        'host/file-list.sh' => 'domain/Projects/resources/file-list/list.sh',
    ];

    private const string PROGRAMS_NAME = 'drivers.json';

    private const string RELEASE_LIST_PATH = 'installer/client-files.txt';

    private const string RELEASE_PROGRAMS_PATH = 'installer/client-drivers.json';

    public function __construct(private Filesystem $files, private AccountProviderRegistry $providers) {}

    /**
     * The SHA-256 digest of the archive's bytes, which the journal command checks its download against.
     */
    public function digest(): string
    {
        $archive = $this->archivePath();
        $digest = $this->files->hash($archive, 'sha256');

        if ($digest === false) {
            throw TerminalBundleUnreadable::at($archive);
        }

        return $digest;
    }

    /**
     * The path of the archive, built when its files changed since it was last built.
     */
    public function archivePath(): string
    {
        $contents = $this->contents();
        $path = storage_path('app/terminal-bundles/'.self::fingerprintOf($contents).'.tar');

        if (! $this->files->exists($path)) {
            $this->build($contents, $path);
        }

        return $path;
    }

    /**
     * The files a machine installs from a release of the journal's repository, by their path in the repository: the list
     * of every file of the bundle with its place in the repository, and the list of programs.
     *
     * @return array<string, string>
     */
    public function releaseFiles(): array
    {
        $sources = $this->sources();
        $names = array_keys($sources);
        $lines = array_map(self::releaseLineOf(...), $names, $sources);

        return [
            self::RELEASE_LIST_PATH => implode("\n", $lines)."\n",
            self::RELEASE_PROGRAMS_PATH => $this->programs()."\n",
        ];
    }

    /**
     * Every file of the bundle: its path in the bundle and its text.
     *
     * @return array<string, string>
     */
    private function contents(): array
    {
        $contents = array_map($this->files->get(...), $this->sources());

        $contents[self::PROGRAMS_NAME] = $this->programs();

        ksort($contents);

        return $contents;
    }

    /**
     * Every file of the bundle but the list of programs: its path in the bundle and its path on disk.
     *
     * @return array<string, string>
     */
    private function sources(): array
    {
        $sources = $this->pathsIn(base_path(self::LAUNCHER_FOLDER));

        foreach (self::SHARED_FILES as $name => $path) {
            $sources[$name] = base_path($path);
        }

        foreach ($this->providers->all() as $provider) {
            $sources = [
                ...$sources,
                ...$this->pathsOf($provider),
            ];
        }

        ksort($sources);

        return $sources;
    }

    /**
     * The files a program brings to a terminal, its own and those it shares with its image: their path in the bundle and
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
     * The list of terminal programs the launcher offers, as JSON.
     */
    private function programs(): string
    {
        $programs = TerminalProgram::collect($this->providers->all());

        return json_encode($programs, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Writes the archive beside its place and moves it in, so a half-written archive is never served.
     *
     * @param  array<string, string>  $contents
     * @param  string  $path
     */
    private function build(array $contents, string $path): void
    {
        $this->files->ensureDirectoryExists(dirname($path));

        $staged = $path.'.'.getmypid().'.tar';
        $archive = new PharData($staged);

        foreach ($contents as $name => $text) {
            $archive->addFromString($name, $text);
        }

        $this->files->move($staged, $path);
    }

    /**
     * A digest of the files' names and texts, the same for the same files.
     *
     * @param  array<string, string>  $contents
     * @return string
     */
    private static function fingerprintOf(array $contents): string
    {
        $lines = array_map(self::lineOf(...), array_keys($contents), $contents);

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * One file of the release list: its path in the bundle and its path in the repository, apart by a tab.
     */
    private static function releaseLineOf(string $name, string $path): string
    {
        $repositoryPath = Str::after($path, base_path().'/');

        return "{$name}\t{$repositoryPath}";
    }

    /**
     * One file's name with the digest of its text.
     */
    private static function lineOf(string $name, string $text): string
    {
        return $name.' '.hash('sha256', $text);
    }
}
