<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\ResultOutcome;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An output assessment as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class OutputAssessmentResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $segmentRunId,
        #[Ulid]
        public readonly string $readerRevisionId,
        #[Ulid]
        public readonly string $ruleRevisionId,
        public readonly InterpretationStatus $interpretation,
        public readonly ResultOutcome $outcome,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
