<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\VariadicIds;

final class Handwork
{
    public function optional(?array $ids): int
    {
        return count($ids ?? []);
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
