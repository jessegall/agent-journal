<?php

declare(strict_types=1);

namespace App\Problems\Resources;

use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Models\ProblemChange;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One numbered change the browser replays: what happened and the safe label the pill shows.
 */
#[TypeScript]
final class ProblemTransitionData extends Resource
{
    public function __construct(
        public readonly int $sequence,
        #[Ulid]
        public readonly string|null $problemId,
        public readonly ProblemTransitionType $type,
        public readonly string $label,
    ) {}

    public static function fromProblemChange(ProblemChange $change): self
    {
        return self::from([
            'sequence' => $change->sequence,
            'problemId' => $change->problem_id,
            'type' => $change->transition,
            'label' => $change->label,
        ]);
    }
}
