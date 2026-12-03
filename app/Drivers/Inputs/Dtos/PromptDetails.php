<?php

declare(strict_types=1);

namespace App\Drivers\Inputs\Dtos;

use Spatie\LaravelData\Dto;

final class PromptDetails extends Dto
{
    public function __construct(
        public readonly string $promptId,
        public readonly string $text,
        public readonly string|null $nativePromptId,
    ) {}
}
