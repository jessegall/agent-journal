<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PageRoutes\src;

use Countable;
use Override;
use App\Engine\Domains\Attributes\Registers;
use Tests\Fixtures\RefactorTools\PageRoutes\src\ShelfIndexPage;
use Tests\Fixtures\RefactorTools\PageRoutes\src\ShelfBooksPage;

#[Registers(pages: [ShelfIndexPage::class, ShelfBooksPage::class])]
final readonly class ShelvesDomain implements Countable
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
}
