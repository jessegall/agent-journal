<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What the check of an archive found: its programs with their digests, or why it cannot be used and the file that is
 * about.
 */
final class ArchiveFindingsData extends CommandData
{
    /**
     * @param  list<ArchiveFileData>  $programs  empty when the archive is refused
     * @param  Option<string>  $problem  none when every program is fine
     */
    public function __construct(
        #[Present]
        #[DataCollectionOf(ArchiveFileData::class)]
        public readonly array $programs,
        public readonly Option $problem,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<ArchiveFileData>  $programs
     * @param  string|Option<string>|null  $problem
     * @return static
     */
    public static function new(array $programs, string|Option|null $problem = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
