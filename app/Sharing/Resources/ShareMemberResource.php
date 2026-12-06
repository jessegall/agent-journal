<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share member as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareMemberResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $shareId,
        public readonly int $scopeVersion,
        public readonly string $sourceType,
        #[Ulid]
        public readonly string $sourceId,
        public readonly string $targetType,
        #[Ulid]
        public readonly string $targetId,
        public readonly CarbonImmutable|null $invalidatedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
