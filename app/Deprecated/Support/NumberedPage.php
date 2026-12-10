<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Support\Exceptions\InvalidAssignmentPage;

/**
 * Which numbered page of a list to read, from 1, and how many entries a page holds, 1 to 100, 20 unless asked.
 *
 * @deprecated
 */
final readonly class NumberedPage
{
    public const int LARGEST_SIZE = 100;

    /**
     * @throws InvalidAssignmentPage
     */
    public function __construct(
        public int $number = 1,
        public int $size = 20,
    ) {
        if ($this->hasInvalidPageNumber($number)) {
            throw InvalidAssignmentPage::forPageNumber($number);
        }

        if ($this->hasInvalidPageSize($size)) {
            throw InvalidAssignmentPage::forLimit($size);
        }
    }

    private function hasInvalidPageNumber(int $number): bool
    {
        return $number < 1;
    }

    private function hasInvalidPageSize(int $size): bool
    {
        return $size < 1 || $size > self::LARGEST_SIZE;
    }
}
