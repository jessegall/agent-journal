<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Sessions\Support\StartProfileKey;
use App\Projects\Enums\WorkspaceMode;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AgentResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        public readonly string $name,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly StartProfileKey $profileKey,
        public readonly WorkspaceMode|null $workspaceMode,
        public readonly int $workspaceRevision,
        public readonly int $projectRevision,
        public readonly CarbonImmutable|null $retiredAt,
        public readonly int $runtimeGeneration,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
