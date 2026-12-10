<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent stack's engine diagnostics as they are sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class StackMeasurementLogResource extends Resource
{
    /**
     * @param  Collection<int, EngineFrameTimeResource>  $frameTimes
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $stackId,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(EngineFrameTimeResource::class)]
        public readonly Collection $frameTimes = new Collection(),
    ) {}
}
