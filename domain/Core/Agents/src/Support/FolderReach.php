<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\ComparablePath;
use App\Engine\Projects\PrivatePathRule;
use App\Engine\Shell\Lines\Dto\CommandSegment;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\Enums\LineOutcome;
use App\Engine\Shell\Scripts\ScriptPath;
use Closure;

/**
 * The paths of a shell line that reach outside a local child agent's own folder, such as a search from the home folder.
 * It helps an agent that means well and stops no other: a path known only when the line runs is not seen.
 */
final readonly class FolderReach
{
    /**
     * The first folders of a path on the user's own machine, as they are compared; an argument that starts elsewhere,
     * such as a search pattern like /hooks/journal, is no path.
     */
    private const array COMPUTER_ROOTS = [
        'users',
        'home',
        'private',
        'tmp',
        'var',
        'etc',
        'opt',
        'volumes',
        'usr',
        'system',
        'library',
        'applications',
        'mnt',
        'srv',
        'root',
        'media',
        'data',
        'run',
        'proc',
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
     * The option of git that names the folder it runs in.
     */
    private const string GIT_FOLDER = '-C';

    /**
     * The command that gives names to another one.
     */
    private const string HANDS_ON = 'xargs';

    /**
     * @param  string  $folder  the child agent's own folder
     * @param  string  $currentFolder  the folder its shell stands in now, from which a path such as ../src is read
     * @param  list<string>  $driverCaches  home folders contributed by the installed drivers
     */
    public function __construct(
        public string $folder,
        public string $currentFolder,
        private array $driverCaches = [],
    ) {}

    /**
     * The reach of a child agent whose shell stands in the folder: the whole folder it works in, wherever that is.
     *
     * @param  string  $currentFolder
     * @param  list<string>  $driverCaches
     * @param  Option<string>  $workFolder  its copy of the project, or the folder its run started in
     * @return self
     */
    public static function from(string $currentFolder, array $driverCaches = [], Option $workFolder = new None()): self
    {
        $folder = $workFolder->getOrElse($currentFolder);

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
     * Of a command that runs in such a folder outside, each word is read as a path in it. A private path is
     * named whole.
     *
     * @param  ShellLine  $line
     * @param  Closure(string): bool  $isReadable  whether the child agent may read the full path outside
     * @param  Closure(string): bool  $isPrivate  whether a full path is private
     * @param  bool  $readsAll  whether the line only reads and the child agent may read everything that is not private
     * @return list<string>
     */
    public function outsideOf(ShellLine $line, Closure $isReadable, Closure $isPrivate, bool $readsAll = false): array
    {
        if ($line->outcome->is(LineOutcome::Unsupported)) {
            return $this->writtenOutside($line->source, $isReadable, $isPrivate);
        }

        $outside = [];

        foreach ($this->commandsOf($line) as [$words, $folder]) {
            $found = $this->outsideAmong($words, $folder, $isReadable, $readsAll, $isPrivate);
            $outside = [...$outside, ...$found];
        }

        // What stands after a group of commands opens before the group runs, in a folder the line stood in by then.
        $resolved = LineVariableResolver::resolve($line);
        $folders = LineFolderReader::read($resolved, $this->currentFolder);

        foreach (PathWordReader::targetsOf($resolved->compoundRedirects) as $target) {
            foreach (array_unique([$this->currentFolder, ...$folders]) as $folder) {
                $found = $this->outsideAmong([$target], $folder, $isReadable, $readsAll, $isPrivate);
                $outside = [...$outside, ...$found];
            }
        }

        return array_values(array_unique($outside));
    }

    /**
     * The folders whose whole contents a command of the line would go through, where that is not allowed.
     *
     * @param  ShellLine  $line
     * @param  Closure(string): bool  $isReadable
     * @param  bool  $readsAll
     * @return list<string>
     */
    public function walkedOutside(ShellLine $line, Closure $isReadable, bool $readsAll): array
    {
        if ($line->outcome->is(LineOutcome::Unsupported)) {
            return [];
        }

        $resolved = LineVariableResolver::resolve($line);

        $isHandedOn = array_any(
            $resolved->segments,
            static fn (CommandSegment $segment): bool => $segment->programName()->select(self::HANDS_ON)->isDefined(),
        );

        $walked = [];

        foreach ($this->commandsOf($line) as [$words, $folder, $segment]) {
            if (! FolderWalkReader::walks($segment, $isHandedOn)) {
                continue;
            }

            array_push($walked, ...$this->walkedBy($words, $folder, $isReadable, $readsAll));
        }

        return array_values(array_unique($walked));
    }

    /**
     * The path as it was named, when going through it is not allowed; empty when it is.
     *
     * @param  string  $name
     * @param  string  $path  the full path
     * @param  Closure(string): bool  $isReadable
     * @return list<string>
     */
    public function walkOf(string $name, string $path, Closure $isReadable): array
    {
        if (self::contains($this->folder, $path) || $this->isAllowed($path, $isReadable)) {
            return [];
        }

        return [$name];
    }

    /**
     * Whether the path holds no sign-ins and may be reached or read.
     *
     * @param  string  $path
     * @param  Closure(string): bool  $isReadable
     * @return bool
     */
    private function isAllowed(string $path, Closure $isReadable): bool
    {
        return ! PrivatePathRule::holdsSignIns($path) && ($this->mayReach($path) || $isReadable($path));
    }

    /**
     * Whether the folder a tool stands in is closed to the child agent, as any other path may be.
     *
     * @param  string  $folder
     * @param  Closure(string): bool  $isOpen
     * @return bool
     */
    public function isClosedFolder(string $folder, Closure $isOpen): bool
    {
        return $this->isClosed($this->wholeOf($folder), $isOpen);
    }

    /**
     * The full path of a file a tool names, one without it read from the folder the child agent stands in.
     */
    public function pathOf(string $file): string
    {
        $named = $this->isWhole($file) ? $file : "{$this->currentFolder}/{$file}";

        return $this->wholeOf($named);
    }

    /**
     * Whether the file is named by a whole path, from the root or from home.
     */
    private function isWhole(string $file): bool
    {
        return str_starts_with($file, '/') || $this->isFromHome($file);
    }

    /**
     * The files outside the folder, as they were named, without those the child agent may open there. A private one is
     * named whole too, and so is the folder the child agent stands in when that lies outside.
     *
     * @param  list<string>  $files
     * @param  Closure(string): bool  $isOpen  whether the child agent may open the full path outside
     * @param  Closure(string): bool  $isPrivate  whether a full path is private
     * @return list<string>
     */
    public function filesOutside(array $files, Closure $isOpen, Closure $isPrivate): array
    {
        $outside = [];

        foreach ([...$files, $this->currentFolder] as $file) {
            $path = $this->pathOf($file);

            if ($this->isClosed($path, $isOpen)) {
                array_push($outside, ...$this->namesOf($file, $path, $isPrivate));
            }
        }

        return array_values(array_unique($outside));
    }

    /**
     * The words of each command of the line with the folder it runs in; a git with -C runs what follows in that folder.
     *
     * @param  ShellLine  $line
     * @return list<array{list<string>, string, CommandSegment}>
     */
    private function commandsOf(ShellLine $line): array
    {
        $resolved = LineVariableResolver::resolve($line);
        $folders = LineFolderReader::read($resolved, $this->currentFolder);
        $commands = [];

        foreach ($resolved->segments as $index => $segment) {
            $words = PathWordReader::read($segment);
            $folder = $folders[$index];
            $place = array_search(self::GIT_FOLDER, $words, true);

            if ($segment->programName()->select('git')->isEmpty() || $place === false || ! isset($words[$place + 1])) {
                $commands[] = [$words, $folder, $segment];

                continue;
            }

            $inside = ScriptPath::from($words[$place + 1], new Some($folder));

            $commands[] = [array_slice($words, 0, $place + 2), $folder, $segment];
            $commands[] = [array_slice($words, $place + 2), $inside, $segment];
        }

        return $commands;
    }

    /**
     * The folders one command goes through where that is not allowed: each path it names, or else the one it runs in.
     *
     * @param  list<string>  $words
     * @param  string  $folder
     * @param  Closure(string): bool  $isReadable
     * @param  bool  $readsAll
     * @return list<string>
     */
    private function walkedBy(array $words, string $folder, Closure $isReadable, bool $readsAll): array
    {
        $runsOutside = $this->runsOutside($folder, $isReadable, $readsAll);
        $walked = [];
        $isNamed = false;

        foreach ($words as $word) {
            foreach ($this->pathIn($word, $folder, $runsOutside) as $path) {
                $isNamed = true;

                array_push($walked, ...$this->walkOf($word, $path, $isReadable));
            }
        }

        if ($isNamed) {
            return $walked;
        }

        return $this->walkOf($folder, $this->wholeOf($folder), $isReadable);
    }

    /**
     * Whether each word of a command in the folder is read as a path in it, as the folder lies outside.
     *
     * @param  string  $folder
     * @param  Closure(string): bool  $isReadable
     * @param  bool  $readsAll
     * @return bool
     */
    private function runsOutside(string $folder, Closure $isReadable, bool $readsAll): bool
    {
        $path = $this->wholeOf($folder);

        if (! self::contains($this->folder, $path) && PrivatePathRule::holdsSignIns($path)) {
            return true;
        }

        return ! $this->mayReach($path) && ($readsAll || $isReadable($path));
    }

    /**
     * Whether the full path is closed to the child agent: outside what it may reach, or a sign-in outside its folder.
     *
     * @param  string  $path
     * @param  Closure(string): bool  $isOpen
     * @return bool
     */
    private function isClosed(string $path, Closure $isOpen): bool
    {
        if (self::contains($this->folder, $path)) {
            return false;
        }

        return PrivatePathRule::isSignIn($path) || (! $this->mayReach($path) && ! $isOpen($path));
    }

    /**
     * The word that named a closed path, with the path itself when only that shows it is private.
     *
     * @param  string  $word
     * @param  string  $path
     * @param  Closure(string): bool  $isPrivate
     * @return list<string>
     */
    private function namesOf(string $word, string $path, Closure $isPrivate): array
    {
        if ($isPrivate($path) && ! $isPrivate($word)) {
            return [$word, $path];
        }

        return [$word];
    }

    /**
     * The paths in the user's home that stand in the text of a line the journal does not take apart, such as one with a
     * loop. A path elsewhere often belongs to a container or to the text of a script there.
     *
     * @param  string  $source
     * @param  Closure(string): bool  $isReadable
     * @param  Closure(string): bool  $isPrivate
     * @return list<string>
     */
    private function writtenOutside(string $source, Closure $isReadable, Closure $isPrivate): array
    {
        $home = preg_quote($this->home(), '#');
        $user = preg_quote($this->user(), '#');

        $start = "(?<![^\\s'\"=:;|&<>(])(?<path>(?:~(?:{$user})?|{$home})/[^\\s'\"`;|&<>()$:]+)";

        // Caseless with Unicode, so another spelling of the home folder is found too.
        preg_match_all("#{$start}(?=(?<rest>:[^\\s'\"`;|&<>()$]*)?)#iu", $source, $found, PREG_SET_ORDER);

        $outside = [];

        foreach (self::writtenPaths($found) as $word) {
            $path = $this->wholeOf($word);

            if ($this->isClosed($path, $isReadable)) {
                array_push($outside, ...$this->namesOf($word, $path, $isPrivate));
            }
        }

        return array_values(array_unique($outside));
    }

    /**
     * The paths found in the text, each ended by a colon; one that goes up behind a colon counts whole too.
     *
     * @param  list<array<string, string>>  $found
     * @return list<string>
     */
    private static function writtenPaths(array $found): array
    {
        $paths = [];

        foreach ($found as $match) {
            $paths[] = $match['path'];

            foreach (Option::fromArraysValue($match, 'rest') as $rest) {
                if (str_contains($rest, '/..')) {
                    $paths[] = $match['path'].$rest;
                }
            }
        }

        return $paths;
    }

    /**
     * The paths among the words of one command that lie outside the folder, as the line wrote them.
     *
     * @param  list<string>  $words
     * @param  string  $folder  the folder the command runs in
     * @param  Closure(string): bool  $isReadable
     * @param  bool  $readsAll
     * @param  Closure(string): bool  $isPrivate
     * @return list<string>
     */
    private function outsideAmong(
        array $words,
        string $folder,
        Closure $isReadable,
        bool $readsAll,
        Closure $isPrivate,
    ): array {
        $runsOutside = $this->runsOutside($folder, $isReadable, $readsAll);
        $outside = [];

        foreach ($words as $word) {
            foreach ($this->pathIn($word, $folder, $runsOutside) as $path) {
                if ($this->isClosed($path, $isReadable)) {
                    array_push($outside, ...$this->namesOf($word, $path, $isPrivate));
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

        // A brace can stand for a path from the home folder.
        $isBraced = str_contains($value, '{~/') || str_contains($value, ',~/');

        if ($isBraced || $this->isFromHome($value) || $this->isOnMachine($value)) {
            return new Some($this->wholeOf($value));
        }

        if ($runsOutside || self::goesUp($value)) {
            $path = "{$folder}/{$value}";

            return new Some($this->wholeOf($path));
        }

        return new None();
    }

    /**
     * Whether the path starts at the root of the machine, in one of the folders that stand there.
     */
    private function isOnMachine(string $path): bool
    {
        if (! str_starts_with($path, '/')) {
            return false;
        }

        $whole = self::normalized($path);
        $first = explode('/', $whole)[1];
        // Steps up that end at the root reach it too.
        $isRoot = $path === '/' || (Option::fromValue($first)->isEmpty() && str_contains($path, '..'));
        $isHome = self::contains(ComparablePath::of($this->home()), ComparablePath::of($whole));

        return $isRoot || in_array(ComparablePath::folded($first), self::COMPUTER_ROOTS, true) || $isHome;
    }

    /**
     * Whether the path starts at a home folder, as ~ and ~ada do.
     */
    private function isFromHome(string $path): bool
    {
        if (! str_starts_with($path, '~')) {
            return false;
        }

        $user = explode('/', substr($path, 1), 2)[0];
        $isName = preg_match('/^[\p{L}_]/u', $user) === 1;

        return $this->isOwnUser($user) || ($isName && str_contains($path, '/'));
    }

    /**
     * The name of the user of the home folder.
     */
    private function user(): string
    {
        return basename($this->home());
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
        if (! $this->isFromHome($path)) {
            return $this->withOwnHome($path);
        }

        [$user, $inside] = array_pad(explode('/', substr($path, 1), 2), 2, null);
        $home = $this->homeOf($this->isOwnUser($user), $user);

        return $this->withOwnHome("{$home}/{$inside}");
    }

    /**
     * Whether the name is that of the user of the home folder, which no name is too.
     *
     * @param  string  $user
     * @return bool
     */
    private function isOwnUser(string $user): bool
    {
        return Option::fromValue($user)->isEmpty() || $user === $this->user();
    }

    /**
     * The path with its steps up worked out and its home folder written as the machine does, as another spelling opens
     * the same files.
     */
    private function withOwnHome(string $path): string
    {
        $home = $this->home();
        $normal = self::normalized($path);
        $parts = explode('/', $normal);
        $count = count(explode('/', $home));

        if (ComparablePath::of(implode('/', array_slice($parts, 0, $count))) !== ComparablePath::of($home)) {
            return $normal;
        }

        return implode('/', [$home, ...array_slice($parts, $count)]);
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

    /**
     * The home folder of the user.
     */
    private function homeOf(bool $isOwn, string $user): string
    {
        if ($isOwn) {
            return $this->home();
        }

        return dirname($this->home())."/{$user}";
    }
}
