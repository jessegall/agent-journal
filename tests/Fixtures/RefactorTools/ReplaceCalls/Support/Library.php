<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceCalls\Support;

final class Library
{
    public function titleOf(string $id): string
    {
        return $id;
    }
}
