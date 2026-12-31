<?php

declare(strict_types=1);

namespace Domain\Toolkits\Support;

use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Reads the programs of the built-in catalogue an agent can be given.
 */
final readonly class ProgramReader
{
    /**
     * The most toolkits looked at for one that holds a tool.
     */
    private const int LOOKED_TOOLKIT_LIMIT = 100;

    /**
     * The entry of the key; an entry somebody made, and an install step, are refused.
     *
     * @param  string  $key
     * @return ToolkitEntry
     *
     * @throws ToolkitRefused
     */
    public function entryOf(string $key): ToolkitEntry
    {
        $entry = ToolkitEntry::query()->available()->withKeys([$key])->option();

        foreach ($entry as $found) {
            if ($found->origin->is(EntryOrigin::Shipped) && $found->type->isNot(EntryType::Step)) {
                return $found;
            }
        }

        throw ToolkitRefused::notInCatalogue($key);
    }

    /**
     * The key of the toolkit an image takes for the program: itself, or for a tool the smallest built-in toolkit that
     * holds it, the first by key of equal ones, as an image holds toolkits alone.
     *
     * @param  ToolkitEntryResource  $program
     * @return string
     *
     * @throws ToolkitRefused
     */
    public function toolkitHolding(ToolkitEntryResource $program): string
    {
        if ($program->type->is(EntryType::Toolkit)) {
            return $program->key;
        }

        $smallest = ToolkitEntry::query()
            ->available()
            ->forType(EntryType::Toolkit)
            ->reachingKey($program->key)
            ->with('latestRevision')
            ->orderBy('key')
            ->limit(self::LOOKED_TOOLKIT_LIMIT)
            ->get()
            ->filter(static fn (ToolkitEntry $toolkit): bool => $toolkit->origin->is(EntryOrigin::Shipped))
            ->sortBy(static fn (ToolkitEntry $toolkit): int => count($toolkit->latestRevision->reachable_keys))
            ->values();

        if ($smallest->isEmpty()) {
            throw ToolkitRefused::notInCatalogue($program->key);
        }

        return $smallest->firstOrFail()->key;
    }
}
