<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Domain\Documents\Resources\Concerns\IncludesDraftBase;
use Domain\Documents\Data\DraftBase;
use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Data\PublicationText;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A retained draft as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RetainedDraftResource extends Resource
{
    use IncludesDraftBase;
    use IncludesAuthorFields;
    use IncludesPublicationText;
    use IncludesRecordMetadata;

    public function __construct(
        #[Hidden]
        public readonly DraftBase $draftBase,
        #[Hidden]
        public readonly PublicationText $publicationText,
        public readonly string $reason,
        #[Hidden]
        public readonly ActorReference $author,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
    ) {}
}
