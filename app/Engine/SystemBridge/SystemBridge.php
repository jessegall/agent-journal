<?php

declare(strict_types=1);

namespace App\Engine\SystemBridge;

use App\Engine\Options\Option;
use App\Engine\SystemBridge\Exceptions\FolderRefused;
use App\Engine\SystemBridge\Exceptions\SystemBridgeUnreachable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Shows the folders of the user's machine that the installer shared with the journal: the folders in one folder, and
 * the folders whose names hold some words. Paths in and out are the machine's own paths.
 */
final readonly class SystemBridge
{
    /**
     * How deep under the shared folder a search looks.
     */
    private const int SEARCH_DEPTH_LIMIT = 4;

    /**
     * The most folders a search reads before it stops, so a large home folder answers quickly.
     */
    private const int SEARCH_FOLDER_LIMIT = 4000;

    /**
     * The most folders a search gives back.
     */
    private const int SEARCH_MATCH_LIMIT = 50;

    /**
     * Folders a search never goes into: they hold installed packages, not projects.
     *
     * @var list<string>
     */
    private const array SKIPPED_FOLDERS = [
        'node_modules',
        'vendor',
    ];

    /**
     * Folders of the machine the journal never shows or reads: the system's and the apps' own data, the containers'
     * data, photos, films and music, which hold no projects.
     *
     * @var list<string>
     */
    private const array PRIVATE_FOLDERS = [
        'Library',
        'Applications',
        'Pictures',
        'Movies',
        'Music',
        'Public',
        'OrbStack',
    ];

    public function __construct(
        private Filesystem $files,
        #[Config('journal.system_bridge.enabled')]
        private bool $isEnabled,
        #[Config('journal.system_bridge.host_folder')]
        private string $hostFolder,
        #[Config('journal.system_bridge.mount')]
        private string $mount,
        #[Config('journal.on_server')]
        private bool $isOnServer,
    ) {}

    /**
     * Whether the installer shared a folder of the machine with the journal.
     */
    public function isOn(): bool
    {
        return $this->isEnabled && Option::fromValue($this->hostFolder)->isDefined() && $this->isOffered();
    }

    /**
     * Whether the bridge can be turned on at all: never for a journal on a server, which shares no machine of a user.
     */
    public function isOffered(): bool
    {
        return $this->isOnServer === false;
    }

    /**
     * The shared folder, as the machine names it.
     */
    public function homeFolder(): string
    {
        return rtrim($this->hostFolder, '/');
    }

    /**
     * The folders in a folder, by their paths on the machine, in name order; hidden folders are left out.
     *
     * @param  string  $path
     * @return list<string>
     */
    public function foldersIn(string $path): array
    {
        $mounted = $this->mountedPathOf($path);
        $folders = array_filter($this->files->directories($mounted), self::isShown(...));

        sort($folders);

        return array_map($this->hostPathOf(...), $folders);
    }

    /**
     * The folders under the shared folder whose names hold the words, by their paths on the machine.
     *
     * @param  string  $words
     * @return list<string>
     */
    public function search(string $words): array
    {
        $this->assertReachable();

        $found = array_slice($this->matchingFolders($words), 0, self::SEARCH_MATCH_LIMIT);

        return array_map($this->hostPathOf(...), $found);
    }

    /**
     * The folders inside the journal below the shared folder whose names hold the words, nearest first.
     *
     * @param  string  $words
     * @return list<string>
     */
    private function matchingFolders(string $words): array
    {
        $matches = [];
        $read = 0;
        $level = [$this->mount];

        for ($depth = 0; $depth < self::SEARCH_DEPTH_LIMIT && $level !== [] && $read < self::SEARCH_FOLDER_LIMIT; $depth++) {
            $next = [];

            foreach ($level as $folder) {
                foreach ($this->searchedFoldersIn($folder) as $child) {
                    $read++;

                    $next[] = $child;

                    if (self::nameHolds($child, $words)) {
                        $matches[] = $child;
                    }
                }
            }

            $level = $next;
        }

        return $matches;
    }

    /**
     * The folder inside the journal where a machine path is read; refused outside the shared folder.
     */
    private function mountedPathOf(string $path): string
    {
        $this->assertReachable();

        $home = $this->homeFolder();
        $isShared = ($path === $home || str_starts_with($path, $home.'/')) && ! str_contains($path, '/../');

        if (! $isShared) {
            throw FolderRefused::forPath($path);
        }

        return $this->mount.substr($path, strlen($home));
    }

    /**
     * The machine's path of a folder read inside the journal.
     */
    private function hostPathOf(string $mounted): string
    {
        return $this->homeFolder().substr($mounted, strlen($this->mount));
    }

    /**
     * The folders a search goes into below a folder.
     *
     * @param  string  $folder
     * @return list<string>
     */
    private function searchedFoldersIn(string $folder): array
    {
        $children = array_filter($this->files->directories($folder), self::isSearched(...));

        return array_values($children);
    }

    /**
     * Refuses when the bridge is off or its folder cannot be read.
     */
    private function assertReachable(): void
    {
        if (! $this->isReachable()) {
            throw SystemBridgeUnreachable::create();
        }
    }

    /**
     * Whether it is reachable.
     */
    private function isReachable(): bool
    {
        return $this->isOn() && $this->files->isDirectory($this->mount);
    }

    /**
     * Whether a folder is shown: its name does not start with a dot, and it is none of the machine's private folders.
     */
    private static function isShown(string $folder): bool
    {
        $name = basename($folder);

        return ! str_starts_with($name, '.') && ! in_array($name, self::PRIVATE_FOLDERS, true);
    }

    /**
     * Whether a search goes into a folder: shown, and not one that holds installed packages.
     */
    private static function isSearched(string $folder): bool
    {
        return self::isShown($folder) && ! in_array(basename($folder), self::SKIPPED_FOLDERS, true);
    }

    /**
     * Whether a folder's name holds the words, in any case.
     */
    private static function nameHolds(string $folder, string $words): bool
    {
        return str_contains(mb_strtolower(basename($folder)), mb_strtolower(trim($words)));
    }
}
