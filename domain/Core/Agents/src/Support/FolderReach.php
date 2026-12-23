<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Dto\Argument;
use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\Redirect;
use App\Engine\Shell\Parsing\Dto\ShellLine;

/**
 * The paths of a shell line that reach outside a local subagent's own folder, such as a search from the home folder.
 */
final readonly class FolderReach
{
    /**
     * The first folders of a path on the user's own machine; an argument that starts elsewhere, such as a search
     * pattern like /hooks/journal, is no path.
     */
    private const array COMPUTER_ROOTS = [
        'Users',
        'home',
        'private',
        'tmp',
        'var',
        'etc',
        'opt',
        'Volumes',
        'usr',
        'System',
        'Library',
        'Applications',
    ];

    /**
     * Folders outside its own that a subagent may always reach: temporary files, programs and devices.
     */
    private const array SHARED_FOLDERS = [
        '/tmp',
        '/private/tmp',
        '/var/folders',
        '/private/var/folders',
        '/usr',
        '/bin',
        '/opt/homebrew',
        '/dev',
    ];

    /**
     * Folders in the user's home a subagent's tools keep their caches and settings in.
     */
    private const array HOME_CACHES = ['.cache', '.npm', '.composer', '.config'];

    /**
     * The folder in the user's home that holds the copies of a project, each at <branch>/<project>.
     */
    private const string COPIES_FOLDER = '/.local/share/journal/worktrees/';

    /**
     * @param  string  $folder  the subagent's own folder
     * @param  string  $currentFolder  the folder its shell stands in now, from which a path such as ../src is read
     * @param  list<string>  $driverCaches  home folders contributed by the installed drivers
     */
    public function __construct(
        public string $folder,
        private string $currentFolder,
        private array $driverCaches = [],
    ) {}

    /**
     * The reach of a subagent whose shell stands in the folder: its copy of the project, or else the folder its run
     * started in. A subagent that went into a folder of its own keeps the whole.
     *
     * @param  string  $currentFolder
     * @param  Option<string>  $startFolder
     * @param  list<string>  $driverCaches
     * @return self
     */
    public static function from(string $currentFolder, Option $startFolder, array $driverCaches = []): self
    {
        $isAbove = static fn (string $folder): bool => str_starts_with("{$currentFolder}/", rtrim($folder, '/').'/');

        $own = self::copyAround($currentFolder)->orElse($startFolder->filter($isAbove))->getOrElse($currentFolder);

        return new self($own, $currentFolder, $driverCaches);
    }

    /**
     * The copy of a project the folder is in; none outside the copies.
     *
     * @param  string  $folder
     * @return Option<string>
     */
    private static function copyAround(string $folder): Option
    {
        if (! str_contains($folder, self::COPIES_FOLDER)) {
            return Option::fromValue(null);
        }

        [$home, $rest] = explode(self::COPIES_FOLDER, $folder, 2);
        $parts = array_slice(explode('/', $rest), 0, 2);

        return Option::fromValue(count($parts) === 2 ? $home.self::COPIES_FOLDER.implode('/', $parts) : null);
    }

    /**
     * The paths of the line outside the folder, as the line wrote them.
     *
     * @param  ShellLine  $line
     * @return list<string>
     */
    public function outsideOf(ShellLine $line): array
    {
        $outside = [];

        foreach ($line->segments as $segment) {
            foreach (self::wordsOf($segment) as $word) {
                foreach ($this->pathIn($word) as $path) {
                    if (! $this->mayReach($path)) {
                        $outside[] = $word;
                    }
                }
            }
        }

        return array_values(array_unique($outside));
    }

    /**
     * The literal words of the segment's arguments and redirect targets.
     *
     * @param  CommandSegment  $segment
     * @return list<string>
     */
    private static function wordsOf(CommandSegment $segment): array
    {
        $targets = array_map(static fn (Redirect $redirect): Argument => $redirect->target, $segment->redirects);

        $literals = array_map(
            static fn (Argument $argument): Option => $argument->literal(),
            [...$segment->arguments, ...$targets],
        );

        return array_values(array_map(
            static fn (Option $literal): string => $literal->get(),
            array_filter($literals, static fn (Option $literal): bool => $literal->isDefined()),
        ));
    }

    /**
     * The full path a word names, the value of an option such as --cwd=/x included; none for a word that is no path.
     *
     * @param  string  $word
     * @return Option<string>
     */
    private function pathIn(string $word): Option
    {
        $value = str_starts_with($word, '-') && str_contains($word, '=') ? substr($word, strpos($word, '=') + 1) : $word;

        if ($value === '~' || str_starts_with($value, '~/')) {
            return Option::fromValue(self::normalized($this->home().substr($value, 1)));
        }

        $isComputerPath = str_starts_with($value, '/')
            && ($value === '/' || in_array(explode('/', ltrim($value, '/'))[0], self::COMPUTER_ROOTS, true));

        if ($isComputerPath) {
            return Option::fromValue(self::normalized($value));
        }

        if ($value === '..' || str_starts_with($value, '../') || str_contains($value, '/../')) {
            return Option::fromValue(self::normalized("{$this->currentFolder}/{$value}"));
        }

        return Option::fromValue(null);
    }

    /**
     * Whether the subagent may reach the path: in its own folder, a shared folder or one of its tools' caches.
     */
    private function mayReach(string $path): bool
    {
        $folders = [...self::HOME_CACHES, ...$this->driverCaches];
        $caches = array_map(fn (string $cache): string => "{$this->home()}/{$cache}", $folders);

        foreach ([rtrim($this->folder, '/'), ...self::SHARED_FOLDERS, ...$caches] as $allowed) {
            if ($path === $allowed || str_starts_with($path, "{$allowed}/")) {
                return true;
            }
        }

        return false;
    }

    /**
     * The home folder of the user the folder belongs to, such as /Users/ada.
     */
    private function home(): string
    {
        $parts = explode('/', trim($this->folder, '/'));

        return '/'.implode('/', array_slice($parts, 0, 2));
    }

    /**
     * The path with each step to the same folder or to the one above it worked out.
     */
    private static function normalized(string $path): string
    {
        $kept = [];

        foreach (explode('/', $path) as $part) {
            if (Option::fromValue($part)->isEmpty() || $part === '.') {
                continue;
            }

            if ($part === '..') {
                array_pop($kept);

                continue;
            }

            $kept[] = $part;
        }

        return '/'.implode('/', $kept);
    }
}
