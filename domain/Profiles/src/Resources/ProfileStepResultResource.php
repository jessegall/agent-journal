<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\States\Engine\Enums\StepStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile step result as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileStepResultResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileRunId,
        public readonly string $stepReference,
        public readonly StepStatus $status,
        public readonly string|null $port = null,
        public readonly string|null $evidence = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
