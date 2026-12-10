<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Models\ProblemChange;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One numbered change the browser replays: what happened and the safe label the pill shows.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemTransitionData extends Data
{
    public function __construct(
        public readonly int $sequence,
        #[Ulid]
        public readonly string|null $problemId,
        #[MapInputName('transition')]
        public readonly ProblemTransitionType $type,
        public readonly string|null $label = null,
    ) {}

    /**
     * The change as its Resource gives it.
     */
    public static function fromProblemChange(ProblemChange $change): self
    {
        return self::from($change->asResource());
    }
}
