<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\VariadicIds;

use App\Deprecated\Support\IdList;
final class Handwork
{
    public function optional(array|string ...$ids): int
    {
        $flatIds = IdList::flatten($ids);
        return count($flatIds ?? []);
    }

    public function withDefault(array $ids = []): int
    {
        return count($ids);
    }

    public function alreadyVariadic(array|string ...$ids): int
    {
        return count($ids);
    }
}
