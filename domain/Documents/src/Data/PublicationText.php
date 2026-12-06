<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

final readonly class PublicationText
{
    public function __construct(
        public string $title,
        public string $abstract,
        public string $body,
    ) {}
}
