<?php

declare(strict_types=1);

namespace App\Support\Files\Contracts;

use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Dtos\FileStat;
use App\Support\Files\Dtos\FolderEntryList;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Closure;
use PhpOption\Option;

/**
 * The one way code reads the files of its root folders: inside the root folder, never through a link out or a closed folder,
 * an unchanged file read once per process, and no read started inside another.
 */
interface FileService
{
    /**
     * The file path of an absolute path given from outside, such as a command's --file, in the open root folder that
     * holds it; FileOutsideRootFolders when no open root folder does, FolderClosed when a private root folder does.
     */
    public function filePathOf(string $absolutePath): FilePath;

    /**
     * The file path of an absolute path in the root folder the caller names, a private root folder included, as the owner of an
     * account folder hands it over; FileOutsideRootFolders when the path does not lie in that root folder.
     */
    public function pathIn(RootFolder $rootFolder, string $absolutePath): FilePath;

    /**
     * The real path of a file or folder inside its root folder; a link out of the root folder or a closed folder is refused.
     */
    public function realPath(FilePath $path): string;

    /**
     * The whole text of the file.
     */
    public function read(FilePath $file): string;

    /**
     * The whole text of the file, trimmed, when the file is there.
     *
     * @return Option<string>
     */
    public function readWhenPresent(FilePath $file): Option;

    /**
     * A file the user names on the command line: read through its root folder when an open root folder holds it, refused with
     * FolderClosed when a private root folder does, and read as named when it lies outside every root folder.
     */
    public function readNamed(string $path): string;

    /**
     * At most the given number of bytes of a file the user names, refused and placed as readNamed.
     */
    public function readNamedAtMost(string $path, int $bytes): string;

    /**
     * At most the given number of bytes from the start of the file, never kept.
     */
    public function readAtMost(FilePath $file, int $bytes): string;

    /**
     * The file's JSON decoded, parsed once while the file is unchanged.
     *
     * @return array<array-key, mixed>
     */
    public function readJson(FilePath $file): array;

    /**
     * Each line of a file of JSON lines, decoded, in order; an empty line is no line.
     *
     * @return list<array<string, mixed>>
     */
    public function readJsonLines(FilePath $file): array;

    /**
     * The sha256 of the file, hashed once while the file is unchanged.
     */
    public function digest(FilePath $file): string;

    /**
     * Whether a file is there, with one stat and no read; a folder answers no.
     */
    public function exists(FilePath $file): bool;

    /**
     * Whether a folder is at the path.
     */
    public function isFolder(FilePath $folder): bool;

    /**
     * Whether the path itself is a link, asked without following it.
     */
    public function isLink(FilePath $path): bool;

    /**
     * Where a link points, in the link's own root folder; a target outside it is refused without being named.
     */
    public function linkTarget(FilePath $link): FilePath;

    /**
     * The size, change time and digest of the file, to say whether it changed.
     */
    public function stat(FilePath $file): FileStat;

    /**
     * The entries of a folder down to the depth asked, one level unless more is asked, whose names match the
     * pattern; links are listed and never entered, closed folders left out.
     */
    public function list(FilePath $folder, Depth $depth = new Depth(1), string $pattern = '*'): FolderEntryList;

    /**
     * The entries a pattern names, each '*' matching within one name.
     */
    public function matching(FilePath $pattern): FolderEntryList;

    /**
     * The entries of the project's code a pattern names, listed once per process and kept with no stat afterwards:
     * code cannot change while a process runs.
     */
    public function codeFolder(FilePath $pattern): FolderEntryList;

    /**
     * A file of the project's code, read once per process and kept with no stat afterwards.
     */
    public function codeFile(FilePath $file): string;

    /**
     * Replaces the whole file atomically, making missing folders with the root folder's mode; a reader sees the old file
     * or the new, and a read after the write sees the new.
     */
    public function write(FilePath $file, string $bytes, Permission $permissions = Permission::Shared): void;

    /**
     * Creates the file only when none is there; FileExists otherwise, and the old file stays untouched.
     */
    public function create(FilePath $file, string $bytes, Permission $permissions = Permission::Shared): void;

    /**
     * Adds a line at the end of the file under an exclusive lock; a new file is its owner's in a private root folder.
     */
    public function append(FilePath $file, string $line): void;

    /**
     * Makes the folder and the missing folders above it, entered by everyone or by the owner alone, and gives the folder
     * itself exactly that mode.
     */
    public function makeFolder(FilePath $folder, Permission $permissions): void;

    /**
     * Makes the user of the id the owner of the file or folder, as a container that runs as that user must own what it
     * reads alone.
     */
    public function changeOwner(FilePath $path, int $userId): void;

    /**
     * Removes a file or a link, never its target; a missing file is no failure.
     */
    public function delete(FilePath $file): void;

    /**
     * Removes a folder tree no deeper than the depth, refusing a deeper one before anything is removed; links inside
     * are removed as links, never followed.
     */
    public function deleteFolder(FilePath $folder, Depth $depth): void;

    /**
     * Makes a link to a target in the link's own root folder; a target in another root folder is refused.
     */
    public function link(FilePath $link, FilePath $target): void;

    /**
     * Renames an entry within its root folder, replacing what is at the new path in one step.
     */
    public function move(FilePath $from, FilePath $to): void;

    /**
     * Runs the work while holding an exclusive lock on the lock file, released when the work ends or throws; a read
     * inside the work is allowed.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function locked(FilePath $lock, Closure $work): mixed;

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function sharedLocked(FilePath $lock, Closure $work): mixed;

    /**
     * Runs the work with a new file path in the temporary root folder, ending in the extension, such as '.php' for a tool
     * that formats only PHP files; the file is removed when the work ends or throws.
     *
     * @template T
     *
     * @param  Closure(FilePath): T  $work
     * @return T
     */
    public function scratch(Closure $work, string $extension = ''): mixed;

    /**
     * Runs the work with a new folder in the temporary root folder, removed with everything in it when the work ends or
     * throws.
     *
     * @template T
     *
     * @param  Closure(FilePath): T  $work
     * @return T
     */
    public function scratchFolder(Closure $work): mixed;

    /**
     * Runs the work while the file holds the bytes, and removes the file when the work ends or throws.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function writtenFor(FilePath $file, string $bytes, Permission $permissions, Closure $work): mixed;

    /**
     * The bytes free on the disk that holds the root folder's root.
     */
    public function freeSpace(RootFolder $rootFolder): int;

    /**
     * How often this process opened the file to read it.
     */
    public function readCount(FilePath $file): int;
}
