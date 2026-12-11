<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\VariadicIds;

use App\Deprecated\Support\IdList;
final class Roster
{
    /**
     * @param  string|list<string>  ...$ids
     */
    public function remove(array|string ...$ids): int
    {
        $flatIds = IdList::flatten($ids);
        return count($flatIds);
    }

    public function rename(string $name): string
    {
        return $name;
    }
}
