<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * Names a file by its path from the root of the project, wherever in it the agent works; a file outside the project
 * keeps its whole path.
 */
final readonly class ProjectPathResolver
{
    /**
     * The parent.
     */
    private const string PARENT = '..';

    /**
     * The root folder of the machine, which starts a whole path.
     */
    private const string ROOT = '/';

    /**
     * @param  Option<string>  $projectFolder  the root of the project; none while it is not known
     * @param  Option<string>  $currentFolder  the folder the agent is in, which a relative path starts from
     */
    public function __construct(
        private Option $projectFolder = new None(),
        private Option $currentFolder = new None(),
    ) {}

    /**
     * The file's path from the root of the project.
     */
    public function resolve(string $path): string
    {
        $file = self::plain($this->wholePathOf($path));
        $rootFolder = $this->projectFolder->map(self::plain(...))->getOrElse(self::ROOT);
        $root = Str::finish($rootFolder, self::ROOT);

        return Str::chopStart($file, $root);
    }

    /**
     * The path from the root of the machine: a relative one starts in the agent's folder.
     */
    private function wholePathOf(string $path): string
    {
        $isWhole = str_starts_with($path, self::ROOT);

        if ($isWhole) {
            return $path;
        }

        return $this->currentFolder->map(static fn (string $folder): string => "{$folder}/{$path}")->getOrElse($path);
    }

    /**
     * The whole path without empty parts, and with every step to a parent folder taken.
     */
    private static function plain(string $path): string
    {
        $folders = [];

        foreach (explode('/', $path) as $folder) {
            if ($folder === self::PARENT) {
                array_pop($folders);

                continue;
            }

            if (self::isNamedFolder($folder)) {
                $folders[] = $folder;
            }
        }

        return '/'.implode('/', $folders);
    }

    /**
     * Whether a part of a path names a folder, rather than nothing or the folder itself.
     */
    private static function isNamedFolder(string $folder): bool
    {
        return strlen($folder) > 0 && $folder !== '.';
    }
}
