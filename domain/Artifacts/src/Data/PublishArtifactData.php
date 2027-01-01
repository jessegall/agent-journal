<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a publish changes in an artifact.
 */
final class PublishArtifactData extends CommandData
{
    /**
     * @param  int  $basedOn  the version the changes were made on; 0 for the first
     * @param  list<SentFileData>  $files
     * @param  list<string>  $removed  the names of the files that go
     * @param  string  $change  one line on what changed
     * @param  list<string>  $inProgress  the names of the screens still worked on, or * for all
     */
    public function __construct(
        public readonly int $basedOn,
        #[Present]
        public readonly array $files,
        #[Present]
        public readonly array $removed,
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string $change,
        #[Max(200)]
        public readonly array $inProgress = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  int  $basedOn
     * @param  list<SentFileData>  $files
     * @param  string  $change
     * @param  list<string>  $removed
     * @param  list<string>  $inProgress
     * @return static
     */
    public static function new(
        int $basedOn,
        array $files,
        string $change,
        array $removed = [],
        array $inProgress = [],
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
