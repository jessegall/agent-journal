<?php

declare(strict_types=1);

namespace App\Web\Declarations;

use App\Web\Creation\Exceptions\InvalidSurfacePolicy;

final readonly class TableSlot
{
    public const int SIZE_LIMIT = 100;

    public function __construct(
        public int $size,
        public int $maxPage,
        public string $search,
        public string $status,
        public string $sort,
        public string $page,
        public bool $isPrivate = false,
    ) {
        if ($size < 1 || $size > self::SIZE_LIMIT || $maxPage < 1) {
            throw InvalidSurfacePolicy::at($page, 'A table needs a positive bounded page size and maximum page.');
        }
    }
}
