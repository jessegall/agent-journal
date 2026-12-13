<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SectionDividers;

final class Alone
{
    // ----------[ Registration ]----------

    public function name(): string
    {
        return 'alone';
    }
}
final class Cramped
{
    // ----------[ Queries ]----------
    public function name(): string
    {
        return 'cramped';
    }

    // ----------[ Internals ]----------

    private function size(): int
    {
        return 1;
    }
}
final class Open
{

    public function name(): string
    {
        return 'open';
    }

    // ----------[ Tests ]----------

    public function tests(): int
    {
        return 1;
    }
}
