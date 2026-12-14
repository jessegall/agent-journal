<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus;

use App\Http\TerminalMenus\Data\MenuResponseData;
use App\Http\TerminalMenus\Sections\MenuButtonData;
use App\Http\TerminalMenus\Sections\MenuFieldData;
use App\Http\TerminalMenus\Sections\MenuHeaderData;
use App\Http\TerminalMenus\Sections\MenuKeysData;
use App\Http\TerminalMenus\Sections\MenuListData;
use App\Http\TerminalMenus\Sections\MenuNoticeData;
use App\Http\TerminalMenus\Sections\MenuProgressData;
use App\Http\TerminalMenus\Sections\MenuTabsData;
use App\Http\TerminalMenus\Sections\MenuTextData;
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
     * @return list<MenuButtonData|MenuFieldData|MenuHeaderData|MenuKeysData|MenuListData|MenuNoticeData|MenuProgressData|MenuTabsData|MenuTextData>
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
