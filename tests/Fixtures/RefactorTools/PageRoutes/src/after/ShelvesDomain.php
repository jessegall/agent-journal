<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PageRoutes\src;

use Countable;
use Override;
use App\Http\Screens\Contracts\ScreenProvider;
use Tests\Fixtures\RefactorTools\PageRoutes\src\ShelfIndexPage;
use Tests\Fixtures\RefactorTools\PageRoutes\src\ShelfBooksPage;

final readonly class ShelvesDomain implements Countable, ScreenProvider
{
    #[Override]
    public function count(): int
    {
        return 1;
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }
    #[Override]
    public function screens(): array
    {
        return [ShelfIndexPage::class, ShelfBooksPage::class];
    }
}
