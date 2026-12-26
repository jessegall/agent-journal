<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Data\PluginFolderData;
use Domain\Plugins\Data\PluginFoldersData;
use Domain\Plugins\Models\PluginFileList;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\FolderPatterns;

/**
 * Reads the folders a plugin checks and leaves out in a project, counted by the files it last read there.
 */
final readonly class PluginFolderReader
{
    /**
     * Both lists, the largest folder first.
     */
    public function read(ProjectPlugin $choice): PluginFoldersData
    {
        $folders = $choice->folders();
        $isRead = $choice->fileList !== null;
        $paths = self::pathsOf($choice);

        $toCheck = $folders->pathsToCheck($paths);

        return PluginFoldersData::from([
            'filesCount' => Option::when($isRead, static fn (): int => count($toCheck)),
            'isLooking' => $choice->isSearchingFolders(),
            'checked' => self::counted($folders->checked, $toCheck, static fn (string $pattern): bool => $isRead
                && new FolderPatterns([$pattern])->pathsIn($paths) === []),
            'leftOut' => self::counted($folders->leftOut, $folders->pathsChecked($paths), static fn (): bool => false),
        ]);
    }

    /**
     * The paths of the files the plugin last read in the project.
     *
     * @param  ProjectPlugin  $choice
     * @return list<string>
     */
    public static function pathsOf(ProjectPlugin $choice): array
    {
        return Option::fromValue($choice->fileList)
            ->map(static fn (PluginFileList $list): array => $list->paths())
            ->getOrElse([]);
    }

    /**
     * The folders with how many of the paths each holds, the largest first.
     *
     * @param  list<string>  $patterns
     * @param  list<string>  $paths
     * @param  callable(string): bool  $isGone
     * @return list<PluginFolderData>
     */
    private static function counted(array $patterns, array $paths, callable $isGone): array
    {
        $counts = [];

        foreach ($patterns as $pattern) {
            $counts[$pattern] = count(new FolderPatterns([$pattern])->pathsIn($paths));
        }

        arsort($counts);

        $lines = [];

        foreach ($counts as $pattern => $count) {
            $lines[] = PluginFolderData::from([
                'pattern' => (string) $pattern,
                'count' => Option::fromValue($count, 0),
                'isGone' => $isGone((string) $pattern),
            ]);
        }

        return $lines;
    }
}
