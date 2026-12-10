<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Domain\Documents\Enums\DocumentStatus;
use Spatie\LaravelData\Data;

/**
 * A document as it is sent out.
 */
final class DocumentResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
        public readonly DocumentStatus $status,
    ) {}
}
