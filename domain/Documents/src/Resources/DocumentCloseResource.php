<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Models\Document;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document close as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentCloseResource extends Resource
{
    use IncludesAuthorFields;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<DocumentResource>  $document
     */
    public function __construct(
        #[Ulid]
        public readonly string $documentId,
        public readonly int $baseRevisionNumber,
        public readonly int $resultRevisionNumber,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly CloseCause $cause,
        public readonly string|null $closerType,
        #[Ulid]
        public readonly string|null $closerId,
        public readonly string|null $reason,
        #[MapInputName('published')]
        public readonly bool $isPublished,
        public readonly CarbonImmutable $closedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Document::class)]
        public readonly RelatedResource $document = new RelatedResource(),
    ) {}
}
