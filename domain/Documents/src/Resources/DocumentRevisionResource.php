<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A revision of a document as it is sent out: which revision it is and who saved it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DocumentRevisionResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $documentId,
        public readonly int $number,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}
