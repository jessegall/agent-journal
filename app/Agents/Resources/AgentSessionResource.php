<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Drivers\DriverKey;
use App\Sessions\Support\StartProfileKey;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Enums\TurnStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent session as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AgentSessionResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly DriverKey $driverKey,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
        public readonly StartProfileKey $profileKey,
        public readonly int $profileRevision,
        public readonly string|null $turnFailure,
        #[Ulid]
        public readonly string|null $skillGenerationId,
        public readonly TurnStatus $turnStatus,
        public readonly SessionStatus $status,
        public readonly CarbonImmutable|null $endedAt,
        public readonly CarbonImmutable|null $departureRequestedAt,
        public readonly CarbonImmutable|null $lastHeartbeatAt,
        public readonly CarbonImmutable|null $gitObservedAt,
        public readonly string|null $startCommit,
        public readonly string|null $startBranch,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
