<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\UploadType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A text upload as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TextUploadResource extends Resource
{
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        public readonly UploadType $type,
        public readonly int $bytes,
        public readonly int $receivedBytes,
        public readonly int $nextIndex,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $sealedAt,
        public readonly CarbonImmutable|null $consumedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
