<?php

declare(strict_types=1);

namespace Domain\Terminals;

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
     * The drivers' files the launcher uses, by their path in the bundle.
     */
    private const array ADDED_FILES = [
        'journal-hook.sh' => 'app/Drivers/resources/journal-hook.sh',
        'bin/journal-segment' => 'app/Drivers/resources/journal-segment.sh',
        'codex-hooks.json' => 'app/Drivers/Codex/resources/hooks.json',
        'claude-context-usage.jq' => 'app/Drivers/Claude/resources/context-usage.jq',
        'codex-context-usage.jq' => 'app/Drivers/Codex/resources/context-usage.jq',
        'host/project-push.sh' => 'resources/host-scripts/project-push.sh',
        'host/workspace-clone.sh' => 'resources/host-scripts/workspace-clone.sh',
        'host/workspace-worktree.sh' => 'resources/host-scripts/workspace-worktree.sh',
    ];

    /**
     * Each terminal program's own declaration of its command, label, models and efforts, in menu order.
     */
    private const array PROGRAM_FILES = [
        'app/Drivers/Claude/resources/terminal.json',
        'app/Drivers/Codex/resources/terminal.json',
    ];

    private const string PROGRAMS_NAME = 'drivers.json';

    public function __construct(private Filesystem $files) {}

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

    // ----------[ Internals ]----------

    /**
     * Every file of the bundle: its path in the bundle and its text.
     *
     * @return array<string, string>
     */
    private function contents(): array
    {
        $contents = [];

        foreach ($this->files->allFiles(base_path(self::LAUNCHER_FOLDER)) as $file) {
            $contents[$file->getRelativePathname()] = $this->files->get($file->getPathname());
        }

        foreach (self::ADDED_FILES as $name => $path) {
            $contents[$name] = $this->files->get(base_path($path));
        }

        $contents[self::PROGRAMS_NAME] = $this->programs();
        ksort($contents);

        return $contents;
    }

    /**
     * The list of terminal programs the launcher offers, as JSON.
     */
    private function programs(): string
    {
        $programs = array_map($this->programOf(...), self::PROGRAM_FILES);

        return json_encode($programs, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * One program's declaration, read from its driver's file.
     *
     * @return array<string, mixed>
     */
    private function programOf(string $path): array
    {
        return $this->files->json(base_path($path));
    }

    /**
     * Writes the archive beside its place and moves it in, so a half-written archive is never served.
     *
     * @param  array<string, string>  $contents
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
