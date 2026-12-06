<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share gateway operation as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareGatewayOperationResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $shareGatewayConfigurationId,
        public readonly int $configurationVersion,
        #[Ulid]
        public readonly string|null $shareGatewayEndpointId,
        public readonly int|null $endpointVersion,
        public readonly GatewayOperationType $type,
        public readonly CarbonImmutable|null $leaseEndsAt,
        public readonly GatewayOutcome|null $outcomeCode,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
