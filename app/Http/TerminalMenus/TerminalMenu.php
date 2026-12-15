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
     * The values the screen was made with, which the terminal sends back with a choice; none for most screens.
     *
     * @return array<string, string>
     */
    protected function values(): array
    {
        return [];
    }

    /**
     * The screen as the terminal gets it.
     */
    final public function toMenuResponse(): MenuResponseData
    {
        $sections = $this->sections();
        $refreshAddress = $this->refreshAddress();

        return MenuResponseData::of(static::key(), $this->title(), $sections, $refreshAddress, $this->values());
    }
}
