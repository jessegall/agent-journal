<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use Spatie\LaravelData\Dto;

final class PublicationText extends Dto
{
    public function __construct(
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
    ) {}
}
