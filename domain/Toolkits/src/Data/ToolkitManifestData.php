<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Enums\EntryType;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What a choice of kits resolves to, frozen: the kits chosen, every entry they reach in build order, the install steps
 * in that order, and the digest of all of it.
 */
final class ToolkitManifestData extends JournalData
{
    /**
     * @param  list<EntryReferenceData>  $chosen
     * @param  list<FrozenEntryData>  $entries
     * @param  list<string>  $stepKeys
     * @param  string  $digest
     * @param  array<string, int>  $newestVersions  the newest version of each key not archived, as they were when it was chosen
     */
    public function __construct(
        #[DataCollectionOf(EntryReferenceData::class)]
        public readonly array $chosen,
        #[DataCollectionOf(FrozenEntryData::class)]
        public readonly array $entries,
        public readonly array $stepKeys,
        public readonly string $digest,
        public readonly array $newestVersions,
    ) {}

    /**
     * The keys of every entry of the manifest, in build order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(static fn (FrozenEntryData $entry): string => $entry->reference->key, $this->entries);
    }

    /**
     * The entries of the type, in build order.
     *
     * @param  EntryType  $type
     * @return list<FrozenEntryData>
     */
    public function entriesOf(EntryType $type): array
    {
        $entries = array_filter($this->entries, static fn (FrozenEntryData $entry): bool => $entry->hasType($type));

        return array_values($entries);
    }

    /**
     * The manifest's entries by pin, to read what each of them gives.
     */
    public function tree(): EntryTree
    {
        $entries = [];

        foreach ($this->entries as $entry) {
            $entries[$entry->reference->pin()] = $entry;
        }

        return new EntryTree($entries);
    }

    /**
     * The manifest with the newest version of its keys, by key in the order of the alphabet.
     *
     * @param  array<string, int>  $versions
     * @return self
     */
    public function withNewestVersions(array $versions): self
    {
        ksort($versions);

        return clone ($this, ['newestVersions' => $versions]);
    }

    /**
     * The chosen toolkits, each as key@version.
     *
     * @return list<string>
     */
    public function pins(): array
    {
        return array_map(static fn (EntryReferenceData $reference): string => $reference->pin(), $this->chosen);
    }

    /**
     * The chosen toolkits, sorted by key.
     *
     * @return list<FrozenEntryData>
     */
    public function chosenToolkits(): array
    {
        $entries = $this->tree()->entries;
        $pins = array_map(static fn (EntryReferenceData $chosen): string => $chosen->pin(), $this->chosen);

        return array_map(static fn (string $pin): FrozenEntryData => $entries[$pin], $pins);
    }

    /**
     * The names of the chosen toolkits, or that only the base is there.
     */
    public function chosenLine(): string
    {
        $names = array_map(static fn (FrozenEntryData $toolkit): string => $toolkit->name, $this->chosenToolkits());

        return implode(', ', $names) ?: __('toolkits.images.bare');
    }
}
