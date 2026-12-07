<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Domain\Problems\Enums\ProblemSection;
use Domain\Problems\Enums\ProblemSeverity;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of one console section, with its cursors.
 */
#[TypeScript]
final class ProblemConsoleData extends Data
{
    public function __construct(
        public readonly ProblemSection $section,
        public readonly ProblemSeverity|null $severity,
        /**
         * @var list<ProblemListItemData>
         */
        #[DataCollectionOf(ProblemListItemData::class)]
        public readonly array $items,
        public readonly string|null $previous = null,
        public readonly string|null $next = null,
    ) {}
}
