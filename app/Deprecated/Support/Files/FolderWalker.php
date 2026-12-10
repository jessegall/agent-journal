<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FilePathInvalid;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Dtos\FileStat;
use App\Deprecated\Support\Files\Dtos\FolderEntry;
use App\Deprecated\Support\Files\Dtos\FolderEntryList;
use App\Deprecated\Support\Files\Dtos\WalkStep;
use App\Deprecated\Support\Files\Enums\EntryType;
use App\Deprecated\Support\Files\Exceptions\FileUnreadable;
use App\Deprecated\Support\Files\Exceptions\FolderLoop;
use App\Deprecated\Support\Files\RootFolderPathReader;
use App\Deprecated\Support\Files\ClosedFolderList;
use App\Deprecated\Support\Files\PathConfinement;

/**
 * Lists a folder no deeper than asked and expands a pattern one level per '*': links are listed and never entered,
 * closed folders are left out, and a folder entered twice is refused.
 *
 * @deprecated
 */
final readonly class FolderWalker
{
    public function __construct(
        private RootFolderPathReader $roots,
        private ClosedFolderList $closed,
        private PathConfinement $confinement,
    ) {}

    /**
     * The entries of a folder, down to the depth asked, whose names match the pattern within one name.
     */
    public function walk(FilePath $folder, Depth $depth, string $pattern): FolderEntryList
    {
        $closed = $this->closed->closedIn($folder->rootFolder);
        $waiting = [new WalkStep($folder, $this->confinement->resolvedFolder($folder), $depth->levels)];
        $entries = $this->walkEntries($waiting, $closed, $pattern);

        return FolderEntryList::sorted($entries);
    }

    /**
     * The entries a pattern names, each '*' matching within one name as glob does, so a pattern's depth is its
     * number of names; '**' is refused.
     */
    public function expand(FilePath $pattern): FolderEntryList
    {
        $names = $this->names($pattern);

        if ($this->hasRecursivePattern($names)) {
            throw FilePathInvalid::recursivePattern($pattern->relative);
        }

        $closed = $this->closed->closedIn($pattern->rootFolder);
        $rootFolder = FilePath::in($pattern->rootFolder, '');
        $found = [new WalkStep($rootFolder, $this->roots->root($pattern->rootFolder), count($names))];

        $found = $this->expandSteps($found, $names, $closed);

        return FolderEntryList::sorted(
            array_map(fn (WalkStep $step) => $this->entry($step->path, $step->realPath), $found),
        );
    }

    /**
     * The folders entered so far with this step's folder added, refused when its device and inode were entered
     * already.
     *
     * @param  array<string, true>  $entered
     * @return array<string, true>
     */
    private function entering(WalkStep $step, array $entered): array
    {
        $stat = @stat($step->realPath);

        if ($stat === false) {
            throw FileUnreadable::at($step->path->label());
        }

        $identity = "{$stat['dev']}:{$stat['ino']}";

        if (isset($entered[$identity])) {
            throw FolderLoop::at($step->path->label());
        }

        return [
            ...$entered,
            $identity => true,
        ];
    }

    /**
     * The names in a folder, without '.' and '..', sorted.
     *
     * @return list<string>
     */
    private function namesIn(FilePath $folder, string $realPath): array
    {
        $names = @scandir($realPath);

        if ($names === false) {
            throw FileUnreadable::at($folder->label());
        }

        return array_values(array_diff($names, ['.', '..']));
    }

    /**
     * @return list<string>
     */
    private function namesMatching(WalkStep $step, string $segment): array
    {
        if ($this->hasLiteralSegment($segment)) {
            $path = "{$step->realPath}/{$segment}";

            if ($this->hasFileOrLink($path)) {
                return [$segment];
            }

            return [];
        }

        $namesIn = $this->namesIn($step->path, $step->realPath);

        $names = array_filter(
            $namesIn,
            fn (string $name) => fnmatch($segment, $name, FNM_PERIOD),
        );

        return array_values($names);
    }

    private function entry(FilePath $path, string $realPath): FolderEntry
    {
        $type = EntryType::at($realPath);

        $digest = $this->digest($type, $path, $realPath);

        return new FolderEntry($path, $type, $digest);
    }

    /**
     * @return list<string>
     */
    private function names(FilePath $pattern): array
    {
        if (! $this->hasRelativePath($pattern)) {
            return [];
        }

        return explode('/', $pattern->relative);
    }

    private function digest(EntryType $type, FilePath $path, string $realPath): FileStat
    {
        if ($type === EntryType::Link) {
            return FileStat::ofLink($path, $realPath);
        }

        return FileStat::of($path, $realPath);
    }

    /**
     * @param  list<WalkStep>  $found
     * @param  list<string>  $names
     * @param  list<string>  $closed
     * @return list<WalkStep>
     */
    private function expandSteps(array $found, array $names, array $closed): array
    {
        foreach ($names as $segment) {
            $next = [];

            foreach ($found as $step) {
                if (! $this->isWalkableFolder($step)) {
                    continue;
                }

                foreach ($this->namesMatching($step, $segment) as $name) {
                    $path = $step->path->child($name);

                    if (! $this->isClosedPath($path, $closed)) {
                        $next[] = new WalkStep($path, "{$step->realPath}/{$name}", $step->levels - 1);
                    }
                }
            }

            $found = $next;
        }

        return $found;
    }

    /**
     * @param  list<WalkStep>  $waiting
     * @param  list<string>  $closed
     * @return list<FolderEntry>
     */
    private function walkEntries(array $waiting, array $closed, string $pattern): array
    {
        $entered = [];
        $entries = [];

        while ($waiting !== []) {
            $step = array_shift($waiting);
            $entered = $this->entering($step, $entered);

            foreach ($this->namesIn($step->path, $step->realPath) as $name) {
                $entry = $this->entry($step->path->child($name), "{$step->realPath}/{$name}");

                if ($this->isClosedPath($entry->path, $closed)) {
                    continue;
                }

                if ($this->matchesPattern($name, $pattern)) {
                    $entries[] = $entry;
                }

                if ($this->canDescend($entry, $step)) {
                    $waiting[] = new WalkStep($entry->path, "{$step->realPath}/{$name}", $step->levels - 1);
                }
            }
        }

        return $entries;
    }

    private function hasFileOrLink(string $path): bool
    {
        return file_exists($path) || is_link($path);
    }

    private function isWalkableFolder(WalkStep $step): bool
    {
        return ! is_link($step->realPath) && is_dir($step->realPath);
    }

    /** @param list<string> $closed */
    private function isClosedPath(FilePath $path, array $closed): bool
    {
        return in_array($path->relative, $closed, true);
    }

    private function matchesPattern(string $name, string $pattern): bool
    {
        return fnmatch($pattern, $name);
    }

    private function canDescend(FolderEntry $entry, WalkStep $step): bool
    {
        return $entry->isFolder() && $step->levels > 1;
    }

    private function hasRelativePath(FilePath $pattern): bool
    {
        return $pattern->relative !== '';
    }

    /** @param  array<array-key, mixed>  $names */
    private function hasRecursivePattern(array $names): bool
    {
        return in_array('**', $names, true);
    }

    private function hasLiteralSegment(string $segment): bool
    {
        return strpbrk($segment, '*?[') === false;
    }
}
