<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\RunOrigin;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\ShellDialect;
use App\Shell\Enums\WaitPolicy;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProcessRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly RunMode $mode,
        public readonly RunOrigin $origin,
        public readonly CarbonImmutable|null $watchedAcceptedAt,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        public readonly ShellDialect $dialect,
        public readonly string $registryRevision,
        public readonly string $policyRevision,
        public readonly LifecycleStatus $lifecycle,
        public readonly CaptureStatus $captureState,
        public readonly string|null $stopReason,
        public readonly string $staleReason,
        public readonly int $updateSequence,
        public readonly string $workingFolder,
        public readonly WaitPolicy $waitPolicy,
        public readonly int|null $waitVetoNode,
        public readonly string $waitVetoReason,
        public readonly int $foregroundSeconds,
        public readonly CarbonImmutable|null $readerDeadlineAt,
        public readonly CarbonImmutable|null $consumedAt,
        public readonly CarbonImmutable|null $heartbeatAt,
        public readonly CarbonImmutable|null $shownAt,
        public readonly CarbonImmutable|null $startedAt,
        public readonly CarbonImmutable|null $stopRequestedAt,
        public readonly CarbonImmutable|null $endedAt,
        public readonly RunRequestIntent $requestIntent,
        public readonly string|null $responsibleType,
        #[Ulid]
        public readonly string|null $responsibleId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
