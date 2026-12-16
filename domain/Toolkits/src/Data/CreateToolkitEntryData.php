<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * A new local toolkit: its name, the toolkits and tools in it, each by its key or as key@version, and the fingerprint
 * of the review its author saw; an agent gives none.
 */
final class CreateToolkitEntryData extends JournalData
{
    /**
     * @param  string  $name
     * @param  list<string>  $contents
     * @param  string|Optional  $preview
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Present, Max(1000)]
        public readonly array $contents,
        #[Present]
        public readonly string|Optional $preview = new Optional(),
    ) {}
}
