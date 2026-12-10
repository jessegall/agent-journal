<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Which retained draft is meant: the document it was kept on and the draft's id.
 *
 * @deprecated
 */
final class RetainedDraftAddress extends Dto
{
    public function __construct(
        public readonly string $documentId,
        public readonly string $draftId,
    ) {}
}
