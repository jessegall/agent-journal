<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What would be lost with a storage, as its owner saw it before agreeing to delete it.
 */
#[TypeScript]
final class StorageContentsData extends JournalData
{
    /**
     * What the line with the fingerprint starts with.
     */
    private const string FINGERPRINT = 'fingerprint ';

    /**
     * @param  list<StorageEntryData>  $entries
     * @param  string  $fingerprint
     */
    public function __construct(
        #[DataCollectionOf(StorageEntryData::class)]
        public readonly array $entries,
        public readonly string $fingerprint,
    ) {}

    /**
     * The contents the checkout script printed: one entry per line, and the fingerprint of all of it on the last one.
     *
     * @param  string  $printed
     * @return self
     *
     * @throws ProjectRefused when the script printed no fingerprint
     */
    public static function fromPrinted(string $printed): self
    {
        $text = trim($printed);
        $lines = explode("\n", $text);
        $entries = array_slice($lines, 0, -1);
        $last = $lines[count($lines) - 1];

        if (! str_starts_with($last, self::FINGERPRINT)) {
            throw ProjectRefused::changesUnread();
        }

        return self::from([
            'entries' => $entries,
            'fingerprint' => Str::after($last, self::FINGERPRINT),
        ]);
    }

    /**
     * The contents of several storages as one list, in their order.
     *
     * @param  list<self>  $contents
     * @return self
     */
    public static function combined(array $contents): self
    {
        $entryLists = array_column($contents, 'entries');
        $entries = array_merge(...$entryLists);

        $fingerprintList = array_column($contents, 'fingerprint');
        $fingerprints = implode(' ', $fingerprintList);

        return self::from([
            'entries' => $entries,
            'fingerprint' => hash('sha256', $fingerprints),
        ]);
    }

    /**
     * Whether it holds a file that is in no commit, other than those Git ignores.
     */
    public function hasUncommittedFiles(): bool
    {
        return array_any($this->entries, static fn (StorageEntryData $entry): bool => $entry->type->isUncommitted());
    }

    /**
     * Whether the folder still holds exactly what its owner agreed to lose.
     */
    public function isAgreed(string $agreedFingerprint): bool
    {
        return $this->fingerprint === $agreedFingerprint;
    }

    /**
     * Refuses contents that are not the ones the owner agreed to.
     */
    public function assertAgreed(string $agreedDigest): void
    {
        if (! $this->isAgreed($agreedDigest)) {
            throw ProjectRefused::filesChangedSinceLooked();
        }
    }
}
