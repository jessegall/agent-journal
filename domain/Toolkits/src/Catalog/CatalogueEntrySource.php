<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use App\Engine\Domains\ModelQuery;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitSelection;

/**
 * Reads the catalogue for the resolver and the reviewer: pinned entries, all pins of one call in one query, current
 * versions, the program names tools offer, and the kits, tools and profile choices that still use an entry.
 */
final readonly class CatalogueEntrySource
{
    /**
     * The blocker page.
     */
    private const int BLOCKER_PAGE = 20;

    /**
     * The entries of the pins that are in the catalogue and not archived, keyed by pin; a pin left out is missing.
     *
     * @param  list<EntryReferenceData>  $pins
     * @return array<string, FrozenEntryData>
     */
    public function entries(array $pins): array
    {
        return $this->entriesIn(ToolkitEntry::query()->available(), $pins);
    }

    /**
     * The entries of the pins, archived ones included, for reading what a saved entry was made of.
     *
     * @param  list<EntryReferenceData>  $pins
     * @return array<string, FrozenEntryData>
     */
    public function keptEntries(array $pins): array
    {
        return $this->entriesIn(ToolkitEntry::query(), $pins);
    }

    /**
     * The entries of the pins among those of the query, keyed by pin.
     *
     * @param  ModelQuery<ToolkitEntry>  $query
     * @param  list<EntryReferenceData>  $pins
     * @return array<string, FrozenEntryData>
     */
    private function entriesIn(ModelQuery $query, array $pins): array
    {
        $listed = collect($pins);
        $keys = $listed->pluck('key')->unique()->values()->all();
        $numbers = $listed->pluck('version')->unique()->values()->all();
        $wanted = array_flip($listed->map->pin()->all());
        $entries = $query->withKeys($keys)->withRevisionsNumbered($numbers)->get();
        $found = [];

        foreach ($entries as $entry) {
            foreach ($entry->frozenRevisions() as $frozen) {
                $found[$frozen->reference->pin()] = $frozen;
            }
        }

        return array_intersect_key($found, $wanted);
    }

    /**
     * The entries with everything they reach.
     *
     * @param  list<ToolkitEntry>  $roots
     * @return EntryTree
     */
    public function treeOf(array $roots): EntryTree
    {
        $level = [];

        foreach ($roots as $root) {
            $frozen = $root->frozen();

            $level[$frozen->reference->pin()] = $frozen;
        }

        return $this->grownFrom($level);
    }

    /**
     * The entries of the pins with everything they reach, archived ones included.
     *
     * @param  list<EntryReferenceData>  $pins
     * @return EntryTree
     */
    public function treeOfPins(array $pins): EntryTree
    {
        return $this->grownFrom($this->keptEntries($pins));
    }

    /**
     * The entries with everything they reach, read one level at a time.
     *
     * @param  array<string, FrozenEntryData>  $roots
     * @return EntryTree
     */
    private function grownFrom(array $roots): EntryTree
    {
        $found = [];
        $level = $roots;

        while ($level !== []) {
            $found = [
                ...$found,
                ...$level,
            ];

            $level = $this->levelUnder($level, $found);
        }

        return EntryTree::from(['entries' => $found]);
    }

    /**
     * The entries the level names that were not found yet; none once everything is.
     *
     * @param  array<string, FrozenEntryData>  $level
     * @param  array<string, FrozenEntryData>  $found
     * @return array<string, FrozenEntryData>
     */
    private function levelUnder(array $level, array $found): array
    {
        $missing = [];

        foreach ($level as $entry) {
            $missing = [
                ...$missing,
                ...array_diff_key($entry->linkedPins(), $found),
            ];
        }

        if ($missing === []) {
            return [];
        }

        return $this->keptEntries(array_values($missing));
    }

    /**
     * The commands every agent image already holds, sorted.
     *
     * @return list<string>
     */
    public function baseCommands(): array
    {
        $commands = [];

        foreach (ToolkitEntry::query()->available()->forType(EntryType::Step)->get() as $step) {
            if (! $step->frozen()->installsFiles()) {
                $commands = [
                    ...$commands,
                    ...array_keys($step->frozen()->stepExports()),
                ];
            }
        }

        return collect($commands)->unique()->sort()->values()->all();
    }

    /**
     * The current version of each available entry of the keys, keyed by key.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function headsOf(array $keys): array
    {
        return ToolkitEntry::query()->available()->withKeys($keys)->pluck('version', 'key')->all();
    }

    /**
     * Whether an entry of the key exists, archived ones included, as an archived key stays reserved.
     */
    public function isKeyTaken(string $key): bool
    {
        return ToolkitEntry::query()->withKeys([$key])->exists();
    }

    /**
     * The key of the available tool that offers each of the programs, keyed by program; a program no tool offers is
     * left out.
     *
     * @param  list<string>  $programs
     * @return array<string, string>
     */
    public function programOwners(array $programs): array
    {
        if ($programs === []) {
            return [];
        }

        $owners = [];

        foreach (ToolkitEntry::query()->available()->offeringAnyProgram($programs)->get() as $tool) {
            $offered = $tool->definition->typed()->availablePrograms();

            foreach (array_intersect($programs, $offered) as $program) {
                $owners[$program] = $tool->key;
            }
        }

        return $owners;
    }

    /**
     * How many available entries name the key in their current revision, directly or through others.
     */
    public function countParentsOf(string $key): int
    {
        return ToolkitEntry::query()->available()->reachingKey($key)->count();
    }

    /**
     * The keys of the first available entries that name the key in their current revision, sorted.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function firstParentsOf(string $key): array
    {
        $parents = ToolkitEntry::query()
            ->available()
            ->reachingKey($key)
            ->orderedByKey()
            ->take(self::BLOCKER_PAGE)
            ->get();

        return $parents->map(static fn (ToolkitEntry $parent): string => $parent->key)->values()->all();
    }

    /**
     * How many profiles that are not retired applied a choice that reaches the key.
     */
    public function countChoicesUsing(string $key): int
    {
        return ToolkitSelection::query()->active()->usingKey($key)->count();
    }

    /**
     * The names of the first profiles that applied a choice reaching the key, as they were named at their last Save.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function firstChoicesUsing(string $key): array
    {
        $selections = ToolkitSelection::query()
            ->active()
            ->usingKey($key)
            ->orderedByProfile()
            ->take(self::BLOCKER_PAGE)
            ->get()
            ->load('latestChoice');

        return $selections
            ->map(static fn (ToolkitSelection $selection): string => $selection->latestChoice->profile_name)
            ->values()
            ->all();
    }

    /**
     * How many profiles have each entry on, itself or through a kit, by key; an entry no profile has on is left out.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    public function profileCounts(array $keys): array
    {
        $counts = array_fill_keys($keys, 0);

        foreach (ToolkitSelection::query()->active()->usingAnyKey($keys)->get() as $selection) {
            foreach (array_intersect($keys, $selection->applied_keys) as $key) {
                $counts[$key]++;
            }
        }

        return $counts;
    }
}
