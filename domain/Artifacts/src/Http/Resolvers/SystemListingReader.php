<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Http\Data\SystemCardData;
use Domain\Artifacts\Http\Data\SystemGroupData;
use Domain\Artifacts\Http\Data\SystemListingData;
use Domain\Artifacts\Http\Data\SystemSectionData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Support\SystemCards;
use Domain\Artifacts\Support\SystemCatalog;
use Illuminate\Routing\UrlGenerator;

/**
 * Reads the components of a design system: by group, the largest drawings of each, or those a search finds.
 */
final readonly class SystemListingReader
{
    private const int PER_GROUP = 3;

    public function __construct(
        private SystemCatalog $catalog,
        private SystemCards $cards,
        private SystemReader $reader,
        private UrlGenerator $urls,
    ) {}

    /**
     * The components of the newest version for the group and words asked; an unknown group counts as all.
     *
     * @param  Artifact  $system
     * @param  string  $group  the name of a group as it is shown, or empty for all
     * @param  string  $search  words to find in names, or else in first sentences
     * @return SystemListingData
     */
    public function listingOf(Artifact $system, string $group, string $search): SystemListingData
    {
        $sheet = $this->catalog->of($system, $system->version);
        $components = $sheet['components'];
        $screens = $this->cards->screensOf($system);
        $found = $this->found($components, $search);
        $groups = $this->grouped($components, $found);
        $open = isset($groups[$group]) ? $group : '';

        $sections = match (true) {
            $search !== '' => $this->foundSections($system, $components, $screens, $open === '' ? $found : $groups[$open]),
            $open !== '' => [$this->sectionOf($system, $components, $screens, $open, $groups[$open])],
            default => $this->largestSections($system, $components, $screens, $groups),
        };

        return new SystemListingData(
            $this->reader->themesOf($sheet),
            count($components),
            $this->groupsOf($system, $groups, count($found), $open, $search),
            $sections,
            $open,
            $search,
        );
    }

    /**
     * The names that hold the words, those that hold them in the name first.
     *
     * @param  array<string, array{summary: list<string>}>  $components
     * @param  string  $search
     * @return list<string>
     */
    private function found(array $components, string $search): array
    {
        $names = array_map(strval(...), array_keys($components));

        if ($search === '') {
            return $names;
        }

        $byName = array_filter($names, static fn (string $name): bool => mb_stripos($name, $search) !== false);

        $bySummary = array_filter(
            $names,
            static fn (string $name): bool => ! in_array($name, $byName, true)
                && mb_stripos($components[$name]['summary'][0] ?? '', $search) !== false,
        );

        return [...array_values($byName), ...array_values($bySummary)];
    }

    /**
     * The names by the group each is shown under, the groups in the order of the alphabet with Other last.
     *
     * @param  array<string, array{group: string}>  $components
     * @param  list<string>  $names
     * @return array<string, list<string>>
     */
    private function grouped(array $components, array $names): array
    {
        $groups = [];

        foreach ($names as $name) {
            $groups[$this->cards->groupName($components[$name]['group'])][] = $name;
        }

        uksort($groups, $this->compareGroups(...));

        return $groups;
    }

    /**
     * @param  string  $first
     * @param  string  $second
     * @return int
     */
    private function compareGroups(string $first, string $second): int
    {
        $other = __('artifacts.system.other');

        return [$first === $other, mb_strtolower($first)] <=> [$second === $other, mb_strtolower($second)];
    }

    /**
     * @param  array<string, list<string>>  $groups
     * @param  int  $total  how many the search found, all of them without one
     * @param  Artifact  $system
     * @param  string  $open
     * @param  string  $search
     * @return list<SystemGroupData>
     */
    private function groupsOf(Artifact $system, array $groups, int $total, string $open, string $search): array
    {
        $listed = [
            new SystemGroupData(__('artifacts.system.all'), $total, $this->hrefOf($system, '', $search), $open === ''),
        ];

        foreach ($groups as $name => $members) {
            $listed[] = new SystemGroupData(
                (string) $name,
                count($members),
                $this->hrefOf($system, (string) $name, $search),
                $open === (string) $name,
            );
        }

        return $listed;
    }

    /**
     * The address of the listing for a group and words.
     */
    private function hrefOf(Artifact $system, string $group, string $search): string
    {
        $query = array_filter([
            'group' => $group,
            'search' => $search,
        ], static fn (string $value): bool => $value !== '');

        return $this->urls->route('artifacts.components', [$system->id, ...$query], absolute: false);
    }

    /**
     * @param  Artifact  $system
     * @param  array<string, array{group: string, summary: list<string>, hasPreview: bool}>  $components
     * @param  array<string, ArtifactScreen>  $screens
     * @param  list<string>  $names
     * @return list<SystemSectionData>
     */
    private function foundSections(Artifact $system, array $components, array $screens, array $names): array
    {
        if ($names === []) {
            return [];
        }

        return [$this->sectionOf($system, $components, $screens, __('artifacts.system.found'), $names)];
    }

    /**
     * Each group with its largest drawings, and the way to all of them when there are more.
     *
     * @param  Artifact  $system
     * @param  array<string, array{group: string, summary: list<string>, hasPreview: bool}>  $components
     * @param  array<string, ArtifactScreen>  $screens
     * @param  array<string, list<string>>  $groups
     * @return list<SystemSectionData>
     */
    private function largestSections(Artifact $system, array $components, array $screens, array $groups): array
    {
        $sections = [];

        foreach ($groups as $group => $names) {
            usort($names, static fn (string $first, string $second): int => ($screens[$second]->height ?? 0)
                <=> ($screens[$first]->height ?? 0));

            $largest = array_slice($names, 0, self::PER_GROUP);

            $moreHref = Option::when(
                count($names) > self::PER_GROUP,
                fn (): string => $this->hrefOf($system, (string) $group, ''),
            );

            $sections[] = new SystemSectionData(
                (string) $group,
                count($names),
                $moreHref,
                $this->cardsOf($system, $components, $screens, $largest),
            );
        }

        return $sections;
    }

    /**
     * @param  Artifact  $system
     * @param  array<string, array{group: string, summary: list<string>, hasPreview: bool}>  $components
     * @param  array<string, ArtifactScreen>  $screens
     * @param  string  $name
     * @param  list<string>  $names
     * @return SystemSectionData
     */
    private function sectionOf(
        Artifact $system,
        array $components,
        array $screens,
        string $name,
        array $names,
    ): SystemSectionData {
        $cards = $this->cardsOf($system, $components, $screens, $names);

        return new SystemSectionData($name, count($names), new None(), $cards);
    }

    /**
     * @param  Artifact  $system
     * @param  array<string, array{group: string, summary: list<string>, hasPreview: bool}>  $components
     * @param  array<string, ArtifactScreen>  $screens
     * @param  list<string>  $names
     * @return list<SystemCardData>
     */
    private function cardsOf(Artifact $system, array $components, array $screens, array $names): array
    {
        return array_map(
            fn (string $name) => $this->cards->cardOf($system, $name, $components[$name], $screens),
            $names,
        );
    }
}
