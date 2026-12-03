<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Exceptions\InvalidPaging;

/**
 * Which numbered page of a list to read, from 1, and how many entries a page holds, 1 to 100, 20 unless asked.
 */
final readonly class NumberedPaging
{
    public const int LARGEST_SIZE = 100;

    /**
     * @throws InvalidPaging
     */
    public function __construct(
        public int $number = 1,
        public int $size = 20,
    ) {
        if ($number < 1) {
            throw InvalidPaging::forPageNumber($number);
        }

        if ($size < 1 || $size > self::LARGEST_SIZE) {
            throw InvalidPaging::forLimit($size);
        }
    }
}
