<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\RemarkWeight;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One remark of a review about a line of a file, zero for the whole file, and how much it matters.
 */
#[TypeScript]
final class ReviewRemarkData extends JournalData
{
    public function __construct(
        #[Max(500)]
        public readonly string $path,
        #[Min(0)]
        public readonly int $line,
        #[Max(1000)]
        public readonly string $text,
        public readonly RemarkWeight $weight,
    ) {}
}
