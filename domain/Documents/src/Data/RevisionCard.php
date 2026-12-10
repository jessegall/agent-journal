<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Carbon\CarbonImmutable;
use Domain\Documents\Models\DocumentRevision;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One revision of a document as its history lists it.
 *
 * @deprecated
 */
#[TypeScript]
final class RevisionCard extends Data
{
    public function __construct(
        public readonly string $number,
        public readonly string $title,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly CarbonImmutable $closedAt,
    ) {}

    /**
     * A document's revision as a card.
     */
    public static function ofRevision(DocumentRevision $revision): self
    {
        $revisionResource = $revision->asResource();

        return self::from([
            'number' => (string) $revisionResource->number,
            'title' => $revisionResource->title,
            'authorType' => $revisionResource->authorType,
            'authorId' => $revisionResource->authorId,
            'closedAt' => $revisionResource->closedAt,
        ]);
    }
}
