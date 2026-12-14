<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus;

use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuResponseData;
use PhpOption\None;
use PhpOption\Option;

/**
 * A screen of the terminal, made of ready sections, which the journal sends as data and the shell draws.
 */
abstract class TerminalMenu
{
    /**
     * The key the screen goes by.
     */
    abstract public static function key(): string;

    /**
     * The title of the screen.
     */
    abstract protected function title(): string;

    /**
     * The sections of the screen, top to bottom.
     *
     * @return list<MenuSection>
     */
    abstract protected function sections(): array;

    /**
     * Where the screen is read again; none for a screen that stays as it is.
     *
     * @return Option<string>
     */
    protected function refreshAddress(): Option
    {
        return None::create();
    }

    /**
     * The screen as the terminal gets it.
     */
    final public function toMenuResponse(): MenuResponseData
    {
        return MenuResponseData::of(static::key(), $this->title(), $this->sections(), $this->refreshAddress());
    }
}
