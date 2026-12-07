<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Data;

final class PublicationText extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
    ) {}
}
