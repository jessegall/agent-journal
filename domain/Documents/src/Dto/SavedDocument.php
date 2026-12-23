<?php

declare(strict_types=1);

namespace Domain\Documents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\Document;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent reads once it saved a document: which document it is, and the revision its text now is. The text itself
 * is left out, since the agent just wrote it.
 */
final class SavedDocument extends JournalDto
{
    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $title
     * @param  DocumentStatus  $status
     * @param  int  $revision  the number of the newest revision
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly DocumentStatus $status,
        public readonly int $revision,
    ) {}

    /**
     * The document as it was just saved.
     */
    public static function fromDocument(Document $document): self
    {
        return new self(
            id: $document->id,
            number: $document->number,
            title: $document->title,
            status: $document->status,
            revision: $document->newestRevisionNumber(),
        );
    }
}
