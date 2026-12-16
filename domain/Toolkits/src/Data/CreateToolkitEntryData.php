<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Toolkits\Data\Concerns\HasPreview;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * A new local entry of the catalogue: its key, name and definition, and the fingerprint of the review its author saw.
 */
final class CreateToolkitEntryData extends JournalData
{
    use HasPreview;

    public function __construct(
        #[Regex('/^[a-z][a-z0-9-]{0,63}$/')]
        public readonly string $key,
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        #[Present]
        public readonly string $preview,
    ) {}
}
