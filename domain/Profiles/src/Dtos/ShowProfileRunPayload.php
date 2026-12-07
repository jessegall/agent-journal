<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

final class ShowProfileRunPayload extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
    ) {}
}
