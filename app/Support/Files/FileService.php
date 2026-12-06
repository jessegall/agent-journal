<?php

declare(strict_types=1);

namespace App\Support\Files;

use App\Skills\Navigation\Exceptions\FileOutsideRootFolder;
use App\Skills\Navigation\Exceptions\LinkLeavesRootFolder;
use App\Support\Files\Contracts\FileService as FilesContract;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Dtos\FileStat;
use App\Support\Files\Dtos\FolderEntryList;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use App\Support\Files\Exceptions\FileJsonInvalid;
use App\Support\Files\Exceptions\FileMissing;
use App\Support\Files\Exceptions\FileReadReentered;
use App\Support\Files\Exceptions\FileUnreadable;
use App\Support\Files\Exceptions\RootFolderUnavailable;
use App\Support\ProjectCode;
use Closure;
use JsonException;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The files of the root folders on this machine's disk. Each read holds this worker's read flag, so a read started inside
 * another is refused; a private root folder's file is opened on every read and never kept.
 */
final class FileService implements FilesContract
{
    /**
     * The file being read now; none between reads.
     */
    private FilePath|null $reading = null;

    public function __construct(
        private readonly RootFolderPathReader $roots,
        private readonly PathConfinement $confinement,
        private readonly FileContentCache $contents,
        private readonly FolderWalker $walker,
        private readonly ProjectCode $code,
        private readonly FileWriter $writer,
    ) {}

    public function filePathOf(string $absolutePath): FilePath
    {
        return $this->roots->filePathOf($absolutePath);
    }

    public function pathIn(RootFolder $rootFolder, string $absolutePath): FilePath
    {
        return $this->roots->pathIn($rootFolder, $absolutePath);
    }

    public function realPath(FilePath $path): string
    {
        return $this->confinement->resolved($path);
    }

    public function read(FilePath $file): string
    {
        return $this->whileReading($file, fn () => $this->readFresh($file));
    }

    public function readWhenPresent(FilePath $file): Option
    {
        if (! $this->exists($file)) {
            return None::create();
        }

        return Some::create(trim($this->read($file)));
    }

    public function readNamed(string $path): string
    {
        try {
            $file = $this->roots->filePathOf($path);
        } catch (FileOutsideRootFolder) {
            return $this->readOutsideRootFolders($path, null);
        }

        return $this->read($file);
    }

    public function readNamedAtMost(string $path, int $bytes): string
    {
        try {
            $file = $this->roots->filePathOf($path);
        } catch (FileOutsideRootFolder) {
            return $this->readOutsideRootFolders($path, $bytes);
        }

        return $this->readAtMost($file, $bytes);
    }

    public function readAtMost(FilePath $file, int $bytes): string
    {
        return $this->whileReading($file, fn () => $this->readAtMostFresh($file, $bytes));
    }

    public function readJsonLines(FilePath $file): array
    {
        $contents = $this->read($file);
        $lines = explode("\n", $contents);
        $nonEmpty = array_filter($lines, fn (string $line) => $line !== '');
        $lineTexts = array_values($nonEmpty);

        return array_map(fn (string $line) => $this->decoded($file, $line), $lineTexts);
    }

    public function readJson(FilePath $file): array
    {
        return $this->whileReading($file, fn () => $this->readJsonFresh($file));
    }

    public function digest(FilePath $file): string
    {
        return $this->whileReading($file, fn () => $this->digestFresh($file));
    }

    public function exists(FilePath $file): bool
    {
        $real = $this->confinement->existingRealPath($file);

        return $real !== null && is_file($real);
    }

    public function isLink(FilePath $path): bool
    {
        return is_link($this->confinement->entryPath($path));
    }

    public function linkTarget(FilePath $link): FilePath
    {
        $path = $this->confinement->entryPath($link);
        $target = $this->target($path);

        if ($target === null) {
            throw FileMissing::at($link->label());
        }

        try {
            $absolute = $this->absolute($target, $path);

            return $this->roots->pathIn($link->rootFolder, $absolute);
        } catch (FileOutsideRootFolder $outside) {
            throw LinkLeavesRootFolder::from($link->label(), $outside);
        }
    }

    public function isFolder(FilePath $folder): bool
    {
        $real = $this->confinement->existingRealPath($folder);

        return $real !== null && is_dir($real);
    }

    public function stat(FilePath $file): FileStat
    {
        return FileStat::of($file, $this->confinement->resolved($file));
    }

    public function list(FilePath $folder, Depth $depth = new Depth(1), string $pattern = '*'): FolderEntryList
    {
        return $this->whileReading($folder, fn () => $this->walker->walk($folder, $depth, $pattern));
    }

