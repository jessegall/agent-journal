<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share preview as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SharePreviewResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ShareGatewayConfigurationResource>  $shareGatewayConfiguration
     */
    public function __construct(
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
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(ShareGatewayConfiguration::class)]
        public readonly RelatedResource $shareGatewayConfiguration = new RelatedResource(),
    ) {}
}
