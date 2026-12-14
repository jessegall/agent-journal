<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The files a new version of an agent's files holds.
 */
final class CreatePublicationVersionData extends JournalData
{
    /**
     * @param  list<PublishedFileData>  $files
     */
    public function __construct(
        #[Present]
        #[DataCollectionOf(PublishedFileData::class)]
        public readonly array $files,
    ) {}

    /**
     * The digest of the whole list, the same for the same files in any order.
     */
    public function digest(): string
    {
        $lines = array_map(static fn (PublishedFileData $file): string => "{$file->destination} {$file->digest}", $this->files);

        sort($lines);

        return hash('sha256', implode("\n", $lines));
    }
}
