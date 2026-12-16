<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The version of an entry a change was made against.
 */
final class ToolkitVersionData extends JournalData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
    ) {}
}
