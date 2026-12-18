<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A revision of a document as it is sent out: which revision it is and who saved it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DocumentRevisionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $documentId
     * @param  int  $number
     * @param  string  $actorId
     * @param  string  $title
     * @param  string  $abstract
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Option<DocumentResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $documentId,
        public readonly int $number,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Option $root = new None(),
    ) {}
}
