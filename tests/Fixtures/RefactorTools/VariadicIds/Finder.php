<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\VariadicIds;

final class Finder
{
    public function find(array $ids, string $label): string
    {
        return $label.count($ids);
    }

    public function search(): string
    {
        return $this->find(['a', 'b'], 'first');
    }
}
