<?php

declare(strict_types=1);

namespace App\Drivers;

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
     * @param  string  $projectFolder  the root of the project
     * @param  string  $currentFolder  the folder the agent is in, which a relative path starts from
     */
    public function __construct(private string $projectFolder, private string $currentFolder) {}

    /**
     * The file's path from the root of the project.
     */
    public function resolve(string $path): string
    {
        $isWhole = str_starts_with($path, '/');
        $wholePath = $isWhole ? $path : "{$this->currentFolder}/{$path}";
        $file = self::plain($wholePath);
        $root = Str::finish(self::plain($this->projectFolder), '/');

        return Str::chopStart($file, $root);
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
