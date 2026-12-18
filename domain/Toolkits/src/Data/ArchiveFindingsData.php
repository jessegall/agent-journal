<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What the check of an archive found: its programs with their digests, or why it cannot be used and the file that is
 * about.
 */
final class ArchiveFindingsData extends JournalData
{
    /**
     * @param  list<ArchiveFileData>  $programs  empty when the archive is refused
     * @param  Option<string>  $problem  none when every program is fine
     */
    public function __construct(
        #[Present]
        #[DataCollectionOf(ArchiveFileData::class)]
        public readonly array $programs,
        public readonly Option $problem = new None(),
    ) {}

    /**
     * Each program as the row a JSON column keeps.
     *
     * @return list<array<string, mixed>>
     */
    public function programRows(): array
    {
        return array_map(static fn (ArchiveFileData $program): array => $program->toArray(), $this->programs);
    }
}
