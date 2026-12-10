<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Enums\StackStatus;
use App\Agents\Models\StackMeasurementLog;
use App\Drivers\Hooks\Resources\HookCallResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent stack row as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class AgentStackRecordResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, EngineFrameTimeResource>  $engineFrameTimes
     * @param  Collection<int, HookCallResource>  $hookCalls
     * @param  RelatedResource<StackMeasurementLogResource>  $measurementLog
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly int $version,
        public readonly StackStatus $status,
        public readonly bool $hasTickingFrames,
        public readonly CarbonImmutable|null $closedAt,
        public readonly CarbonImmutable|null $heldAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(EngineFrameTimeResource::class)]
        public readonly Collection $engineFrameTimes = new Collection(),
        #[DataCollectionOf(HookCallResource::class)]
        public readonly Collection $hookCalls = new Collection(),
        #[RelatedResourceOf(StackMeasurementLog::class)]
        public readonly RelatedResource $measurementLog = new RelatedResource(),
    ) {}
}
