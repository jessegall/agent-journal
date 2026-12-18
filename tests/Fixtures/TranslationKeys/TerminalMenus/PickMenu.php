<?php

declare(strict_types=1);

namespace Tests\Fixtures\TranslationKeys\TerminalMenus;

/**
 * A screen others inherit from, which looks up the title and the words they name.
 */
abstract class PickMenu
{
    /**
     * The title of the screen.
     */
    public function title(): string
    {
        return $this->text('title');
    }
}
