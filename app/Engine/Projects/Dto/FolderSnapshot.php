<?php

declare(strict_types=1);

namespace App\Engine\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Projects\Exceptions\ScratchVolumeRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What a folder holds: its entries, and a digest that changes with the path, size or time of any file in it.
 */
final class FolderSnapshot extends JournalDto
{
    /**
     * @param  list<FolderEntry>  $entries
     * @param  string  $digest
     */
    public function __construct(
        #[DataCollectionOf(FolderEntry::class)]
        public readonly array $entries,
        public readonly string $digest,
    ) {}

    /**
     * Whether the folder holds nothing. The digest has to say so too, as a listing that was cut off names no entries.
     */
    public function isEmpty(): bool
    {
        return $this->entries === [] && $this->digest === hash('sha256', '');
    }

    /**
     * Refuses contents that are not the ones the user agreed to lose.
     */
    public function assertAgreed(string $agreedDigest): void
    {
        $isAgreed = $this->digest === $agreedDigest;

        if (! $isAgreed) {
            throw ScratchVolumeRefused::filesChangedSinceLooked();
        }
    }
}
