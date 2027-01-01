<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Data\MenuTextData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuTarget;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A list with one choice for an item of the start screen, such as Choose a driver: each option with whether it is the
 * current one, a line about what follows from the choice, and the start screen's values it sends back.
 */
#[TerminalKey('start-choice')]
final class StartChoiceMenu extends TerminalMenu
{
    /**
     * @param  string  $address  Where the option chosen is sent.
     * @param  string  $item
     * @param  string  $heading
     * @param  string  $line
     * @param  list<TerminalMenuItemData>  $options
     * @param  list<MenuAction>  $keys
     * @param  array<string, string>  $chosen
     * @param  Option<string>  $hint
     */
    public function __construct(
        public readonly string $address,
        public readonly string $item,
        public readonly string $heading,
        public readonly string $line,
        public readonly array $options,
        public readonly array $keys,
        public readonly array $chosen,
        public readonly Option $hint = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->heading;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function values(): array
    {
        return [
            ...$this->chosen,
            'item' => $this->item,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->heading, $this->line),
            Menu::pagedList('choice', array_map($this->chosenOptionOf(...), $this->options)),
            ...$this->hint->map(self::hintSectionOf(...)),
            Menu::keys($this->keys),
        ];
    }

    /**
     * The section of the line under the list.
     */
    private static function hintSectionOf(string $hint): MenuTextData
    {
        return Menu::text([$hint]);
    }

    /**
     * The option with what choosing it does: the choice is sent, and the screen it answers with replaces the first one.
     */
    private function chosenOptionOf(TerminalMenuItemData $option): TerminalMenuItemData
    {
        $choice = MenuAction::postChoice($this->address, 'start-choice', $option->key, target: MenuTarget::First);

        return $option->onSelect($choice);
    }
}
