<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Domain\Documents\Dtos\DraftTarget;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * An open draft as its editor holds it: the document, an opaque token, the version to edit and the base revision.
 *
 * @deprecated
 */
final class DraftReference extends Data
{
    /**
     * @param  list<string>  $outline  each section as its number and heading
     */
    public function __construct(
        #[Ulid]
        public readonly string $documentId,
        public readonly int $documentNumber,
        public readonly string $token,
        public readonly int $version,
        public readonly int $baseRevisionNumber,
        public readonly array $outline,
    ) {}

    public function target(): DraftTarget
    {
        return new DraftTarget((string) $this->documentNumber, $this->token, $this->version);
    }
}
