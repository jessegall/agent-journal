<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files;

use App\Agents\Exceptions\FileUnwritable;
use App\Deprecated\Processes\Exceptions\ExistingFileRefusal;
use App\Deprecated\Support\Files\Exceptions\FolderTooDeep;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SensitiveParameter;
use SplFileInfo;

/**
 * Writes at a real path already confined to its root folder: a whole file replaced atomically, a file created only when
 * none is there, a line appended under a lock. A new file has its mode from the moment it appears.
 *
 * @deprecated
 */
final readonly class FileWriter
{
    /**
     * Replaces the whole file: the bytes go to a temporary file beside it, which is then renamed over it, so a reader
     * sees the old file or the new, never half of one, also after a crash. A failure leaves the old file and no
     * temporary file.
     */
    public function replace(#[SensitiveParameter] string $real, string $bytes, int $mode, string $label): void
    {
        $temporary = dirname($real).'/.'.basename($real).'.'.bin2hex(random_bytes(6)).'.tmp';

        try {
            $this->writeNew($temporary, $bytes, $mode, $label);

            $this->move($temporary, $real, $label);

            $this->syncFolderOf($real, $label);
        } finally {
            if ($this->hasTemporaryFile($temporary)) {
                @unlink($temporary);
            }
        }
    }

    /**
     * Creates the file with all its bytes at once: they go to a temporary file beside it, which is then linked in under
     * the name, so no reader and no crash ever meets half of it. An existing file is refused and left untouched.
     */
    public function create(#[SensitiveParameter] string $real, string $bytes, int $mode, string $label): void
    {
        if ($this->hasFileOrLink($real)) {
            throw ExistingFileRefusal::at($label);
        }

        $temporary = $this->temporaryPath($real);

        try {
            $this->writeNew($temporary, $bytes, $mode, $label);

            $this->publishFile($temporary, $real, $label);
        } finally {
            if ($this->hasTemporaryFile($temporary)) {
                @unlink($temporary);
            }
        }
    }

    /**
     * Adds a line at the end of the file under an exclusive lock, so two writers' lines never interleave; a missing
     * file is made with the mode.
     */
    public function append(#[SensitiveParameter] string $real, string $line, int $mode, string $label): void
    {
        $handle = $this->opened($real, 'ab', $mode, $label);

        try {
            if (! flock($handle, LOCK_EX)) {
                throw FileUnwritable::at($label);
            }

            $this->writeFlushed($handle, $line, $label);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Opens the lock file and holds it, making it with the requested mode when missing.
     *
     * @param  LOCK_SH|LOCK_EX  $operation
     * @return resource
     */
    public function lockOpened(
        #[SensitiveParameter]
        string $real,
        int $mode,
        string $label,
        int $operation = LOCK_EX,
    ) {
        $openMode = 'cb';

        if ($this->canOpenExistingFile($operation, $real)) {
            $openMode = 'rb';
        }

        $handle = $this->opened($real, $openMode, $mode, $label);
        $this->lockOrClose($handle, $operation, $label);

        return $handle;
    }

    /**
     * @param  resource  $handle
     * @param  LOCK_SH|LOCK_EX  $operation
     */
    private function lockOrClose(mixed $handle, int $operation, string $label): void
    {
        if (! flock($handle, $operation)) {
            fclose($handle);

            throw FileUnwritable::at($label);
        }

    }

    /**
     * Makes the folder with its mode, exactly that even when it was there already, and each missing folder above it
     * with the parents' mode.
     */
    public function makeFolderWithMode(
        #[SensitiveParameter]
        string $real,
        int $mode,
        int $parentMode,
        string $label,
    ): void {
        $this->makeFolderAbove($real, $parentMode, $label);
        $this->makeFolder($real, $mode, $label);

        $changed = @chmod($real, $mode);

        if (! $changed) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Makes the user of the id the owner of the file or folder.
     */
    public function changeOwner(#[SensitiveParameter] string $real, int $userId, string $label): void
    {
        $changed = @chown($real, $userId);

        if (! $changed) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Makes the folder a path sits in, and every missing folder above it, with the mode.
     */
    public function makeFolderAbove(#[SensitiveParameter] string $real, int $mode, string $label): void
    {
        $this->makeFolder(dirname($real), $mode, $label);
    }

    /**
     * Makes a folder and every missing folder above it with the mode.
     */
    public function makeFolder(#[SensitiveParameter] string $real, int $mode, string $label): void
    {
        if ($this->isFolder($real)) {
            return;
        }

        $created = @mkdir($real, $mode, true);

        if ($created) {
            return;
        }

        if (! $this->isFolder($real)) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Removes a file, a socket or a link, never following the link; nothing at the path, or a folder, is no failure.
     */
    public function remove(#[SensitiveParameter] string $path, string $label): void
    {
        if ($this->hasNoEntryToRemove($path)) {
            return;
        }

        $removed = @unlink($path);

        if (! $removed) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Removes a folder and everything in it, children first; a tree deeper than the levels is refused before anything
     * is removed, and links inside are removed as links, never followed. A missing folder is no failure.
     */
    public function removeFolder(#[SensitiveParameter] string $path, int $levels, string $label): void
    {
        if ($this->hasNoRealFolder($path)) {
            return;
        }

        $found = $this->removableEntries($path, $levels, $label);

        $this->removeEntries($found, $label);

        $removed = @rmdir($path);

        if (! $removed) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Makes a link at the path to the real target.
     */
    public function link(#[SensitiveParameter] string $path, #[SensitiveParameter] string $target, string $label): void
    {
        $linked = @symlink($target, $path);

        if (! $linked) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Renames an entry, replacing what is at the new path in one step, as an atomic swap of a link needs.
     */
    public function move(#[SensitiveParameter] string $from, #[SensitiveParameter] string $to, string $label): void
    {
        $moved = @rename($from, $to);

        if (! $moved) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Writes the bytes to a file that must not exist yet, with its mode set before the first byte, and waits until the
     * disk holds them.
     */
    private function writeNew(#[SensitiveParameter] string $real, string $bytes, int $mode, string $label): void
    {
        $handle = $this->opened($real, 'xb', $mode, $label);

        try {
            $this->writeFlushed($handle, $bytes, $label);

            $this->sync($handle, $label);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Writes every byte to the open file and flushes them, or refuses.
     *
     * @param  resource  $handle
     */
    private function writeFlushed($handle, string $bytes, string $label): void
    {
        $written = fwrite($handle, $bytes);
        $expected = strlen($bytes);
        $flushed = $written === $expected && fflush($handle);

        if (! $flushed) {
            throw FileUnwritable::at($label);
        }
    }

    /**
     * Waits until the disk holds the entries of the file's folder, so a file created or renamed into it is still there
     * after a crash.
     */
    private function syncFolderOf(#[SensitiveParameter] string $real, string $label): void
    {
        $handle = @fopen(dirname($real), 'rb');

        if ($handle === false) {
            throw FileUnwritable::at($label);
        }

        try {
            $this->sync($handle, $label);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Opens the file under a umask that lets no more than the mode through, so a file it creates appears with that
     * mode, then sets the mode exactly.
     *
     * @return resource
     */
    private function opened(#[SensitiveParameter] string $real, string $openMode, int $mode, string $label)
    {
        $isNew = ! file_exists($real);
        $previous = umask(0o777 & ~$mode);

        try {
            $handle = @fopen($real, $openMode);
        } finally {
            umask($previous);
        }

        if ($handle === false) {
            throw $this->openRefusal($openMode, $real, $label);
        }

        if ($isNew) {
            chmod($real, $mode);
        }

        return $handle;
    }

    private function isRemoved(SplFileInfo $entry): bool
    {
        if ($this->isRealFolder($entry)) {
            return @rmdir($entry->getPathname());
        }

        return @unlink($entry->getPathname());
    }

    private function writeRefusal(string $real, string $label): FileUnwritable|ExistingFileRefusal
    {
        if ($this->hasExistingFile($real)) {
            return ExistingFileRefusal::at($label);
        }

        return FileUnwritable::at($label);
    }

    /**
     * Why the file could not be opened: a new file that is already there exists, any other open is unwritable.
     */
    private function openRefusal(string $mode, string $real, string $label): FileUnwritable|ExistingFileRefusal
    {
        if ($this->hasExclusivelyOpenFile($mode, $real)) {
            return ExistingFileRefusal::at($label);
        }

        return FileUnwritable::at($label);
    }

    private function temporaryPath(#[SensitiveParameter] string $real): string
    {
        return dirname($real).'/.'.basename($real).'.'.bin2hex(random_bytes(6)).'.tmp';
    }

    private function publishFile(
        #[SensitiveParameter] string $temporary,
        #[SensitiveParameter] string $real,
        string $label,
    ): void {
        $linked = @link($temporary, $real);

        if (! $linked) {
            throw $this->writeRefusal($real, $label);
        }

        $this->syncFolderOf($real, $label);
    }

    /** @param resource $handle */
    private function sync($handle, string $label): void
    {
        if (! fsync($handle)) {
            throw FileUnwritable::at($label);
        }
    }

    /** @return list<SplFileInfo> */
    private function removableEntries(#[SensitiveParameter] string $path, int $levels, string $label): array
    {
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        $found = [];

        foreach ($entries as $entry) {
            if ($this->exceedsWalkDepth($entries, $levels)) {
                throw FolderTooDeep::at($label, $levels);
            }

            $found[] = $entry;
        }

        return $found;
    }

    /** @param list<SplFileInfo> $found */
    private function removeEntries(array $found, string $label): void
    {
        foreach ($found as $entry) {
            if (! $this->isRemoved($entry)) {
                throw FileUnwritable::at($label);
            }
        }
    }

    private function hasTemporaryFile(string $temporary): bool
    {
        return file_exists($temporary);
    }

    private function hasFileOrLink(string $real): bool
    {
        return file_exists($real) || is_link($real);
    }

    private function canOpenExistingFile(int $operation, string $real): bool
    {
        return $operation === LOCK_SH && file_exists($real);
    }

    /** @phpstan-impure */
    private function isFolder(string $real): bool
    {
        return is_dir($real);
    }

    private function hasNoEntryToRemove(string $path): bool
    {
        if (is_link($path)) {
            return false;
        }

        if (! file_exists($path)) {
            return true;
        }

        return is_dir($path);
    }

    private function hasNoRealFolder(string $path): bool
    {
        return ! is_dir($path) || is_link($path);
    }

    private function isRealFolder(SplFileInfo $entry): bool
    {
        return $entry->isDir() && ! $entry->isLink();
    }

    private function hasExistingFile(string $real): bool
    {
        return file_exists($real);
    }

    private function hasExclusivelyOpenFile(string $mode, string $real): bool
    {
        return $mode === 'xb' && file_exists($real);
    }

    /** @param  RecursiveIteratorIterator<*>  $entries */
    private function exceedsWalkDepth(RecursiveIteratorIterator $entries, int $levels): bool
    {
        return $entries->getDepth() + 1 > $levels;
    }
}
