<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sessions\Enums\StopConditionResultType;
use App\Deprecated\Sessions\Models\StopVerification;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A stop condition result as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class StopConditionResultResource extends Resource
{
    /**
     * @param  RelatedResource<StopVerificationResource>  $attempt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $stopVerificationId,
        public readonly string $conditionKey,
        public readonly StopConditionResultType $status,
        public readonly CarbonImmutable $startedAt,
        public readonly CarbonImmutable|null $endedAt,
        public readonly int|null $exitCode,
        public readonly string|null $signal,
        public readonly string $summary,
        public readonly string|null $output,
        #[MapInputName('truncated')]
        public readonly bool $isTruncated,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(StopVerification::class)]
        public readonly RelatedResource $attempt = new RelatedResource(),
    ) {}
}
