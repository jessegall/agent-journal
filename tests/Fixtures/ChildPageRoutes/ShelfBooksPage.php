<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Enums\Icon;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\ChildScreen;
use Override;

/**
 * A child page that writes its parent's address again.
 */
#[Route('/shelves/{shelf}/books', 'shelves.books')]
final class ShelfBooksPage extends ShelfPageLayout implements ChildScreen
{
    #[Override]
    public static function key(): string
    {
        return 'books';
    }

    #[Override]
    public static function label(): string
    {
        return 'books';
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Book;
    }

    #[Override]
    public static function route(): string
    {
        return 'shelves.books';
    }

    #[Override]
    public static function position(): int
    {
        return 1;
    }
}
