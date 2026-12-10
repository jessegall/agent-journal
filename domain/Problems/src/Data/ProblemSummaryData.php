<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's problems pill: the open counts by severity, the history counts, the newest change number and the owner
 * it belongs to.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemSummaryData extends Data
{
    public function __construct(
        public readonly int $errors,
        public readonly int $warnings,
        public readonly int $cleared,
        public readonly int $fixed,
        public readonly int $ignored,
        public readonly int $transitionSequence,
        public readonly string $revision,
        #[Ulid]
        public readonly string $ownerId,
    ) {}
}
