<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ReaderRequest extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $shellRequestId,
    ) {}
}
