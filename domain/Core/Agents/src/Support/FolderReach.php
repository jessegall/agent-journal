<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use Closure;

/**
 * The paths of a shell line that reach outside a local child agent's own folder, such as a search from the home folder.
 * It helps an agent that means well and stops no other: a path known only when the line runs is not seen.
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
     * Folders outside its own that a child agent may always reach: temporary files, programs and devices.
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
     * Folders in the user's home a child agent's tools keep their caches, settings and temporary files in.
     */
    private const array HOME_CACHES = ['.cache', '.npm', '.composer', '.config', '.local/share/journal/tmp'];

    /**
     * @param  string  $folder  the child agent's own folder
     * @param  string  $currentFolder  the folder its shell stands in now, from which a path such as ../src is read
     * @param  list<string>  $driverCaches  home folders contributed by the installed drivers
     */
    public function __construct(
        public string $folder,
        private string $currentFolder,
        private array $driverCaches = [],
    ) {}

    /**
     * The reach of a child agent whose shell stands in the folder: the whole folder it works in, or only this one when
     * it lies outside that.
     *
     * @param  string  $currentFolder
     * @param  list<string>  $driverCaches
     * @param  Option<string>  $workFolder  its copy of the project, or the folder its run started in
     * @return self
     */
    public static function from(string $currentFolder, array $driverCaches = [], Option $workFolder = new None()): self
    {
        $folder = $workFolder
            ->filter(self::contains(?, $currentFolder))
            ->getOrElse($currentFolder);

        return new self($folder, $currentFolder, $driverCaches);
    }

    /**
     * Whether the path is the folder itself or is inside it.
     */
    public static function contains(string $folder, string $path): bool
    {
        $prefix = rtrim($folder, '/').'/';

        return str_starts_with("{$path}/", $prefix);
    }

    /**
     * The paths of the line outside the folder, as the line wrote them, without those the child agent may read there.
     * Of a command that runs in such a folder outside, each word is read as a path in it.
     *
     * @param  ShellLine  $line
     * @param  Closure(string): bool  $isReadable  whether the child agent may read the full path outside
     * @return list<string>
     */
    public function outsideOf(ShellLine $line, Closure $isReadable): array
    {
        if ($line->outcome->is(LineOutcome::Unsupported)) {
            return $this->writtenOutside($line->source, $isReadable);
        }

        $outside = [];
        $resolved = LineVariableResolver::resolve($line);
        $folders = LineFolderReader::read($resolved, $this->currentFolder);

        foreach ($resolved->segments as $index => $segment) {
            $words = PathWordReader::read($segment);
            $outside = [...$outside, ...$this->outsideAmong($words, $folders[$index], $isReadable)];
        }

        // What stands after a group of commands opens before the group runs, in a folder the line stood in by then.
        foreach (PathWordReader::targetsOf($resolved->compoundRedirects) as $target) {
            foreach (array_unique([$this->currentFolder, ...$folders]) as $folder) {
                $outside = [...$outside, ...$this->outsideAmong([$target], $folder, $isReadable)];
            }
        }

        return array_values(array_unique($outside));
    }

    /**
     * The files outside the folder, as they were named, without those the child agent may open there. One without a
     * full path is read from the folder the child agent stands in.
     *
     * @param  list<string>  $files
     * @param  Closure(string): bool  $isOpen  whether the child agent may open the full path outside
     * @return list<string>
     */
    public function filesOutside(array $files, Closure $isOpen): array
    {
        return array_values(array_filter($files, function (string $file) use ($isOpen): bool {
            $isWhole = str_starts_with($file, '/') || self::isFromHome($file);
            $named = $isWhole ? $file : "{$this->currentFolder}/{$file}";
            $path = $this->wholeOf($named);

            return ! $this->mayReach($path) && ! $isOpen($path);
        }));
    }

    /**
     * The paths in the user's home that stand in the text of a line the journal does not take apart, such as one with a
     * loop. A path elsewhere often belongs to a container or to the text of a script there.
     *
     * @param  string  $source
     * @param  Closure(string): bool  $isReadable
     * @return list<string>
     */
    private function writtenOutside(string $source, Closure $isReadable): array
    {
        $home = preg_quote($this->home(), '#');

        preg_match_all("#(?<![^\\s'\"=:;|&<>(])(?:~|{$home})/[^\\s'\"`;|&<>()$]+#", $source, $found);

        return array_values(array_unique(array_filter(
            $found[0],
            fn (string $path): bool => ! $this->mayReach($this->wholeOf($path)) && ! $isReadable($this->wholeOf($path)),
        )));
    }

    /**
     * The paths among the words of one command that lie outside the folder, as the line wrote them.
     *
     * @param  list<string>  $words
     * @param  string  $folder  the folder the command runs in
     * @param  Closure(string): bool  $isReadable
     * @return list<string>
     */
    private function outsideAmong(array $words, string $folder, Closure $isReadable): array
    {
        $wholeFolder = $this->wholeOf($folder);
        $runsOutside = ! $this->mayReach($wholeFolder) && $isReadable($wholeFolder);
        $outside = [];

        foreach ($words as $word) {
            foreach ($this->pathIn($word, $folder, $runsOutside) as $path) {
                if (! $this->mayReach($path) && ! $isReadable($path)) {
                    $outside[] = $word;
                }
            }
        }

        return $outside;
    }

    /**
     * The full path a word names, the value of an option such as --cwd=/x included; none for a word that is no path.
     *
     * @param  string  $word
     * @param  string  $folder  the folder the command runs in
     * @param  bool  $runsOutside  whether that is a folder outside, where any word may name a file
     * @return Option<string>
     */
    private function pathIn(string $word, string $folder, bool $runsOutside): Option
    {
        $value = $word;

        if (str_starts_with($word, '-') && str_contains($word, '=')) {
            $value = substr($word, strpos($word, '=') + 1);
        }

        if (self::isFromHome($value)) {
            return new Some($this->wholeOf($value));
        }

        $isComputerPath = str_starts_with($value, '/')
            && ($value === '/' || in_array(explode('/', ltrim($value, '/'))[0], self::COMPUTER_ROOTS, true));

        if ($isComputerPath) {
            return new Some($this->wholeOf($value));
        }

        if ($runsOutside || self::goesUp($value)) {
            $path = "{$folder}/{$value}";

            return new Some($this->wholeOf($path));
        }

        return new None();
    }

    /**
     * Whether the path starts at the home folder, as ~ does.
     */
    private static function isFromHome(string $path): bool
    {
        return $path === '~' || str_starts_with($path, '~/');
    }

    /**
     * Whether the path goes up a folder.
     */
    private static function goesUp(string $path): bool
    {
        return $path === '..' || str_starts_with($path, '../') || str_contains($path, '/../');
    }

    /**
     * The path with its home folder and its steps up worked out.
     */
    public function wholeOf(string $path): string
    {
        if (self::isFromHome($path)) {
            return self::normalized($this->home().substr($path, 1));
        }

        return self::normalized($path);
    }

    /**
     * Whether the child agent may reach the path: in its own folder, a shared folder or one of its tools' caches.
     */
    private function mayReach(string $path): bool
    {
        return array_any([$this->folder, ...$this->openFolders()], self::contains(?, $path));
    }

    /**
     * The folders outside its own that the child agent may use as well: those everybody shares and the caches of its tools.
     *
     * @return list<string>
     */
    public function openFolders(): array
    {
        $home = $this->home();

        $caches = array_map(
            static fn (string $cache): string => "{$home}/{$cache}",
            [...self::HOME_CACHES, ...$this->driverCaches],
        );

        return [...self::SHARED_FOLDERS, ...$caches];
    }

    /**
     * The home folder of the user the folder belongs to, such as /Users/ada.
     */
    public function home(): string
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
