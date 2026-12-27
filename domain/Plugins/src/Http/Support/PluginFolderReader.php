<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Plugins\Commands\SearchFoldersAgain\SearchFoldersAgainCommand;
use Domain\Plugins\Data\PluginFolderData;
use Domain\Plugins\Data\PluginFoldersData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFileList;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\FolderPatterns;

/**
 * Reads the folders a plugin checks and leaves out in a project, counted by the files it last read there.
 */
final readonly class PluginFolderReader
{
    public function __construct(private CurrentActor $current, private JournalOwners $owners) {}

    /**
     * Both lists, the largest folder first, with the button that has the plugin look for them.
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
            'search' => Option::when($this->maySearch($choice), static fn (): PageActionData => self::searchOf($choice)),
            'failure' => $choice->folderSearchFailure()->map(self::failureLabel(...)),
        ]);
    }

    /**
     * Whether the viewer may have the plugin look for the folders, and it can.
     */
    private function maySearch(ProjectPlugin $choice): bool
    {
        return $choice->isOn() && $choice->canSearchFolders() && $this->owners->includes($this->current->actor());
    }

    /**
     * The button for that, in the words of the plugin. It asks first when there are folders it would replace.
     */
    private static function searchOf(ProjectPlugin $choice): PageActionData
    {
        $label = PluginManifest::of($choice->release->manifest)
            ->folderSearchLabel()
            ->getOrCall(static fn (): string => __('plugins.folders.search'));

        $search = PageActionData::ofCommand(
            $label,
            SearchFoldersAgainCommand::class,
            $choice->plugin_id,
            ['projectId' => $choice->project_id],
        );

        if ($choice->folders()->isEmpty()) {
            return $search;
        }

        return $search->withConfirm(__('plugins.folders.replace_question'));
    }

    /**
     * Why the last search ended without folders, in a few words.
     */
    private static function failureLabel(string $reason): string
    {
        if ($reason === PluginCheckRun::NO_FOLDERS) {
            return __('plugins.folders.not_found');
        }

        return __('plugins.folders.search_failed');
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
