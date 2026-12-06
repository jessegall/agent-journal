<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Records\Concerns\IncludesNumberFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Data\PublicationText;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DocumentRevisionResource extends Resource
{
    use IncludesNumberFields;
    use IncludesPublicationText;
    use IncludesRecordMetadata;

    public function __construct(
        #[Ulid]
        public readonly string $documentId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        #[Hidden]
        public readonly PublicationText $publicationText,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly CarbonImmutable|null $closedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
