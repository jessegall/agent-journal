<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use Carbon\CarbonImmutable;
use Domain\Plans\Enums\PlanReviewStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan review edition as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PlanReviewEditionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $planId,
        public readonly int $number,
        public readonly string $requestedByType,
        #[Ulid]
        public readonly string $requestedById,
        public readonly int $planRevision,
        public readonly PlanReviewStatus $status,
        public readonly string|null $decidedByType,
        #[Ulid]
        public readonly string|null $decidedById,
        public readonly CarbonImmutable|null $decidedAt,
        public readonly string|null $decisionReason,
        public readonly string|null $decisionRequestKey,
        public readonly bool $isHistorical,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
