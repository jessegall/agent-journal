<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Sessions\Enums\SessionStatus;
use App\Sessions\Enums\TurnStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent session as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AgentSessionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        public readonly string $linkedType,
        #[Ulid]
        public readonly string $linkedId,
        public readonly string $driverKey,
        #[Ulid]
        public readonly string $accountId,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $profileKey,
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
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
