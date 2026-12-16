<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Reads the catalogue for the resolver and the reviewer: pinned entries, all pins of one call in one query, current
 * versions, the program names tools offer and what still names an entry.
 */
final readonly class CatalogEntrySource
{
    private const int BLOCKER_PAGE = 20;

    /**
     * The entries of the pins that are in the catalogue and not archived, keyed by pin; a pin left out is missing.
     *
     * @param  list<EntryReferenceData>  $pins
     * @return array<string, FrozenEntryData>
     */
    public function entries(array $pins): array
    {
        $listed = collect($pins);
        $keys = $listed->pluck('key')->unique()->values()->all();
        $numbers = $listed->pluck('version')->unique()->values()->all();
        $wanted = array_flip($listed->map->pin()->all());
        $entries = ToolkitEntry::query()->available()->withKeys($keys)->withRevisionsNumbered($numbers)->get();
        $found = [];

        foreach ($entries as $entry) {
            foreach ($entry->frozenRevisions() as $frozen) {
                $found[$frozen->reference->pin()] = $frozen;
            }
        }

        return array_intersect_key($found, $wanted);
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
        $owners = [];

        foreach (ToolkitEntry::query()->available()->offeringAnyProgram($programs)->get() as $tool) {
            $offered = $tool->definition->typed()->offeredPrograms();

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
}
