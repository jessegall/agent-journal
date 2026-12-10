<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Support\Files\Dtos\FilePath;

/**
 * A path a walk or pattern reached, at its real path, with the levels still left to descend.
 *
 * @deprecated
 */
final class WalkStep extends Dto
{
    public function __construct(
        public readonly FilePath $path,
        public readonly string $realPath,
        public readonly int $levels,
    ) {}
}
