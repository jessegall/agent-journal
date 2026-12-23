<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  list<string>  $driverCaches
     * @param  Option<string>  $startFolder
     * @return self
     */
    public static function from(string $currentFolder, array $driverCaches = [], Option $startFolder = new None()): self
    {
        $start = $startFolder->filter(self::contains(?, $currentFolder));
        $own = self::copyAround($currentFolder)->orElse($start)->getOrElse($currentFolder);

        return new self($own, $currentFolder, $driverCaches);
    }

    /**
     * Whether the path is the folder itself or is inside it.
     */
    private static function contains(string $folder, string $path): bool
    {
        $prefix = rtrim($folder, '/').'/';

        return str_starts_with("{$path}/", $prefix);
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
            return new None();
        }

        [$home, $rest] = explode(self::COPIES_FOLDER, $folder, 2);
        $folders = explode('/', $rest);
        $parts = array_slice($folders, 0, 2);

        if (count($parts) !== 2) {
            return new None();
        }

        $copy = $home.self::COPIES_FOLDER.implode('/', $parts);

        return new Some($copy);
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

        $defined = array_filter($literals, static fn (Option $literal): bool => $literal->isDefined());
        $words = array_map(static fn (Option $literal): string => $literal->get(), $defined);

        return array_values($words);
    }

    /**
     * The full path a word names, the value of an option such as --cwd=/x included; none for a word that is no path.
     *
     * @param  string  $word
     * @return Option<string>
     */
    private function pathIn(string $word): Option
    {
        $value = $word;

        if (str_starts_with($word, '-') && str_contains($word, '=')) {
            $value = substr($word, strpos($word, '=') + 1);
        }

        if ($value === '~' || str_starts_with($value, '~/')) {
            $path = $this->home().substr($value, 1);

            return new Some(self::normalized($path));
        }

        $isComputerPath = str_starts_with($value, '/')
            && ($value === '/' || in_array(explode('/', ltrim($value, '/'))[0], self::COMPUTER_ROOTS, true));

        if ($isComputerPath) {
            return new Some(self::normalized($value));
        }

        if ($value === '..' || str_starts_with($value, '../') || str_contains($value, '/../')) {
            $path = "{$this->currentFolder}/{$value}";

            return new Some(self::normalized($path));
        }

        return new None();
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
