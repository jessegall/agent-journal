<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Data\SheetComponentData;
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
     * @param  Option<string>  $group  the name of a group as it is shown, all groups without one
     * @param  Option<string>  $search  words to find in names, or else in first sentences
     * @return SystemListingData
     */
    public function listingOf(
        Artifact $system,
        Option $group = new None(),
        Option $search = new None(),
    ): SystemListingData {
        $sheet = $this->catalog->of($system, $system->version);
        $components = $sheet->components;
        $screens = $this->cards->screensOf($system);
        $found = $this->found($components, $search);
        $groups = $this->grouped($components, $found);
        $open = $group->filter(static fn (string $name): bool => isset($groups[$name]));
        $inOpen = $open->map(static fn (string $name): array => $groups[$name]);

        $sections = match (true) {
            $search->isDefined() => $this->foundSections($system, $components, $screens, $inOpen->getOrElse($found)),
            $open->isDefined() => [$this->sectionOf($system, $components, $screens, $open->get(), $inOpen->get())],
            default => $this->largestSections($system, $components, $screens, $groups),
        };

        return SystemListingData::from([
            'themes' => $this->reader->themesOf($sheet),
            'total' => count($components),
            'groups' => $this->groupsOf($system, $groups, count($found), $open, $search),
            'sections' => $sections,
            'group' => $open,
            'search' => $search,
        ]);
    }

    /**
     * The names that hold the words, those that hold them in the name first.
     *
     * @param  array<string, SheetComponentData>  $components
     * @param  Option<string>  $search
     * @return list<string>
     */
    private function found(array $components, Option $search = new None()): array
    {
        $names = array_map(strval(...), array_keys($components));

        foreach ($search as $words) {
            return $this->holding($components, $names, $words);
        }

        return $names;
    }

    /**
     * @param  array<string, SheetComponentData>  $components
     * @param  list<string>  $names
     * @param  string  $search
     * @return list<string>
     */
    private function holding(array $components, array $names, string $search): array
    {
        $byName = array_filter($names, static fn (string $name): bool => mb_stripos($name, $search) !== false);

        $bySummary = array_filter(
            $names,
            static fn (string $name): bool => ! in_array($name, $byName, true)
                && $components[$name]->summary->filter(
                    static fn (string $summary): bool => mb_stripos($summary, $search) !== false,
                )->isDefined(),
        );

        return [...array_values($byName), ...array_values($bySummary)];
    }

    /**
     * The names by the group each is shown under, the groups in the order of the alphabet with Other last.
     *
     * @param  array<string, SheetComponentData>  $components
     * @param  list<string>  $names
     * @return array<string, list<string>>
     */
    private function grouped(array $components, array $names): array
    {
        $groups = [];

        foreach ($names as $name) {
            $groups[$this->cards->groupName($components[$name]->group)][] = $name;
        }

        uksort($groups, $this->compareGroups(...));

        return $groups;
    }

    /**
     * Orders two group names by the alphabet, with Other last.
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
     * @param  Option<string>  $open
     * @param  Option<string>  $search
     * @return list<SystemGroupData>
     */
    private function groupsOf(
        Artifact $system,
        array $groups,
        int $total,
        Option $open = new None(),
        Option $search = new None(),
    ): array {
        $href = $this->hrefOf($system, search: $search);

        $listed = [SystemGroupData::from([
            'name' => __('artifacts.system.all'),
            'count' => $total,
            'href' => $href,
            'isOpen' => $open->isEmpty(),
        ])];

        foreach ($groups as $name => $members) {
            $listed[] = SystemGroupData::from([
                'name' => (string) $name,
                'count' => count($members),
                'href' => $this->groupHrefOf($system, $name, $search),
                'isOpen' => $open->isSameAs(new Some((string) $name)),
            ]);
        }

        return $listed;
    }

    /**
     * The address of the listing of one group, with the words searched for.
     *
     * @param  Artifact  $system
     * @param  int|string  $group
     * @param  Option<string>  $search
     * @return string
     */
    private function groupHrefOf(Artifact $system, int|string $group, Option $search = new None()): string
    {
        return $this->hrefOf($system, new Some((string) $group), $search);
    }

    /**
     * The address of the listing for a group and words.
     *
     * @param  Artifact  $system
     * @param  Option<string>  $group
     * @param  Option<string>  $search
     * @return string
     */
    private function hrefOf(Artifact $system, Option $group = new None(), Option $search = new None()): string
    {
        $query = array_filter([
            'group' => $group->getOrElse(null),
            'search' => $search->getOrElse(null),
        ]);

        return $this->urls->route('artifacts.components', [$system->id, ...$query], absolute: false);
    }

    /**
     * @param  Artifact  $system
     * @param  array<string, SheetComponentData>  $components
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
     * @param  array<string, SheetComponentData>  $components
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
                fn (): string => $this->groupHrefOf($system, $group),
            );

            $sections[] = SystemSectionData::from([
                'name' => (string) $group,
                'count' => count($names),
                'moreHref' => $moreHref,
                'cards' => $this->cardsOf($system, $components, $screens, $largest),
            ]);
        }

        return $sections;
    }

    /**
     * @param  Artifact  $system
     * @param  array<string, SheetComponentData>  $components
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

        return SystemSectionData::from([
            'name' => $name,
            'count' => count($names),
            'moreHref' => new None(),
            'cards' => $cards,
        ]);
    }

    /**
     * @param  Artifact  $system
     * @param  array<string, SheetComponentData>  $components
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
