<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RemoveMethods;

final class Shelf
{
    public function count(): int
    {
        return $this->called();
    }

    public function unused(): string
    {
        return 'nothing calls this';
    }

    private function called(): int
    {
        return 1;
    }
}
