<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\VariadicIds;

use App\Deprecated\Support\IdList;
final class Finder
{
    public function find(string $label, array|string ...$ids): string
    {
        $flatIds = IdList::flatten($ids);
        return $label.count($flatIds);
    }

    public function search(): string
    {
        return $this->find('first', ['a', 'b']);
    }
}
