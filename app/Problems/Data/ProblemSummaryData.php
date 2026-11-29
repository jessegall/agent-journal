<?php

declare(strict_types=1);

namespace App\Problems\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's Problems pill: the open counts by severity, what the journal can fix and is fixing, the history counts,
 * the fix switch with its revision, the newest change number and the owner it belongs to.
 */
#[TypeScript]
final class ProblemSummaryData extends Data
{
    public function __construct(
        public readonly int $errors,
        public readonly int $warnings,
        public readonly int $fixable,
        public readonly int $fixing,
        public readonly int $cleared,
        public readonly int $fixed,
        public readonly int $ignored,
        public readonly bool $isAutoFixed,
        public readonly int $settingsRevision,
        public readonly int $transitionSequence,
        public readonly int $ruleCount,
        public readonly string|null $fixingLabel,
        public readonly string $revision,
        public readonly string $ownerId,
    ) {}
}
