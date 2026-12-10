<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files;

use App\Deprecated\Skills\Exceptions\FolderMissing;
use App\Deprecated\Skills\Navigation\Exceptions\LinkLeavesRootFolder;
use App\Deprecated\Skills\Navigation\Exceptions\LinkLoop;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Exceptions\FileMissing;
use App\Deprecated\Support\Files\Exceptions\FileUnreadable;
use SensitiveParameter;
use App\Deprecated\Support\Files\RootFolderPathReader;
use App\Deprecated\Support\Files\ClosedFolderList;

/**
 * The real path of a file path, kept inside its root folder: no closed folder, no link out of the root folder, no link loop, and
 * an opened file that is the one checked.
 *
 * @deprecated
 */
final readonly class PathConfinement
{
    /**
     * The most links one path may pass through, as Linux's own limit.
     */
    public const int LINK_LIMIT = 40;

    public function __construct(private RootFolderPathReader $roots, private ClosedFolderList $closed) {}

    /**
     * The real path of an existing file or folder; a link inside the root folder is followed.
     */
    public function resolved(FilePath $file): string
    {
        return $this->existingRealPath($file) ?? throw $this->missing($file, FileMissing::at($file->label()));
    }

    /**
     * The real path of what is at a path, none when nothing is; a link out of the root folder is still refused.
     */
    public function existingRealPath(FilePath $file): string|null
    {
        $this->closed->assertNotClosed($file);
        $root = $this->roots->root($file->rootFolder);
        $real = $this->freshRealPath($root, $file);

        if ($real === null) {
            return null;
        }

        return $this->confined($file, $root, $real);
    }

    /**
     * The real path of an existing folder; FolderMissing when nothing, or a file, is there.
     */
    public function resolvedFolder(FilePath $folder): string
    {
        $real = $this->existingRealPath($folder) ?? throw $this->missing($folder, FolderMissing::at($folder->label()));

        if (! $this->isFolder($real)) {
            throw FolderMissing::at($folder->label());
        }

        return $real;
    }

    /**
     * The real path a file will be written at, whether or not it exists: its nearest existing folder must lie inside
     * the root folder, so no byte is written through a link that leaves it.
     */
    public function resolvedForWrite(FilePath $file): string
    {
        $this->closed->assertNotClosed($file);
        $root = $this->roots->root($file->rootFolder);
        $existing = $this->absolutePath($root, $file);

        return $this->writePathFromParent($file, $root, $existing);
    }

    /**
     * The path of the entry itself, its folder confined to the root folder and its last name not followed, so a link is
     * moved or removed as the link, never its target.
     */
    public function entryPath(FilePath $file): string
    {
        $this->closed->assertNotClosed($file);
        $path = $this->resolvedForWrite($file->parent()).'/'.$file->name();
        clearstatcache(true, $path);

        return $path;
    }

    /**
     * The opened file at a resolved real path, refused when the file was swapped for a link or another file after
     * it was checked.
     *
     * @return resource
     */
    public function opened(FilePath $file, #[SensitiveParameter] string $real, string $mode)
    {
        $checked = $this->checkedFileIdentity($file, $real);

        $handle = @fopen($real, $mode);

        if ($handle === false) {
            throw FileUnreadable::at($file->label());
        }

        $this->assertOpenedIdentity($file, $handle, $checked);

        return $handle;
    }

    private function absolutePath(#[SensitiveParameter] string $root, FilePath $file): string
    {
        if (! $this->hasRelativePath($file)) {
            return $root;
        }

        return "{$root}/{$file->relative}";
    }

    /**
     * The real path, read past PHP's realpath and stat caches, so a link re-pointed while the worker runs is seen.
     */
    private function freshRealPath(#[SensitiveParameter] string $root, FilePath $file): string|null
    {
        $path = $this->absolutePath($root, $file);
        clearstatcache(true, $path);
        $real = realpath($path);

        if ($real === false) {
            return null;
        }

        return $real;
    }

    /**
     * A real path, refused when it leaves the root folder or lies in a closed folder once its links are followed.
     */
    private function confined(
        FilePath $file,
        #[SensitiveParameter]
        string $root,
        #[SensitiveParameter]
        string $real,
    ): string {
        if (! $this->roots->isWithin($real, $file->rootFolder)) {
            throw LinkLeavesRootFolder::from($file->label());
        }

        $this->closed->assertNotClosed(FilePath::in($file->rootFolder, ltrim(substr($real, strlen($root)), '/')));

        return $real;
    }

    /**
     * Whether a path that does not resolve fails because its links lead round in a loop, rather than because a name
     * on its way is missing. The links are walked by hand, since PHP reports no reason when a path does not resolve.
     */
    private function isLinkLoop(FilePath $file, #[SensitiveParameter] string $root): bool
    {
        $names = explode('/', $file->relative);
        $current = $root;
        $links = 0;

        while ($names !== [] && $links <= self::LINK_LIMIT) {
            $name = array_shift($names);

            if ($this->isCurrentFolderSegment($name)) {
                continue;
            }

            $next = $this->next($name, $current);

            if ($this->isSymlink($next)) {
                $links++;
                $target = (string) readlink($next);

                $names = [
                    ...explode('/', $target),
                    ...$names,
                ];

                $current = str_starts_with($target, '/') ? '' : $current;

                continue;
            }

            if (! $this->hasPath($next)) {
                return false;
            }

            $current = $next;
        }

        return $links > self::LINK_LIMIT;
    }

    /**
     * Why nothing is at the path: a loop of links, or the given missing failure.
     */
    private function missing(FilePath $file, FileMissing|FolderMissing $missing): LinkLoop|FileMissing|FolderMissing
    {
        if ($this->isLinkLoop($file, $this->roots->root($file->rootFolder))) {
            return LinkLoop::at($file->label());
        }

        return $missing;
    }

    private function next(string $name, string $current): string
    {
        if ($this->isNotParentSegment($name)) {
            return "{$current}/{$name}";
        }

        return dirname($current);
    }

    /** @param list<string> $missing */
    private function confinedWritePath(
        FilePath $file,
        #[SensitiveParameter]
        string $root,
        #[SensitiveParameter]
        string $existing,
        array $missing,
    ): string {
        $real = realpath($existing);

        if ($real === false) {
            throw LinkLeavesRootFolder::from($file->label());
        }

        $confined = $this->confined($file, $root, $real);

        if (! $this->hasMissingFolders($missing)) {
            return $confined;
        }

        return $this->confined($file, $root, $confined.'/'.implode('/', $missing));
    }

    /** @return array{ino: int, dev: int} */
    private function checkedFileIdentity(FilePath $file, #[SensitiveParameter] string $real): array
    {
        clearstatcache(true, $real);
        $checked = @lstat($real);

        if ($checked === false) {
            throw FileMissing::at($file->label());
        }

        if ($this->isSymlinkPath($real)) {
            throw LinkLeavesRootFolder::from($file->label());
        }

        if (! $this->isFile($real)) {
            throw FileUnreadable::at($file->label());
        }

        return $checked;
    }

    /**
     * @param  resource  $handle
     * @param  array{ino: int, dev: int}  $checked
     */
    private function assertOpenedIdentity(FilePath $file, $handle, array $checked): void
    {
        $opened = fstat($handle);

        if ($this->hasChangedOpenedFile($opened, $checked)) {
            fclose($handle);

            throw LinkLeavesRootFolder::from($file->label());
        }
    }

    private function writePathFromParent(
        FilePath $file,
        #[SensitiveParameter] string $root,
        #[SensitiveParameter] string $existing,
    ): string {
        $missing = [];
        clearstatcache(true, $existing);

        while (! file_exists($existing) && ! is_link($existing)) {
            array_unshift($missing, basename($existing));
            $existing = dirname($existing);
        }

        return $this->confinedWritePath($file, $root, $existing, $missing);
    }

    private function hasRelativePath(FilePath $file): bool
    {
        return $file->relative !== '';
    }

    /**
     * @param  array<array-key, mixed>  $missing
     *
     * @phpstan-assert-if-true !array{} $missing
     */
    private function hasMissingFolders(array $missing): bool
    {
        return $missing !== [];
    }

    private function isFolder(string $real): bool
    {
        return is_dir($real);
    }

    /** @phpstan-assert-if-false !='' $name */
    private function isCurrentFolderSegment(string $name): bool
    {
        return $name === '' || $name === '.';
    }

    private function isSymlink(string $next): bool
    {
        return is_link($next);
    }

    private function hasPath(string $next): bool
    {
        return file_exists($next);
    }

    private function isNotParentSegment(string $name): bool
    {
        return $name !== '..';
    }

    private function isSymlinkPath(string $real): bool
    {
        return is_link($real);
    }

    private function isFile(string $real): bool
    {
        return is_file($real);
    }

    /**
     * @param  array{ino: int, dev: int}|false  $opened
     * @param  array{ino: int, dev: int}  $checked
     *
     * @phpstan-assert-if-false !=false $opened
     */
    private function hasChangedOpenedFile(array|false $opened, array $checked): bool
    {
        return $opened === false || $opened['ino'] !== $checked['ino'] || $opened['dev'] !== $checked['dev'];
    }
}
