<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Enums\Icon;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\ChildScreen;
use Override;

/**
 * The page the child pages stand beside, which is also its own first tab.
 */
#[Route('/shelves/{shelf}', 'shelves.show')]
final class ShelfShowPage extends ShelfPageLayout implements ChildScreen
{
    #[Override]
    public static function key(): string
    {
        return 'contents';
    }

    #[Override]
    public static function label(): string
    {
        return 'contents';
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Book;
    }

    #[Override]
    public static function route(): string
    {
        return 'shelves.show';
    }

    #[Override]
    public static function position(): int
    {
        return 0;
    }
}
