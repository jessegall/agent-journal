<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Screens\Contracts\Screen;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuHeaderData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Data\MenuKeysData;
use App\Http\TerminalMenus\Data\MenuResponseData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Keys\MenuKey;
use Illuminate\Support\Str;
use Override;

/**
 * A screen of the terminal, made of ready sections, which the journal sends as data and the shell draws.
 */
abstract class TerminalMenu implements Screen
{
    /**
     * The key the screen goes by.
     */
    protected function key(): string
    {
        return TerminalKey::of($this)->key;
    }

    /**
     * The title of the screen.
     */
    #[Override]
    abstract public function title(): string;

    /**
     * The sections of the screen, top to bottom.
     *
     * @return list<MenuSection>
     */
    abstract protected function sections(): array;

    /**
     * What the keys do that the screen binds before its key line, which the key line leaves out: the arrows and Tab move
     * the cursor and switch the tabs, Enter chooses, Space chooses an option, Backspace and Ctrl+U edit a field, and
     * Ctrl+D and F12 leave the screen.
     *
     * @return list<MenuAction>
     */
    protected function bindings(): array
    {
        return [
            MenuAction::previous(),
            MenuAction::next()->on(MenuKey::down()),
            MenuAction::next(),
            MenuAction::moveCursorLeft(),
            MenuAction::moveCursorRight(),
            MenuAction::previousTab(),
            MenuAction::nextTab(),
            MenuAction::choose(),
            MenuAction::toggleOption(),
            MenuAction::deleteCharacter(),
            MenuAction::clearField(),
            MenuAction::quit()->on(MenuKey::control('d')),
            MenuAction::quit()->on(MenuKey::named('F12')),
        ];
    }

    /**
     * The part of the language file's keys that holds the screen's texts: its folder and its name in snake case, such as
     * core.terminal_menus.offline.install_docker_menu; a screen whose texts stand elsewhere declares its own.
     */
    protected function textPrefix(): string
    {
        $folder = Str::snake(class_basename(Str::beforeLast(static::class, '\\')));
        $screen = Str::snake(class_basename(static::class));

        return "core.terminal_menus.{$folder}.{$screen}";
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
        return TerminalMenuItemData::of($key, $this->text($key));
    }

    /**
     * The row of that key with its line, the text named after it, that sets the screen's value of that name.
     */
    protected function valueItem(string $key, string $name, string $value): TerminalMenuItemData
    {
        $line = $this->text("{$key}_line");

        return $this->item($key)->withLine($line)->onSelect(MenuAction::setValue($name, $value));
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

        return MenuResponseData::of(
            $this->key(),
            $this->title(),
            $sections,
            $this->refreshAddress(),
            $this->values(),
            $this->allBindings($sections),
        );
    }

    /**
     * What every key does on the screen, the first for a key counting: its own bindings, then its key line, then Quit on
     * Esc for a screen whose key line does not bind it.
     *
     * @param  list<MenuSection>  $sections
     * @return list<MenuKeyData>
     */
    private function allBindings(array $sections): array
    {
        $bindings = array_map(static fn (MenuAction $action): MenuKeyData => $action->hint(), $this->bindings());

        foreach ($sections as $section) {
            if ($section instanceof MenuKeysData) {
                $bindings = [...$bindings, ...$section->keys];
            }
        }

        return [...$bindings, MenuAction::quit()->hint()];
    }
}
