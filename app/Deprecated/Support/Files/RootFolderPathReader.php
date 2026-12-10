<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files;

use App\Deprecated\Skills\Navigation\Exceptions\FileOutsideRootFolder;
use App\Deprecated\Skills\Navigation\Exceptions\FilePathInvalid;
use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\RootFolderUnavailable;
use SensitiveParameter;
use App\Deprecated\Support\Files\RootFolderSettingReader;

/**
 * The folder on the host of each root folder, read from its setting when the root folder is used, so one missing root stops only
 * its own root folder.
 *
 * @deprecated
 */
final readonly class RootFolderPathReader
{
    public function __construct(private RootFolderSettingReader $settings) {}

    /**
     * The real root of the root folder; a missing root is made with the root folder's mode when it can be, and only a root that
     * is not configured or cannot be made is unavailable.
     */
    public function root(RootFolder $folder): string
    {
        $root = $this->existingRoot($folder) ?? $this->madeRoot($folder);

        if ($root === null) {
            throw RootFolderUnavailable::for($folder);
        }

        return $root;
    }

    /**
     * The root folders whose folder on the host exists now.
     *
     * @return list<RootFolder>
     */
    public function available(): array
    {
        $existing = array_filter(RootFolder::cases(), $this->hasExistingRoot(...));

        return array_values($existing);
    }

    /**
     * The file path of an absolute path in a root folder the caller names, a private one included, as an account folder
     * handed over by its owner; FileOutsideRootFolder when the path does not lie in that root folder.
     */
    public function pathIn(RootFolder $folder, #[SensitiveParameter] string $absolutePath): FilePath
    {
        $root = $this->root($folder);
        $real = $this->realPathOf($absolutePath);

        if (! $this->isWithin($real, $folder)) {
            throw FileOutsideRootFolder::given();
        }

        return $this->relativePathOf($folder, $real, $root);
    }

    /**
     * The file path of an absolute path given from outside, such as a command's --file, in the open root folder that holds
     * it; a private root folder's file is never reached this way.
     */
    public function filePathOf(#[SensitiveParameter] string $absolutePath): FilePath
    {
        if ($this->containsNullByte($absolutePath)) {
            throw FilePathInvalid::nulByte();
        }

        $real = $this->realPathOf($absolutePath);
        $rootFolder = $this->innermostRootFolderOf($real);

        if ($rootFolder->isPrivate()) {
            throw FolderClosed::privateRootFolder($rootFolder);
        }

        $root = $this->root($rootFolder);

        return $this->relativePathOf($rootFolder, $real, $root);
    }

    /**
     * Whether a real path is the root folder's root or lies beneath it.
     */
    public function isWithin(#[SensitiveParameter] string $real, RootFolder $folder): bool
    {
        $root = $this->root($folder);

        return $real === $root || str_starts_with($real, rtrim($root, '/').'/');
    }

    private function relativePathOf(
        RootFolder $folder,
        #[SensitiveParameter]
        string $real,
        #[SensitiveParameter]
        string $root,
    ): FilePath {
        $suffix = substr($real, strlen($root));

        return FilePath::in($folder, ltrim($suffix, '/'));
    }

    /**
     * The root folder whose root lies closest above a real path, so a private root folder inside the project is the one found.
     */
    private function innermostRootFolderOf(#[SensitiveParameter] string $real): RootFolder
    {
        $holders = array_filter($this->available(), fn (RootFolder $rootFolder) => $this->isWithin($real, $rootFolder));

        if (! $this->hasMatchingFolders($holders)) {
            throw FileOutsideRootFolder::given();
        }

        usort($holders, $this->byLongestRoot(...));

        return $holders[0];
    }

    /**
     * The real path of a path; for a path not there yet, the real path of its nearest existing folder followed by the
     * names below it, none of which may climb.
     */
    private function realPathOf(#[SensitiveParameter] string $path): string
    {
        $existing = $path;
        $missing = [];

        while (realpath($existing) === false) {
            $name = basename($existing);

            if ($this->hasNoResolvableParent($name, $existing)) {
                throw FileOutsideRootFolder::given();
            }

            array_unshift($missing, $name);
            $existing = dirname($existing);
        }

        return rtrim((string) realpath($existing).'/'.implode('/', $missing), '/');
    }

    /**
     * The configured root, made now with the root folder's mode; none when it is not configured or cannot be made.
     */
    private function madeRoot(RootFolder $folder): string|null
    {
        $configured = $this->settings->configuredRoot($folder);

        if ($configured === null) {
            return null;
        }

        $created = @mkdir($configured, $folder->folderMode(), true);

        if (! $created) {
            return null;
        }

        return $this->existingRoot($folder);
    }

    private function hasExistingRoot(RootFolder $folder): bool
    {
        return $this->existingRoot($folder) !== null;
    }

    private function byLongestRoot(RootFolder $one, RootFolder $other): int
    {
        return strlen($this->root($other)) <=> strlen($this->root($one));
    }

    private function existingRoot(RootFolder $folder): string|null
    {
        $configured = $this->settings->configuredRoot($folder);

        if ($configured === null) {
            return null;
        }

        $real = realpath($configured);

        if ($this->isExistingFolder($real)) {
            return $real;
        }

        return null;
    }

    private function containsNullByte(string $absolutePath): bool
    {
        return str_contains($absolutePath, "\0");
    }

    /** @phpstan-assert-if-true !array{} $holders */
    private function hasMatchingFolders(mixed $holders): bool
    {
        return $holders !== [];
    }

    private function hasNoResolvableParent(string $name, string $existing): bool
    {
        return $name === '..' || $existing === dirname($existing);
    }

    /** @phpstan-assert-if-true !=false $real */
    private function isExistingFolder(string|false $real): bool
    {
        return $real !== false && is_dir($real);
    }
}
