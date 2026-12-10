<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The occurrence and the version of it the owner saw when they acted.
 *
 * @deprecated
 */
final class ProblemVersion extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly int $version,
    ) {}
}
