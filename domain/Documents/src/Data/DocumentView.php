<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublication;
use Domain\Documents\Dtos\Publication;
use Domain\Documents\Models\Document;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document with the text of its current revision.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentView extends Data
{
    use IncludesPublication;

    public function __construct(
        #[Hidden]
        public readonly Publication $publication,
        public readonly string $revision,
        public readonly CarbonImmutable $createdAt,
    ) {}

    /**
     * A document as its page shows it: its current revision's text, who made it and its attention.
     */
    public static function ofDocument(Document $document): self
    {
        $document->assertHasCurrentRevision();
        $documentResource = $document->asResource();
        $revision = $documentResource->currentRevision->resolve();

        return new self(
            new Publication(
                $documentResource->id,
                (string) $documentResource->number,
                $revision->publicationText,
                $documentResource->creator,
                $documentResource->attention,
            ),
            (string) $revision->number,
            $documentResource->createdAt,
        );
    }
}
