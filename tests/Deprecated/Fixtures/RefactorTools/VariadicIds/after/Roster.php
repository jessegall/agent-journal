<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\VariadicIds;

final class Roster
{
    /**
     * @param  list<string>  $ids
     */
    public function remove(array $ids): int
    {
        return count($ids);
    }

    public function rename(string $name): string
    {
        return $name;
    }
}