    public function matching(FilePath $pattern): FolderEntryList
    {
        return $this->whileReading($pattern, fn () => $this->walker->expand($pattern));
    }

    public function codeFolder(FilePath $pattern): FolderEntryList
    {
        return $this->code->folder($pattern);
    }

    public function codeFile(FilePath $file): string
    {
        return $this->code->file($file);
    }

    public function write(FilePath $file, string $bytes, Permission $permissions = Permission::Shared): void
    {
        $this->writeThrough($file, fn (string $real) => $this->writer->replace(
            $real,
            $bytes,
            $permissions->mode(),
            $file->label(),
        ));
    }

    public function create(FilePath $file, string $bytes, Permission $permissions = Permission::Shared): void
    {
        $this->writeThrough($file, fn (string $real) => $this->writer->create(
            $real,
            $bytes,
            $permissions->mode(),
            $file->label(),
        ));
    }

    public function append(FilePath $file, string $line): void
    {
        $mode = Permission::of($file->rootFolder)->mode();

        $this->writeThrough($file, fn (string $real) => $this->writer->append($real, $line, $mode, $file->label()));
    }

    public function makeFolder(FilePath $folder, Permission $permissions): void
    {
        $real = $this->confinement->resolvedForWrite($folder);
        $mode = $permissions->folderMode();
        $parentMode = $permissions->parentFolderMode();
        $this->writer->makeFolderWithMode($real, $mode, $parentMode, $folder->label());
    }

    public function changeOwner(FilePath $path, int $userId): void
    {
        $this->writer->changeOwner($this->confinement->resolvedForWrite($path), $userId, $path->label());
    }

    public function delete(FilePath $file): void
    {
        $path = $this->confinement->entryPath($file);
        $this->writer->remove($path, $file->label());
        $this->contents->drop($path);
    }

    public function deleteFolder(FilePath $folder, Depth $depth): void
    {
        $this->writer->removeFolder($this->confinement->entryPath($folder), $depth->levels, $folder->label());
    }

    public function link(FilePath $link, FilePath $target): void
    {
        if ($target->rootFolder !== $link->rootFolder) {
            throw LinkLeavesRootFolder::from($link->label());
        }

        $path = $this->confinement->entryPath($link);
        $this->writer->link($path, $this->confinement->resolved($target), $link->label());
    }

    public function move(FilePath $from, FilePath $to): void
    {
        $fromPath = $this->confinement->entryPath($from);
        $toPath = $this->confinement->entryPath($to);
        $this->writer->move($fromPath, $toPath, $from->label());
        $this->contents->drop($fromPath);
        $this->contents->drop($toPath);
        clearstatcache(true, $fromPath);
        clearstatcache(true, $toPath);
    }

    public function locked(FilePath $lock, Closure $work): mixed
    {
        return $this->underLock($lock, $work, LOCK_EX);
    }

