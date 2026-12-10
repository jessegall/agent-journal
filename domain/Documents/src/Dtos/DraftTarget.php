<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use App\Support\RecordReference;
use Spatie\LaravelData\Dto;

/**
 * Which draft an edit changes: the document by number, the draft's token and the version the edit was made on.
 *
 * @deprecated
 */
final class DraftTarget extends Dto
{
    public function __construct(
        public readonly string $documentNumber,
        public readonly string $token,
        public readonly int|null $expectedVersion = null,
    ) {}

    /**
     * The document's id or number, as the document lookup takes it.
     */
    public function documentKey(): int|string
    {
        return RecordReference::idOrNumber($this->documentNumber);
    }
}
