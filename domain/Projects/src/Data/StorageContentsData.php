<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Exceptions\ProjectRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with a storage, as its owner saw it before agreeing to delete it.
 */
#[TypeScript]
final class StorageContentsData extends JournalData
{
    /**
     * @param  list<StorageEntryData>  $entries
     */
    public function __construct(
        #[DataCollectionOf(StorageEntryData::class)]
        public readonly array $entries,
    ) {}

    /**
     * The contents the checkout script printed, one entry per line.
     */
    public static function fromPrinted(string $printed): self
    {
        $text = trim($printed);
        $lines = explode("\n", $text);
        $filledLines = array_filter($lines);
        $entries = array_values($filledLines);

        return self::from(['entries' => $entries]);
    }

    /**
     * The contents of several storages as one list, in their order.
     *
     * @param  list<self>  $contents
     * @return self
     */
    public static function combined(array $contents): self
    {
        $entryLists = array_map(static fn (self $storage): array => $storage->entries, $contents);
        $entries = array_merge(...$entryLists);

        return self::from(['entries' => $entries]);
    }

    /**
     * A short fingerprint of the contents, the same for the same entries.
     */
    public function digest(): string
    {
        return hash('sha256', $this->toJson());
    }

    /**
     * Refuses contents that are not the ones the owner agreed to.
     */
    public function assertAgreed(string $agreedDigest): void
    {
        $isAgreed = $this->digest() === $agreedDigest;

        if (! $isAgreed) {
            throw ProjectRefused::filesChangedSinceLooked();
        }
    }
}
