<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus;

use App\Enums\Icon;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuResponseData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Sections\MenuHeaderData;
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
     * The part of the language file's keys that holds the screen's texts, such as
     * core.terminal_menus.offline.install_docker_menu; a screen that looks its texts up by name declares it.
     */
    protected function textPrefix(): string
    {
        return '';
    }

    /**
     * The screen's text of that name, under its text prefix.
     */
    protected function text(string $name): string
    {
        return __($this->textPrefix().'.'.$name);
    }

    /**
     * The screen's header: its title and its line, the text named line.
     */
    protected function header(): MenuHeaderData
    {
        return Menu::header($this->title(), $this->text('line'));
    }

    /**
     * A row of the screen, labelled with its text of the same name.
     */
    protected function item(string $key): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($key, $this->text($key), Icon::Terminal, '');
    }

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
