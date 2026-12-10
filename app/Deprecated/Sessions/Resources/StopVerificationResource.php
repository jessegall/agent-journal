<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sessions\Resources\StopConditionResultResource;

/**
 * A stop check as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class StopVerificationResource extends Resource
{
    /**
     * @param  Collection<int, StopConditionResultResource>  $results
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        public readonly int $workspaceGeneration,
        public readonly StopVerificationStatus $status,
        public readonly CarbonImmutable|null $certifiedAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(StopConditionResultResource::class)]
        public readonly Collection $results = new Collection(),
    ) {}
}
