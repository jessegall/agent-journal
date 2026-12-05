<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Problems\Enums\ProblemSection;
use App\Problems\Enums\ProblemSeverity;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of one console section, with the read key the browser asked under and its cursors.
 */
#[TypeScript]
final class ProblemConsoleData extends Data
{
    public function __construct(
        public readonly string $readKey,
        public readonly ProblemSection $section,
        public readonly ProblemSeverity|null $severity,
        /**
         * @var list<ProblemListItemData>
         */
        #[DataCollectionOf(ProblemListItemData::class)]
        public readonly array $items,
        public readonly string|null $previous,
        public readonly string|null $next,
    ) {}
}
