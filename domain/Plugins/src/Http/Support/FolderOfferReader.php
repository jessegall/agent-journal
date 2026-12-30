<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\PluginFolderOfferData;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\FolderList;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\FolderPatterns;
use Illuminate\Support\Str;

/**
 * Finds the folders of a project that a list of the plugin's page can get, by what somebody types.
 */
final readonly class FolderOfferReader
{
    /**
     * The most offers of one list.
     */
    private const int OFFERS_LIMIT = 6;

    /**
     * The offers for the words. A pattern is offered as it is typed, a path with the folders that start with it, and a
     * name for every folder called that and then for each by itself. Without words it offers the largest folders not listed
     * yet.
     *
     * @param  ProjectPlugin  $choice
     * @param  FolderList  $list
     * @param  Option<string>  $typed
     * @return list<PluginFolderOfferData>
     */
    public function offersFor(ProjectPlugin $choice, FolderList $list, Option $typed = new None()): array
    {
        $folders = $choice->folders();
        $paths = PluginFolderReader::pathsOf($choice);
        $isChecked = $list->is(FolderList::Checked);

        $listed = $isChecked ? $folders->checked : $folders->leftOut;
        $offered = self::offeredPaths($isChecked, $folders, $paths);

        $patterns = $typed->map(self::patternsFor(?, $paths, $listed));

        if ($patterns->isEmpty()) {
            return self::offered(self::largestIn($offered, $listed), $listed, $offered);
        }

        return self::offered($patterns->get(), $listed, $offered);
    }

    /**
     * What the typed words can stand for, before it is known how many files each holds.
     *
     * @param  string  $words
     * @param  list<string>  $paths
     * @param  list<string>  $listed
     * @return list<string>
     */
    private static function patternsFor(string $words, array $paths, array $listed): array
    {
        return match (true) {
            $words === FolderPatterns::WHOLE_PROJECT => [$words, ...self::called($words, $paths, $listed)],
            strpbrk($words, '*?') !== false => [$words],
            str_contains($words, '/') => self::startingWith($words, $paths),
            default => self::called($words, $paths, $listed),
        };
    }

    /**
     * The patterns with how many of the paths each holds; those that hold none are left out.
     *
     * @param  list<string>  $patterns
     * @param  list<string>  $listed
     * @param  list<string>  $paths
     * @return list<PluginFolderOfferData>
     */
    private static function offered(array $patterns, array $listed, array $paths): array
    {
        $offers = [];

        foreach ($patterns as $pattern) {
            $count = count(new FolderPatterns([$pattern])->pathsIn($paths));

            if ($count > 0) {
                $offers[] = PluginFolderOfferData::from([
                    'pattern' => $pattern,
                    'count' => $count,
                    'isListed' => in_array($pattern, $listed, true),
                ]);
            }
        }

        return array_slice($offers, 0, self::OFFERS_LIMIT);
    }

    /**
     * The folders at the top of the project by how many of the paths they hold, without the hidden ones and those that
     * are listed, whole or in part.
     *
     * @param  list<string>  $paths
     * @param  list<string>  $listed
     * @return list<string>
     */
    private static function largestIn(array $paths, array $listed): array
    {
        $open = new FolderPatterns($listed)->pathsOutside($paths);
        $listedTops = array_map(self::topOf(...), $listed);

        $folders = array_diff(array_unique(array_map(self::topOf(...), $open)), $listedTops);
        $hidden = array_filter($folders, str_starts_with(?, '.'));
        $shown = array_flip(array_diff($folders, $hidden));

        $counts = array_intersect_key(array_count_values(array_map(self::topOf(...), $paths)), $shown);

        arsort($counts);

        return array_map(strval(...), array_keys($counts));
    }

    /**
     * The folder at the top of the project the path lies in; the project itself for a file that lies in none.
     */
    private static function topOf(string $path): string
    {
        if (str_contains($path, '/')) {
            return Str::before($path, '/');
        }

        return FolderPatterns::WHOLE_PROJECT;
    }

    /**
     * The path as it is typed, followed by the folders whose path starts with it.
     *
     * @param  string  $words
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function startingWith(string $words, array $paths): array
    {
        $counts = [];

        foreach (self::foldersOf($paths) as $folder => $count) {
            if (Str::startsWith(Str::lower((string) $folder), Str::lower($words))) {
                $counts[$folder] = $count;
            }
        }

        arsort($counts);

        $folders = array_map(strval(...), array_keys($counts));
        $patterns = array_unique([rtrim($words, '/'), ...$folders]);

        return array_slice($patterns, 0, self::OFFERS_LIMIT * 2);
    }

    /**
     * The folders whose name starts with the words, the shortest name first: each name for every place it stands in,
     * followed by its places. A name that is listed for every place comes without them.
     *
     * @param  string  $words
     * @param  list<string>  $paths
     * @param  list<string>  $listed
     * @return list<string>
     */
    private static function called(string $words, array $paths, array $listed): array
    {
        $places = [];

        foreach (self::foldersOf($paths) as $folder => $count) {
            $name = Str::afterLast((string) $folder, '/');

            if (Str::startsWith(Str::lower($name), Str::lower($words))) {
                $places[$name][(string) $folder] = $count;
            }
        }

        $names = array_map(strval(...), array_keys($places));

        usort($names, static fn (string $left, string $right): int => strlen($left) <=> strlen($right));

        $patterns = [];

        foreach ($names as $name) {
            $counts = $places[$name];
            $everywhere = "**/{$name}";

            if (in_array($everywhere, $listed, true)) {
                $patterns[] = $everywhere;

                continue;
            }

            arsort($counts);

            $shared = count($counts) > 1 ? [$everywhere] : [];
            $patterns = [...$patterns, ...$shared, ...array_map(strval(...), array_keys($counts))];
        }

        return array_slice($patterns, 0, self::OFFERS_LIMIT * 2);
    }

    /**
     * How many of the paths lie in each folder, at any depth.
     *
     * @param  list<string>  $paths
     * @return array<string, int>
     */
    private static function foldersOf(array $paths): array
    {
        $counts = [];

        foreach (array_count_values(array_map(dirname(...), $paths)) as $folder => $count) {
            $parent = (string) $folder;

            while ($parent !== '.') {
                $counts += [$parent => 0];

                $counts[$parent] += $count;

                $parent = dirname($parent);
            }
        }

        return $counts;
    }

    /**
     * The paths the list offers from: those of the choice, or those of them that are checked.
     *
     * @param  bool  $isChecked
     * @param  ProjectFolders  $folders
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function offeredPaths(bool $isChecked, ProjectFolders $folders, array $paths): array
    {
        if ($isChecked) {
            return $paths;
        }

        return $folders->pathsChecked($paths);
    }
}
