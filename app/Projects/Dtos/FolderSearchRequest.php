<?php

declare(strict_types=1);

namespace App\Projects\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

final class FolderSearchRequest extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $within,
        public readonly int $requestedAt,
    ) {}
}
