<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share gateway configuration as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareGatewayConfigurationResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $gatewayKey,
        public readonly int $configurationVersion,
        public readonly bool $isDefault,
        public readonly CarbonImmutable|null $disabledAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
