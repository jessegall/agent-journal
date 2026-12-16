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
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * A copy of one revision of an entry under a new key: its name, the new name of each program a copied tool offers, and
 * the fingerprint of the review its author saw.
 */
final class CopyToolkitEntryData extends JournalData
{
    use HasPreview;

    /**
     * @param  int  $revision
     * @param  string  $key
     * @param  string  $name
     * @param  array<string, string>  $exports  each program of the copied tool and the name the copy offers it under
     * @param  string  $preview
     */
    public function __construct(
        #[Min(1)]
        public readonly int $revision,
        #[Regex('/^[a-z][a-z0-9-]{0,63}$/')]
        public readonly string $key,
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Present]
        public readonly array $exports,
        #[Present]
        public readonly string $preview,
    ) {}
}
