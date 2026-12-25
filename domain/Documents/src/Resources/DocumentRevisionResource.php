<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Documents\Models\Document;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A revision of a document as it is sent out: which revision it is and who saved it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DocumentRevisionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $documentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $abstract
     * @param  Option<string>  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<DocumentResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $documentId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $abstract,
        public readonly Option $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Document::class)]
        public readonly Option $root,
    ) {}
}
