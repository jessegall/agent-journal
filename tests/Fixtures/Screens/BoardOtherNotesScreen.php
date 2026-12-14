<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Enums\Icon;
use App\Http\Screens\Contracts\ChildScreen;
use Override;

/**
 * A child screen of the board, with the key notes.
 */
final class BoardOtherNotesScreen extends BoardPage implements ChildScreen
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
        return 'board.notes';
    }

    #[Override]
    public static function position(): int
    {
        return 2;
    }
}
