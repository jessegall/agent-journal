<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Dtos\ResultSource;
use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Resources\Concerns\IncludesResultSource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An output assessment as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class OutputAssessmentResource extends Resource
{
    use IncludesResultSource;

    public function __construct(
        #[Hidden]
        public readonly ResultSource $resultSource,
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly InterpretationStatus $interpretation,
        public readonly ResultOutcome $outcome,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
