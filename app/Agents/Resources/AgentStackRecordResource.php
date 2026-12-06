<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Enums\StackStatus;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent stack row as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AgentStackRecordResource extends Resource
{
    use IncludesRecordMetadata;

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
    ) {}
}
