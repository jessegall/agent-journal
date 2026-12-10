<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ShowScriptRunPayload extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}
}
