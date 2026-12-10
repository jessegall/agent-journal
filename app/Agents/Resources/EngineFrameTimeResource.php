<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\AgentStackRecord;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An engine frame time as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class EngineFrameTimeResource extends Resource
{
    /**
     * @param  RelatedResource<AgentStackRecordResource>  $stack
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable $settledAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[RelatedResourceOf(AgentStackRecord::class)]
        public readonly RelatedResource $stack = new RelatedResource(),
    ) {}
}
