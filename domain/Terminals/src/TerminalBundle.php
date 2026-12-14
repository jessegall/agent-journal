<?php

declare(strict_types=1);

namespace Domain\Terminals;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Domain\Terminals\Dtos\TerminalProgram;
use Domain\Terminals\Exceptions\TerminalBundleUnreadable;
use Illuminate\Filesystem\Filesystem;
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
        'host/project-push.sh' => 'resources/host-scripts/project-push.sh',
        'host/workspace-clone.sh' => 'resources/host-scripts/workspace-clone.sh',
        'host/workspace-worktree.sh' => 'resources/host-scripts/workspace-worktree.sh',
    ];

    private const string PROGRAMS_NAME = 'drivers.json';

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
     * Every file of the bundle: its path in the bundle and its text.
     *
     * @return array<string, string>
     */
    private function contents(): array
    {
        $contents = $this->filesIn(base_path(self::LAUNCHER_FOLDER));

        foreach (self::SHARED_FILES as $name => $path) {
            $contents[$name] = $this->files->get(base_path($path));
        }

        foreach ($this->providers->all() as $provider) {
            $contents = [
                ...$contents,
                ...$this->filesOf($provider),
            ];
        }

        $contents[self::PROGRAMS_NAME] = $this->programs();

        ksort($contents);

        return $contents;
    }

    /**
     * The files a program brings to a terminal: its own, and those it shares with its image.
     *
     * @param  AccountProvider  $provider
     * @return array<string, string>
     */
    private function filesOf(AccountProvider $provider): array
    {
        $contents = $this->filesIn($provider->terminalFolder());

        foreach ($provider->sharedTerminalFiles() as $name => $file) {
            $contents[$name] = $this->files->get("{$provider->resourceFolder()}/{$file}");
        }

        return $contents;
    }

    /**
     * Every file under the folder: its path in the folder and its text.
     *
     * @param  string  $folder
     * @return array<string, string>
     */
    private function filesIn(string $folder): array
    {
        $contents = [];

        foreach ($this->files->allFiles($folder) as $file) {
            $contents[$file->getRelativePathname()] = $this->files->get($file->getPathname());
        }

        return $contents;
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
     * One file's name with the digest of its text.
     */
    private static function lineOf(string $name, string $text): string
    {
        return $name.' '.hash('sha256', $text);
    }
}
