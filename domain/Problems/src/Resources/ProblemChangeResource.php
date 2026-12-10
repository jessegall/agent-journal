<?php

declare(strict_types=1);

namespace Domain\Problems\Resources;

use Carbon\CarbonImmutable;
use Domain\Problems\Enums\ProblemTransitionType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A problem change as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemChangeResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $sequence,
        #[Ulid]
        public readonly string|null $problemId,
        public readonly ProblemTransitionType $transition,
        public readonly string|null $label = null,
        public readonly CarbonImmutable|null $createdAt = null,
    ) {}
}
