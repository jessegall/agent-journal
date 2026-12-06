<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Domain\Documents\Resources\Concerns\IncludesDraftBase;
use Domain\Documents\Data\DraftBase;
use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesAuthorFields;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Data\PublicationText;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document draft as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DocumentDraftResource extends Resource
{
    use IncludesDraftBase;
    use IncludesAuthorFields;
    use IncludesPublicationText;
    use IncludesRecordMetadata;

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
    ) {}
}
