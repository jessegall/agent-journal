<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Reads pinned entries from the catalogue's revisions, all pins of one call in one query.
 */
final readonly class CatalogEntrySource
{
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
}
