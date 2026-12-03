<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share preview as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SharePreviewResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $rootType,
        #[Ulid]
        public readonly string $rootId,
        #[Ulid]
        public readonly string $shareGatewayConfigurationId,
        public readonly int $configurationVersion,
        #[MapInputName('checksum')]
        public readonly string $digest,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $consumedAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
