<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Data\Concerns\IncludesPublicationText;
use Domain\Documents\Dtos\PublicationText;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor's own open draft of a document, with its version and the revision it started from.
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
}
