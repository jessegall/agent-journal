<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Inputs\Dtos;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class PromptDetail extends Dto
{
    public function __construct(
        #[ExternalId('the driver')]
        public readonly string $promptId,
        public readonly string $text,
        #[ExternalId('the driver')]
        public readonly string|null $nativePromptId = null,
    ) {}
}
