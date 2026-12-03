<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Problems\Enums\ProblemTransitionType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One numbered change the browser replays: what happened and the safe label the pill shows.
 */
#[TypeScript]
final class ProblemTransitionData extends Data
{
    public function __construct(
        public readonly int $sequence,
        #[Ulid]
        public readonly string|null $problemId,
        public readonly ProblemTransitionType $type,
        public readonly string $label,
    ) {}
}
