<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Dtos\PublicationText;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor's own open draft of a document, with its version and the revision it started from.
 *
 * @deprecated
 */
#[TypeScript]
final class DraftView extends Data
{
    use IncludesPublicationText;

    public function __construct(
        public readonly string $documentNumber,
        public readonly string $token,
        public readonly int $version,
        public readonly string $baseRevisionNumber,
        #[Hidden]
        public readonly PublicationText $publicationText,
        public readonly CarbonImmutable $savedAt,
    ) {}

    /**
     * A document's draft as its writer sees it.
     */
    public static function ofDraft(DocumentDraft $draft, Document $document): self
    {
        $draftResource = $draft->asResource();
        $documentResource = $document->asResource();

        return self::from([
            'documentNumber' => (string) $documentResource->number,
            'token' => $draft->token,
            'version' => $draftResource->version,
            'baseRevisionNumber' => (string) $draftResource->baseRevisionNumber,
            'publicationText' => $draftResource->publicationText,
            'savedAt' => $draftResource->updatedAt,
        ]);
    }
}
