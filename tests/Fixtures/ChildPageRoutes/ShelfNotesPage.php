<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Enums\Icon;
use App\Http\Screens\Contracts\ChildScreen;
use Override;

/**
 * A child page with its own part of the address alone.
 */
final class ShelfNotesPage extends ShelfPageLayout implements ChildScreen
{
    #[Override]
    public static function key(): string
    {
        return 'notes';
    }

    #[Override]
    public static function label(): string
    {
        return 'notes';
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Book;
    }

    #[Override]
    public static function route(): string
    {
        return 'shelves.notes';
    }

    #[Override]
    public static function position(): int
    {
        return 1;
    }
}
