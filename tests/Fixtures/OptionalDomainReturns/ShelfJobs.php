<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionalDomainReturns;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;

#[RequiresOptionalDomain('Domain\Shelf\ShelfDomain')]
final class DockShelf
{
    public function handle(): void {}
}

#[RequiresOptionalDomain('Domain\Shelf\ShelfDomain')]
final class CountShelf
{
    public function handle(): int
    {
        return 3;
    }
}

final class ReadShelf
{
    public function handle(): string
    {
        return 'books';
    }
}

#[RequiresOptionalDomain('Domain\Shelf\ShelfDomain')]
final class ReadShelfTool
{
    public function handle(): string
    {
        return 'books';
    }
}
