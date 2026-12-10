<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Dtos;

use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Dto;

/**
 * How many folder levels a list or walk descends: one level, the folder's own entries, unless the call asks for more.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class Depth extends Dto
{
    public const int LEVEL_LIMIT = 16;

    public function __construct(#[Between(1, self::LEVEL_LIMIT)]
        public readonly int $levels) {}

    public static function one(): self
    {
        return new self(1);
    }

    /**
     * The depth of this many levels, refused unless it is from one to the limit.
     */
    public static function levels(int $levels): self
    {
        return self::validateAndCreate(['levels' => $levels]);
    }
}
