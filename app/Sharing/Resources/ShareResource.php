<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use App\Sharing\Enums\ShareStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareResource extends Resource
{
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string|null $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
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
        #[MapInputName('pruned_denied_reads')]
        public readonly int $prunedRefusedReads,
        #[MapInputName('pruned_lifecycle_rows')]
        public readonly int $prunedLifecycleRecords,
        public readonly CarbonImmutable|null $lastPrunedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
