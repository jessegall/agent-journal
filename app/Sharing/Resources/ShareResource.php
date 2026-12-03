<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Sharing\Enums\ShareStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $numberGroupId,
        public readonly int $number,
        public readonly ShareStatus $status,
        public readonly string $rootType,
        #[Ulid]
        public readonly string $rootId,
        public readonly string|null $requesterType,
        #[Ulid]
        public readonly string|null $requesterId,
        #[Ulid]
        public readonly string|null $shareGatewayConfigurationId,
        public readonly int|null $configurationVersion,
        public readonly int $scopeVersion,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $terminalAt,
        public readonly int $prunedAllowedReads,
        public readonly int $prunedDeniedReads,
        public readonly int $prunedLifecycleRows,
        public readonly CarbonImmutable|null $lastPrunedAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
