<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

final class RetainedDraftView extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $documentId,
        public readonly int $baseRevision,
        public readonly string $body,
        public readonly string $reason,
    ) {}
}
