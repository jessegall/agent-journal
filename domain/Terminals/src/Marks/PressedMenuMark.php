<?php

declare(strict_types=1);

namespace Domain\Terminals\Marks;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\Contracts\ToolMark;
use Domain\Terminals\Jobs\MarkPressedMenu;
use Override;

/**
 * The mark of a menu in a terminal the journal answered.
 */
final class PressedMenuMark extends ToolMark
{
    /**
     * The key of the mark, which is also what happened, as no tool stands behind it.
     */
    public const string KEY = 'terminals.menu_pressed';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('terminals.menu_mark.title');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Terminal;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkPressedMenu::class);
    }
}
