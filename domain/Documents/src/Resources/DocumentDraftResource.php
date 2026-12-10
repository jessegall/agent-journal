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
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Dtos\DraftBase;
use Domain\Documents\Dtos\PublicationText;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\Concerns\IncludesDraftBase;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document draft as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentDraftResource extends Resource
{
    use IncludesAuthorFields;
    use IncludesDraftBase;
    use IncludesPublicationText;
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<DocumentResource>  $document
     */
    public function __construct(
        #[Hidden]
        public readonly DraftBase $draftBase,
        #[Hidden]
        public readonly ActorReference $author,
        public readonly int $version,
        #[Hidden]
        public readonly PublicationText $publicationText,
        public readonly CarbonImmutable $openedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(Document::class)]
        public readonly RelatedResource $document = new RelatedResource(),
    ) {}
}