    public function sharedLocked(FilePath $lock, Closure $work): mixed
    {
        return $this->underLock($lock, $work, LOCK_SH);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @param  LOCK_SH|LOCK_EX  $operation
     * @return T
     */
    private function underLock(FilePath $lock, Closure $work, int $operation): mixed
    {
        $mode = Permission::of($lock->rootFolder)->mode();
        $path = $this->writablePath($lock);
        $handle = $this->writer->lockOpened($path, $mode, $lock->label(), $operation);

        try {
            return $work();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function scratch(Closure $work, string $extension = ''): mixed
    {
        $file = FilePath::in(RootFolder::Temporary, 'journal-scratch-'.bin2hex(random_bytes(8)).$extension);

        try {
            return $work($file);
        } finally {
            $this->delete($file);
        }
    }

    public function scratchFolder(Closure $work): mixed
    {
        $folder = FilePath::in(RootFolder::Temporary, 'journal-scratch-'.bin2hex(random_bytes(8)));
        $this->makeFolder($folder, Permission::Shared);

        try {
            return $work($folder);
        } finally {
            $this->deleteFolder($folder, Depth::levels(Depth::LEVEL_LIMIT));
        }
    }

    public function writtenFor(FilePath $file, string $bytes, Permission $permissions, Closure $work): mixed
    {
        $this->write($file, $bytes, $permissions);

        try {
            return $work();
        } finally {
            $this->delete($file);
        }
    }

    public function freeSpace(RootFolder $rootFolder): int
    {
        $free = disk_free_space($this->roots->root($rootFolder));

        if ($free === false) {
            throw RootFolderUnavailable::for($rootFolder);
        }

        return (int) $free;
    }

    public function readCount(FilePath $file): int
    {
        return $this->contents->openCount($this->confinement->resolved($file));
    }

    /**
     * A file the user named that lies outside every root folder, read as named: the exemption the user settled for a
     * command's own file argument.
     */
    private function readOutsideRootFolders(string $path, int|null $limit): string
    {
        if (! is_file($path)) {
            throw FileMissing::at($path);
        }

        $bytes = @file_get_contents($path, length: $this->length($limit));

        if ($bytes === false) {
            throw FileUnreadable::at($path);
        }

        return $bytes;
    }

    /**
     * The real path a file is written at, inside its root folder and no closed folder, with its missing folders made.
     */
    private function writablePath(FilePath $file): string
    {
        $real = $this->confinement->resolvedForWrite($file);
        $this->writer->makeFolderAbove($real, $file->rootFolder->folderMode(), $file->label());

        return $real;
    }

    /**
     * Runs a read while holding the read flag, refusing it when another read holds the flag already.
     *
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    private function whileReading(FilePath $file, Closure $read): mixed
    {
        if ($this->reading !== null) {
            throw FileReadReentered::inside($this->reading->label(), $file->label());
        }

        $this->reading = $file;

        try {
            return $read();
        } finally {
            $this->reading = null;
        }
    }

    /**
     * The file's bytes, all of them or at most a limit, from a handle checked to be the file fingerprinted.
     */
    private function loaded(FilePath $file, FileStat $stat, int|null $limit): string
    {
        $handle = $this->confinement->opened($file, $stat->realPath, 'rb');

        try {
            $bytes = stream_get_contents($handle, $limit);
        } finally {
            fclose($handle);
        }

        if ($bytes === false) {
            throw FileUnreadable::at($file->label());
        }

        return $bytes;
    }

    private function hashed(FilePath $file, FileStat $stat): string
    {
        $handle = $this->confinement->opened($file, $stat->realPath, 'rb');
        $hash = hash_init('sha256');

        try {
            hash_update_stream($hash, $handle);
        } finally {
            fclose($handle);
        }

        return hash_final($hash);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decoded(FilePath $file, string $bytes): array
    {
        try {
            $decoded = json_decode($bytes, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw FileJsonInvalid::at($file->label(), $error->getMessage(), $error);
        }

        if (! is_array($decoded)) {
            throw FileJsonInvalid::at($file->label(), 'it holds a single '.get_debug_type($decoded));
        }

        return $decoded;
    }

    /**
     * Writes the file at its real path and forgets what was kept of its old content.
     *
     * @param  Closure(string): void  $write
     */
    private function writeThrough(FilePath $file, Closure $write): void
    {
        $real = $this->writablePath($file);
        $write($real);
        $this->contents->drop($real);
    }

    private function target(string $path): string|null
    {
        if (! is_link($path)) {
            return null;
        }

        $target = readlink($path);

        if ($target === false) {
            return null;
        }

        return $target;
    }

    private function absolute(string $target, string $path): string
    {
        if (str_starts_with($target, '/')) {
            return $target;
        }

        return dirname($path)."/{$target}";
    }

    /**
     * @return int<0, max>|null
     */
    private function length(int|null $limit): int|null
    {
        if ($limit === null) {
            return null;
        }

        return max(0, $limit);
    }

    /**
     * @return array<mixed>
     */
    private function readJsonFresh(FilePath $file): array
    {
        $stat = $this->stat($file);

        if ($file->rootFolder->isPrivate()) {
            $bytes = $this->contents->fresh($stat, fn () => $this->loaded($file, $stat, null));

            return $this->decoded($file, $bytes);
        }

        return $this->contents->decoded(
            $stat,
            fn (string $bytes) => $this->decoded($file, $bytes),
            fn () => $this->loaded($file, $stat, null),
        );
    }

    private function digestFresh(FilePath $file): string
    {
        $stat = $this->stat($file);

        if ($file->rootFolder->isPrivate()) {
            return $this->contents->fresh($stat, fn () => $this->hashed($file, $stat));
        }

        return $this->contents->digest($stat, fn () => $this->hashed($file, $stat));
    }

    private function readFresh(FilePath $file): string
    {
        $stat = $this->stat($file);

        if ($file->rootFolder->isPrivate()) {
            return $this->contents->fresh($stat, fn () => $this->loaded($file, $stat, null));
        }

        return $this->contents->kept($stat, fn () => $this->loaded($file, $stat, null));
    }

    private function readAtMostFresh(FilePath $file, int $bytes): string
    {
        $stat = $this->stat($file);

        return $this->contents->fresh($stat, fn () => $this->loaded($file, $stat, $bytes));
    }
}
