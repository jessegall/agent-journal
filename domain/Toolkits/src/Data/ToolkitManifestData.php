<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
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
     */
    public function __construct(
        #[DataCollectionOf(EntryReferenceData::class)]
        public readonly array $chosen,
        #[DataCollectionOf(FrozenEntryData::class)]
        public readonly array $entries,
        public readonly array $stepKeys,
        public readonly string $digest,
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
     * @return list<FrozenEntryData>
     */
    public function entriesOf(EntryType $type): array
    {
        $entries = array_filter($this->entries, static fn (FrozenEntryData $entry): bool => $entry->hasType($type));

        return array_values($entries);
    }
}
