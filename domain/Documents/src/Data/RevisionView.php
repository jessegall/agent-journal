<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Dtos\PublicationText;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One past or current revision of a document with its whole text, marked historical when a later one exists.
 *
 * @deprecated
 */
#[TypeScript]
final class RevisionView extends Data
{
    use IncludesPublicationText;

    public function __construct(
        public readonly string $documentNumber,
        public readonly string $number,
        #[Hidden]
        public readonly PublicationText $publicationText,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly CarbonImmutable $closedAt,
        public readonly bool $isHistorical,
    ) {}

    /**
     * A revision with its text, marked historical when its document has a later one.
     */
    public static function ofRevision(DocumentRevision $revision, Document $document): self
    {
        $revisionResource = $revision->asResource();
        $documentResource = $document->asResource();
        $isHistorical = $documentResource->currentRevisionId !== $revisionResource->id;

        return self::from([
            'documentNumber' => (string) $documentResource->number,
            'number' => (string) $revisionResource->number,
            'publicationText' => $revisionResource->publicationText,
            'authorType' => $revisionResource->authorType,
            'authorId' => $revisionResource->authorId,
            'closedAt' => $revisionResource->closedAt,
            'isHistorical' => $isHistorical,
        ]);
    }
}
