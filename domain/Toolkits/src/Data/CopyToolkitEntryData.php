<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * A copy of an entry under a new name: the new name of each program a copied tool offers, the revision it copies, the
 * newest when none is given, and the fingerprint of the review its author saw; an agent gives none.
 */
final class CopyToolkitEntryData extends JournalData
{
    /**
     * @param  string  $name
     * @param  array<string, string>  $commands  each program of the copied tool and the name the copy offers it under
     * @param  int|Optional  $revision
     * @param  string|Optional  $preview
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Present]
        public readonly array $commands = [],
        #[Min(1)]
        public readonly int|Optional $revision = new Optional(),
        #[Present]
        public readonly string|Optional $preview = new Optional(),
    ) {}
}
