<?php

declare(strict_types=1);

namespace Domain\Toolkits\Catalog;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Exceptions\ToolkitRefused;

/**
 * Resolves a choice of kits into one frozen manifest: every entry they reach at its pinned revision, in build order,
 * or a refusal that names the first path that breaks a rule.
 */
final readonly class ToolkitResolver
{
    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * The manifest of the chosen kits, reading the entries of the newest pins at a time.
     *
     * @param  list<EntryReferenceData>  $chosen
     * @param  callable(list<EntryReferenceData>): array<string, FrozenEntryData>  $entriesOf  the found entries by pin
     * @return ToolkitManifestData
     *
     * @throws ToolkitRefused
     */
    public function resolve(array $chosen, callable $entriesOf): ToolkitManifestData
    {
        $resolution = new Resolution($this->loaded($chosen, $entriesOf, []), $this->driverPrograms());

        foreach ($chosen as $reference) {
            $root = $resolution->entryAt([], EntryLink::toolkit($reference));

            $this->visit($root, [], $resolution);
        }

        return $resolution->manifest($chosen);
    }

    /**
     * The manifest of everything one entry reaches, itself included, for an entry that need not be saved yet.
     *
     * @param  FrozenEntryData  $entry
     * @param  callable(list<EntryReferenceData>): array<string, FrozenEntryData>  $entriesOf  the found entries by pin
     * @return ToolkitManifestData
     *
     * @throws ToolkitRefused
     */
    public function closureOf(FrozenEntryData $entry, callable $entriesOf): ToolkitManifestData
    {
        $pin = $entry->reference->pin();
        $linked = array_values($entry->linkedPins());
        $loaded = $this->loaded($linked, $entriesOf, [$pin => true]);
        $resolution = new Resolution([...$loaded, $pin => $entry], $this->driverPrograms());

        $this->visit($entry, [], $resolution);

        return $resolution->manifest([$entry->reference]);
    }

    /**
     * Every entry the pins reach, keyed by pin, read the newest pins per query.
     *
     * @param  list<EntryReferenceData>  $unvisited
     * @param  callable(list<EntryReferenceData>): array<string, FrozenEntryData>  $entriesOf
     * @param  array<string, true>  $visited  the pins not to read
     * @return array<string, FrozenEntryData>
     *
     * @throws ToolkitRefused
     */
    private function loaded(array $unvisited, callable $entriesOf, array $visited): array
    {
        $loaded = [];
        $pending = $unvisited;
        $seen = $visited;

        while ($pending !== []) {
            foreach ($pending as $pin) {
                $seen[$pin->pin()] = true;
            }

            $found = $entriesOf($pending);

            $loaded = [
                ...$loaded,
                ...$found,
            ];

            if (count($loaded) > Resolution::MOST_ENTRIES) {
                throw ToolkitRefused::tooLarge([]);
            }

            $pending = $this->unaskedPins($found, $seen);
        }

        return $loaded;
    }

    /**
     * The pins the entries name that were not read yet, each once.
     *
     * @param  array<string, FrozenEntryData>  $entries
     * @param  array<string, true>  $visited
     * @return list<EntryReferenceData>
     */
    private function unaskedPins(array $entries, array $visited): array
    {
        $pins = [];

        foreach ($entries as $entry) {
            $pins = [
                ...$pins,
                ...$entry->linkedPins(),
            ];
        }

        return array_values(array_diff_key($pins, $visited));
    }

    /**
     * Takes the entry and what it reaches into the resolution, and gives the number of levels below and including it.
     *
     * @param  FrozenEntryData  $entry
     * @param  array<string, string>  $path  the pins above the entry, keyed by their entry key
     * @param  Resolution  $resolution
     * @return int
     *
     * @throws ToolkitRefused
     */
    private function visit(FrozenEntryData $entry, array $path, Resolution $resolution): int
    {
        $reference = $entry->reference;

        if (array_key_exists($reference->key, $path)) {
            throw ToolkitRefused::cycle(array_values($path), $reference->pin());
        }

        $resolution->assertOneVersion($reference);

        $path[$reference->key] = $reference->pin();

        $resolution->assertDepth($path, count($path));

        foreach ($resolution->heightOf($reference) as $height) {
            $resolution->assertDepth($path, count($path) + $height - 1);

            return $height;
        }

        $resolution->include($entry, $path);

        $height = 1;

        foreach ($entry->links() as $link) {
            $child = $resolution->entryAt($path, $link);

            $resolution->link($reference, $link->reference, $path);

            $height = max($height, 1 + $this->visit($child, $path, $resolution));
        }

        $resolution->complete($reference, $height);

        return $height;
    }

    /**
     * The command name of every program the journal runs.
     *
     * @return list<string>
     */
    private function driverPrograms(): array
    {
        $providers = $this->providers->all();

        return array_map(static fn (AccountProvider $provider): string => $provider->programName(), $providers);
    }
}
