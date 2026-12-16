<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Toolkits\Data\Concerns\HasPreview;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The next revision of a local entry: the version it was made from, its name, its definition and the fingerprint of
 * the review its author saw.
 */
final class UpdateToolkitEntryData extends JournalData
{
    use HasPreview;

    public function __construct(
        #[Min(1)]
        public readonly int $version,
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        #[Present]
        public readonly string $preview,
    ) {}
}
